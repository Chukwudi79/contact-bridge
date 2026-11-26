<?php

namespace App\Jobs;

use App\Mail\ContactSubmission as ContactSubmissionMail;
use App\Models\ContactSource;
use App\Models\ContactSubmission;
use App\Services\StructuredSubmissionPdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendContactSubmission implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 45;
    public array $backoff = [30, 120, 300];

    public function __construct(public readonly int $submissionId)
    {
    }

    public function handle(): void
    {
        $submission = ContactSubmission::findOrFail($this->submissionId);
        $source = ContactSource::where('origin', $submission->website_origin)->first()
            ?? new ContactSource(['origin' => $submission->website_origin, 'recipient' => $submission->recipient]);

        $submission->events()->create([
            'event' => 'delivery_attempted',
            'status' => 'pending',
            'message' => 'Queued company notification attempt '.$this->attempts().'.',
        ]);

        $payload = $this->payload($submission);
        $mail = new ContactSubmissionMail($payload, $source);

        if ($submission->structured_payload !== null && $source->pdf_attachment_enabled) {
            $pdfBytes = app(StructuredSubmissionPdf::class)->contents($submission, $source);
            $filename = $this->safeFilename($submission->organization ?: $submission->form_title).'.pdf';
            $mail->attachData($pdfBytes, $filename, ['mime' => 'application/pdf']);
        }

        Mail::to($submission->recipient)->send($mail->replyTo($submission->email));

        $submission->update(['status' => 'sent', 'sent_at' => now(), 'failure_reason' => null]);
        $submission->events()->create([
            'event' => 'delivery_sent',
            'status' => 'sent',
            'message' => $submission->structured_payload !== null
                ? 'Company notification and PDF delivered successfully.'
                : 'Queued SMTP delivery completed successfully.',
        ]);
    }

    public function failed(Throwable $exception): void
    {
        $submission = ContactSubmission::find($this->submissionId);
        if (! $submission) {
            return;
        }

        $submission->update(['status' => 'failed', 'failure_reason' => $exception->getMessage()]);
        $submission->events()->create([
            'event' => 'delivery_failed',
            'status' => 'failed',
            'message' => 'Company notification failed after retries: '.$exception->getMessage(),
        ]);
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

    private function safeFilename(?string $name): string
    {
        $safe = preg_replace('/[^A-Za-z0-9_-]+/', '-', trim((string) $name)) ?: 'requirements';
        return trim($safe, '-') ?: 'requirements';
    }
}
