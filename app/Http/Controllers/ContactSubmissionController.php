<?php

namespace App\Http\Controllers;

use App\Jobs\SendContactAcknowledgement;
use App\Jobs\SendContactSubmission;
use App\Models\ContactSource;
use App\Models\ContactSubmission as ContactSubmissionRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ContactSubmissionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        if ($request->has('formKey')) {
            return $this->storeStructured($request);
        }

        return $this->storeContact($request);
    }

    private function storeContact(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'firstName' => ['required', 'string', 'max:100'],
            'lastName' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:254'],
            'product' => ['nullable', 'string', 'max:100'],
            'message' => ['required', 'string', 'max:10000'],
            'recipient' => ['required', 'email:rfc', 'max:254'],
        ]);

        $origin = rtrim(trim((string) $request->header('Origin')), '/');
        /** @var ContactSource $source */
        $source = $request->attributes->get('contact_source');

        if (! hash_equals(strtolower($source->recipient), strtolower($validated['recipient']))) {
            Log::warning('Rejected contact submission for unregistered recipient', [
                'origin' => $origin,
                'recipient' => $validated['recipient'],
            ]);

            return response()->json(['message' => 'This recipient is not registered for the submitting website.'], 403);
        }

        Log::info('Contact submission received', ['origin' => $origin, 'recipient' => $validated['recipient']]);
        $record = ContactSubmissionRecord::create([
            'tenant_id' => $source->tenant_id,
            'website_origin' => $origin,
            'recipient' => $validated['recipient'],
            'first_name' => $validated['firstName'],
            'last_name' => $validated['lastName'],
            'email' => $validated['email'],
            'product' => $validated['product'] ?: 'General inquiry',
            'message' => $validated['message'],
            'status' => 'pending',
        ]);
        $record->events()->create([
            'event' => 'submission_received',
            'status' => 'pending',
            'message' => 'Contact form submission received from an approved origin.',
            'context' => ['origin' => $origin, 'recipient' => $validated['recipient']],
        ]);

        SendContactSubmission::dispatch($record->id);
        $record->events()->create(['event' => 'delivery_queued', 'status' => 'pending', 'message' => 'SMTP delivery queued for background processing.']);

        return response()->json([
            'message' => 'Your message has been queued for delivery.',
            'submission_id' => $record->id,
            'status' => 'pending',
        ], 202);
    }

    private function storeStructured(Request $request): JsonResponse
    {
        if (strlen($request->getContent()) > 200_000) {
            return response()->json(['message' => 'The submission is too large.'], 413);
        }

        $allowedKeys = ['formKey', 'formTitle', 'organization', 'contact', 'sections', 'consent'];
        $validator = Validator::make($request->all(), [
            'formKey' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9][a-z0-9-]*$/'],
            'formTitle' => ['required', 'string', 'max:200'],
            'organization' => ['required', 'string', 'max:200'],
            'contact' => ['required', 'array:name,email,phone,jobTitle'],
            'contact.name' => ['required', 'string', 'max:150'],
            'contact.email' => ['required', 'email:rfc', 'max:254'],
            'contact.phone' => ['nullable', 'string', 'max:60'],
            'contact.jobTitle' => ['nullable', 'string', 'max:150'],
            'sections' => ['required', 'array', 'min:1', 'max:20'],
            'sections.*' => ['required', 'array:title,fields,groups'],
            'sections.*.title' => ['required', 'string', 'max:200'],
            'sections.*.fields' => ['sometimes', 'array', 'max:100'],
            'sections.*.fields.*' => ['required', 'array:label,value'],
            'sections.*.fields.*.label' => ['required', 'string', 'max:200'],
            'sections.*.fields.*.value' => ['present', 'nullable', 'string', 'max:10000'],
            'sections.*.groups' => ['sometimes', 'array', 'max:50'],
            'sections.*.groups.*' => ['required', 'array:title,priority,selected,notes'],
            'sections.*.groups.*.title' => ['required', 'string', 'max:200'],
            'sections.*.groups.*.priority' => ['nullable', 'string', 'max:100'],
            'sections.*.groups.*.selected' => ['required', 'array', 'max:100'],
            'sections.*.groups.*.selected.*' => ['required', 'string', 'max:250'],
            'sections.*.groups.*.notes' => ['nullable', 'string', 'max:10000'],
            'consent' => ['required', 'accepted'],
        ]);
        $validator->after(function ($validator) use ($request, $allowedKeys): void {
            $unexpected = array_diff(array_keys($request->all()), $allowedKeys);
            if ($unexpected !== []) {
                $validator->errors()->add('payload', 'The submission contains unsupported fields.');
            }
        });
        $validated = $validator->validate();

        $origin = rtrim(trim((string) $request->header('Origin')), '/');
        /** @var ContactSource $source */
        $source = $request->attributes->get('contact_source');
        $contactName = trim($validated['contact']['name']);
        $payload = $validated;

        $record = ContactSubmissionRecord::create([
            'tenant_id' => $source->tenant_id,
            'website_origin' => $origin,
            'recipient' => $source->recipient,
            'first_name' => mb_substr($contactName, 0, 100),
            'last_name' => '',
            'email' => $validated['contact']['email'],
            'product' => $validated['formTitle'],
            'message' => 'Structured form submission: '.$validated['formTitle'],
            'form_key' => $validated['formKey'],
            'form_title' => $validated['formTitle'],
            'organization' => $validated['organization'],
            'contact_name' => $contactName,
            'structured_payload' => $payload,
            'acknowledgement_status' => 'pending',
            'status' => 'pending',
        ]);

        $record->events()->create([
            'event' => 'submission_received',
            'status' => 'pending',
            'message' => 'Structured form submission received from an approved origin.',
            'context' => ['origin' => $origin, 'form_key' => $record->form_key],
        ]);

        SendContactSubmission::dispatch($record->id);
        SendContactAcknowledgement::dispatch($record->id);

        $record->refresh();

        return response()->json([
            'message' => 'Your requirements have been received and queued for delivery.',
            'submission_id' => $record->id,
            'status' => $record->status,
            'acknowledgement_status' => $record->acknowledgement_status,
            'pdf_url' => $source->pdf_attachment_enabled
                ? URL::temporarySignedRoute(
                    'contact.submissions.pdf',
                    now()->addMinutes(30),
                    ['submission' => $record->id],
                )
                : null,
        ], 202);
    }
}
