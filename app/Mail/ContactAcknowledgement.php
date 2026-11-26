<?php

namespace App\Mail;

use App\Models\ContactSource;
use App\Models\ContactSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactAcknowledgement extends Mailable
{
    use Queueable, SerializesModels;

    public readonly string $subjectLine;
    public readonly string $messageBody;

    public function __construct(
        public readonly ContactSubmission $submission,
        ContactSource $source,
    ) {
        $this->subjectLine = $source->acknowledgement_subject
            ?: ($submission->form_key === 'monierp-pre-demo'
                ? 'MoniERP – Requirements Review and Next Steps'
                : 'We received your submission');

        $defaultBody = $submission->form_key === 'monierp-pre-demo'
            ? "Dear {{Organization}},\n\nThank you for your interest in MoniERP.\n\nWe have received your request and will conduct a detailed review of each requirement against our solution's capabilities to ensure the demonstration is aligned with your organisation's operational needs.\n\nWe will provide feedback within one week and coordinate the next steps towards a tailored demonstration.\n\nWe appreciate your interest and look forward to engaging with your team.\n\nWarm regards,\nDataPhem Implementation Team"
            : "Dear {{Organization}},\n\nThank you for your submission. We have received your request and our team will follow up.\n\nWarm regards,\nThe Contact Team";
        $body = $source->acknowledgement_body ?: $defaultBody;
        $this->messageBody = preg_replace('/\{\{\s*organization\s*\}\}/i', $submission->organization ?: $submission->contact_name, $body) ?? $body;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        $paragraphs = preg_split('/\R\s*\R/', trim($this->messageBody)) ?: [$this->messageBody];

        return new Content(
            view: 'emails.contact-acknowledgement',
            with: ['submission' => $this->submission, 'paragraphs' => $paragraphs],
        );
    }
}
