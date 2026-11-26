<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TestMailDeliveryCommandTest extends TestCase
{
    public function test_it_sends_a_test_email_to_the_requested_recipient(): void
    {
        Mail::fake();

        $this->artisan('mail:test', ['recipient' => 'recipient@example.com'])
            ->expectsOutputToContain('Mail delivery test accepted')
            ->assertExitCode(0);

        Mail::assertSent(function ($mail) {
            return $mail->hasTo('recipient@example.com')
                && $mail->subject === 'Contact Bridge mail delivery test';
        });
    }

    public function test_it_rejects_an_invalid_recipient(): void
    {
        $this->artisan('mail:test', ['recipient' => 'not-an-email'])
            ->expectsOutputToContain('Invalid recipient email address')
            ->assertExitCode(1);
    }
}
