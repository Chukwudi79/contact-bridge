<?php

namespace App\Http\Controllers;

use App\Mail\AdminSubmissionReply;
use App\Mail\ContactSubmission as ContactSubmissionMail;
use App\Jobs\SendContactAcknowledgement;
use App\Jobs\SendContactSubmission;
use App\Models\ContactSource;
use App\Models\ContactSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class AdminSubmissionController extends Controller
{
    public function index(Request $request): View
    {
        $query = $this->scopeForUser(ContactSubmission::query(), $request->user())->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('form_key')) {
            $query->where('form_key', $request->string('form_key')->toString());
        }

        return view('admin.submissions.index', [
            'submissions' => $query->paginate(15)->withQueryString(),
            'status' => $request->string('status')->toString(),
            'formKey' => $request->string('form_key')->toString(),
            'formKeys' => $this->scopeForUser(ContactSubmission::query(), $request->user())->whereNotNull('form_key')->distinct()->orderBy('form_key')->pluck('form_key'),
        ]);
    }

    public function show(Request $request, ContactSubmission $submission): View
    {
        $this->ensureCanAccess($request->user(), $submission);

        return view('admin.submissions.show', [
            'submission' => $submission,
            'events' => $submission->events()->with('user')->get(),
        ]);
    }

    public function downloadPdf(Request $request, ContactSubmission $submission): StreamedResponse
    {
        $this->ensureCanAccess($request->user(), $submission);
        abort_unless($submission->pdf_path && Storage::disk('local')->exists($submission->pdf_path), 404);

        $filename = preg_replace('/[^A-Za-z0-9_-]+/', '-', $submission->organization ?: $submission->form_title) ?: 'requirements';

        return Storage::disk('local')->download($submission->pdf_path, trim($filename, '-').'.pdf');
    }

    public function update(Request $request, ContactSubmission $submission): RedirectResponse
    {
        $this->ensureCanAccess($request->user(), $submission);
        $validated = $request->validate([
            'status' => ['required', 'in:pending,sent,failed,in_progress,resolved'],
        ]);

        $oldStatus = $submission->status;
        $submission->update(['status' => $validated['status']]);
        $this->recordEvent($submission, 'status_updated', $submission->status, 'Submission status updated by an administrator.', $request->user()->id, ['from' => $oldStatus, 'to' => $submission->status]);

        Log::info('Contact submission status updated', ['submission_id' => $submission->id, 'from' => $oldStatus, 'to' => $submission->status, 'admin_id' => $request->user()->id]);

        return back()->with('success', 'Submission status updated.');
    }

    public function resend(Request $request, ContactSubmission $submission): RedirectResponse
    {
        $this->ensureCanAccess($request->user(), $submission);
        if ($submission->status !== 'failed') {
            return back()->with('error', 'Only failed deliveries can be resent.');
        }

        $this->recordEvent($submission, 'delivery_resend_requested', 'pending', 'An administrator requested a resend.', $request->user()->id);
        $submission->update(['status' => 'pending', 'failure_reason' => null]);

        if ($submission->structured_payload !== null) {
            SendContactSubmission::dispatch($submission->id);
            Log::info('Structured contact submission resend queued', ['submission_id' => $submission->id, 'admin_id' => $request->user()->id]);

            return back()->with('success', 'Company notification and PDF resend queued.');
        }

        try {
            Mail::to($submission->recipient)->send(
                (new ContactSubmissionMail($this->payload($submission), $this->sourceFor($submission)))->replyTo($submission->email)
            );
            $submission->update(['status' => 'sent', 'sent_at' => now()]);
            $this->recordEvent($submission, 'delivery_resent', 'sent', 'The failed delivery was resent successfully.', $request->user()->id);
            Log::info('Contact submission resent', ['submission_id' => $submission->id, 'admin_id' => $request->user()->id]);

            return back()->with('success', 'Submission resent successfully.');
        } catch (\Throwable $exception) {
            $submission->update(['status' => 'failed', 'failure_reason' => $exception->getMessage()]);
            $this->recordEvent($submission, 'delivery_resend_failed', 'failed', 'The resend attempt failed: '.$exception->getMessage(), $request->user()->id);
            Log::error('Contact submission resend failed', ['submission_id' => $submission->id, 'admin_id' => $request->user()->id, 'exception' => $exception]);

            return back()->with('error', 'Resend failed. Review the delivery timeline for the SMTP error.');
        }
    }

    public function resendAcknowledgement(Request $request, ContactSubmission $submission): RedirectResponse
    {
        $this->ensureCanAccess($request->user(), $submission);
        if ($submission->structured_payload === null || $submission->acknowledgement_status !== 'failed') {
            return back()->with('error', 'Only failed structured-form acknowledgements can be resent.');
        }

        $submission->update(['acknowledgement_status' => 'pending']);
        $this->recordEvent($submission, 'acknowledgement_resend_requested', 'pending', 'An administrator requested an acknowledgement resend.', $request->user()->id);
        SendContactAcknowledgement::dispatch($submission->id);

        return back()->with('success', 'Submitter acknowledgement resend queued.');
    }

    public function reply(Request $request, ContactSubmission $submission): RedirectResponse
    {
        $this->ensureCanAccess($request->user(), $submission);
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
        ]);

        $this->recordEvent($submission, 'reply_attempted', 'pending', 'An administrator started a direct reply.', $request->user()->id, ['subject' => $validated['subject']]);

        try {
            Mail::to($submission->email)->send(new AdminSubmissionReply($submission, $validated['body'], $validated['subject']));
            $this->recordEvent($submission, 'reply_sent', 'sent', 'A direct reply was sent to '.$submission->email.'.', $request->user()->id, ['subject' => $validated['subject'], 'body' => $validated['body']]);
            Log::info('Admin reply sent for contact submission', ['submission_id' => $submission->id, 'admin_id' => $request->user()->id]);

            return back()->with('success', 'Reply sent to '.$submission->email.'.');
        } catch (\Throwable $exception) {
            $this->recordEvent($submission, 'reply_failed', 'failed', 'The direct reply failed: '.$exception->getMessage(), $request->user()->id, ['subject' => $validated['subject']]);
            Log::error('Admin reply failed for contact submission', ['submission_id' => $submission->id, 'admin_id' => $request->user()->id, 'exception' => $exception]);

            return back()->with('error', 'Reply failed. Review the delivery timeline for the SMTP error.');
        }
    }

    private function payload(ContactSubmission $submission): array
    {
        return [
            'first_name' => $submission->first_name,
            'last_name' => $submission->last_name,
            'contact_name' => $submission->contact_name,
            'organization' => $submission->organization,
            'form_title' => $submission->form_title,
            'structured_payload' => $submission->structured_payload,
            'email' => $submission->email,
            'product' => $submission->product,
            'message' => $submission->message,
            'website_origin' => $submission->website_origin,
            'submitted_at' => $submission->created_at->toIso8601String(),
            'recipient' => $submission->recipient,
        ];
    }

    private function sourceFor(ContactSubmission $submission): ContactSource
    {
        return ContactSource::query()->where('origin', $submission->website_origin)->first()
            ?? new ContactSource(['origin' => $submission->website_origin, 'recipient' => $submission->recipient]);
    }

    private function recordEvent(ContactSubmission $submission, string $event, ?string $status, string $message, ?int $userId = null, array $context = []): void
    {
        $submission->events()->create([
            'user_id' => $userId,
            'event' => $event,
            'status' => $status,
            'message' => $message,
            'context' => $context ?: null,
        ]);
    }

    private function scopeForUser(Builder $query, User $user): Builder
    {
        return $user->isPlatformAdmin() ? $query : $query->where('tenant_id', $user->tenant_id);
    }

    private function ensureCanAccess(User $user, ContactSubmission $submission): void
    {
        abort_unless(
            $user->isPlatformAdmin() || ($user->tenant_id !== null && (int) $submission->tenant_id === (int) $user->tenant_id),
            404,
        );
    }
}
