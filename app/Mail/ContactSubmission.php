<?php

namespace App\Mail;

use App\Models\ContactSource;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactSubmission extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly array $submission,
        public readonly ContactSource $source,
    )
    {
    }

    public function envelope(): Envelope
    {
        $subject = $this->source->email_subject;
        if (! $subject && ! empty($this->submission['form_title'])) {
            $subject = 'New '.$this->submission['form_title'].' submission from '.$this->submission['organization'];
        }

        return new Envelope(
            subject: $subject ?: 'New contact form submission from '.$this->submission['website_origin'],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: ! empty($this->submission['structured_payload'])
                ? 'emails.structured-contact-submission'
                : 'emails.contact-submission',
            with: ['submission' => $this->submission, 'source' => $this->source],
        );
    }
}
