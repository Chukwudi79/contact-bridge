<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class TestMailDelivery extends Command
{
    protected $signature = 'mail:test
                            {recipient : Email address to send the test message to}
                            {--subject= : Optional subject for the test message}';

    protected $description = 'Send a synchronous test email to verify mail delivery configuration';

    public function handle(): int
    {
        $recipient = (string) $this->argument('recipient');
        $subject = (string) ($this->option('subject') ?: 'Contact Bridge mail delivery test');

        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $this->error("Invalid recipient email address: {$recipient}");

            return self::FAILURE;
        }

        $this->info("Sending test email via [".config('mail.default')."] to [{$recipient}]...");

        try {
            Mail::raw(
                "This is a mail delivery test from ".config('app.name').".\n\n"
                .'If you received this message, the configured mail transport accepted it.',
                function ($message) use ($recipient, $subject): void {
                    $message->to($recipient)->subject($subject);
                },
            );
        } catch (Throwable $exception) {
            $this->error('Mail delivery failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Mail delivery test accepted by the configured transport.');

        return self::SUCCESS;
    }
}
