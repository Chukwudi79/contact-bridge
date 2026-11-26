<?php

namespace App\Jobs;

use App\Mail\ContactAcknowledgement;
use App\Models\ContactSource;
use App\Models\ContactSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendContactAcknowledgement implements ShouldQueue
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
        $submission->events()->create([
            'event' => 'acknowledgement_attempted',
            'status' => 'pending',
            'message' => 'Submitter acknowledgement delivery attempt '.$this->attempts().'.',
        ]);

        $source = ContactSource::where('origin', $submission->website_origin)->first()
            ?? new ContactSource(['origin' => $submission->website_origin, 'recipient' => $submission->recipient]);
        Mail::to($submission->email)->send(new ContactAcknowledgement($submission, $source));

        $submission->update(['acknowledgement_status' => 'sent']);
        $submission->events()->create([
            'event' => 'acknowledgement_sent',
            'status' => 'sent',
            'message' => 'Requirements acknowledgement sent to the submitter.',
        ]);
    }

    public function failed(Throwable $exception): void
    {
        $submission = ContactSubmission::find($this->submissionId);
        if (! $submission) {
            return;
        }

        $submission->update(['acknowledgement_status' => 'failed']);
        $submission->events()->create([
            'event' => 'acknowledgement_failed',
            'status' => 'failed',
            'message' => 'Submitter acknowledgement failed after retries: '.$exception->getMessage(),
        ]);
    }
}
