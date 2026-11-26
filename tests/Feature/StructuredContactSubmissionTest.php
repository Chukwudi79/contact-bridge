<?php

namespace Tests\Feature;

use App\Jobs\SendContactAcknowledgement;
use App\Jobs\SendContactSubmission;
use App\Mail\ContactAcknowledgement;
use App\Mail\ContactSubmission as ContactSubmissionMail;
use App\Models\ContactSource;
use App\Models\ContactSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StructuredContactSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        ContactSource::create([
            'origin' => 'https://platform-a.example',
            'recipient' => 'inbox@example.com',
            'is_active' => true,
            'pdf_attachment_enabled' => true,
        ]);
    }

    public function test_allowed_origin_can_submit_generic_structured_json_and_queues_both_emails(): void
    {
        Queue::fake();

        $response = $this->withHeader('Origin', 'https://platform-a.example')
            ->postJson('/api/contact', $this->payload());

        $response->assertAccepted()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('acknowledgement_status', 'pending')
            ->assertJsonStructure(['pdf_url']);

        $submission = ContactSubmission::firstOrFail();
        $this->assertSame('inbox@example.com', $submission->recipient);
        $this->assertSame('Northstar Capital', $submission->organization);
        $this->assertSame('MoniERP Pre-Demo Requirements', $submission->form_title);
        $this->assertSame('Loans', $submission->structured_payload['sections'][1]['groups'][0]['title']);

        Queue::assertPushed(SendContactSubmission::class, fn ($job) => $job->submissionId === $submission->id);
        Queue::assertPushed(SendContactAcknowledgement::class, fn ($job) => $job->submissionId === $submission->id);

        Storage::fake('local');
        $this->get($response->json('pdf_url'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('cache-control', 'no-store, private');
        Storage::disk('local')->assertExists('contact-submissions/'.$submission->id.'.pdf');
    }

    public function test_structured_submission_generates_private_pdf_and_sends_company_and_submitter_emails(): void
    {
        Mail::fake();
        Queue::fake();
        Storage::fake('local');
        Storage::fake('public');
        $logoPath = 'contact-email-logos/test-brand.png';
        Storage::disk('public')->put($logoPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC', true));
        ContactSource::where('origin', 'https://platform-a.example')->update(['email_logo_path' => $logoPath]);

        $this->withHeader('Origin', 'https://platform-a.example')
            ->postJson('/api/contact', $this->payload())
            ->assertAccepted();

        $submission = ContactSubmission::firstOrFail();
        (new SendContactSubmission($submission->id))->handle();
        (new SendContactAcknowledgement($submission->id))->handle();
        $submission->refresh();

        $this->assertSame('sent', $submission->status);
        $this->assertSame('sent', $submission->acknowledgement_status);
        $this->assertNotEmpty($submission->pdf_path);
        Storage::disk('local')->assertExists($submission->pdf_path);

        $pdfBytes = Storage::disk('local')->get($submission->pdf_path);
        $this->assertStringContainsString('/Subtype /Image', $pdfBytes);
        Mail::assertSent(ContactSubmissionMail::class, function (ContactSubmissionMail $mail) use ($pdfBytes) {
            $mail->assertHasAttachedData($pdfBytes, 'Northstar-Capital.pdf', ['mime' => 'application/pdf']);

            return $mail->hasTo('inbox@example.com')
                && $mail->hasReplyTo('jane@northstar.example')
                && $mail->submission['form_title'] === 'MoniERP Pre-Demo Requirements';
        });
        Mail::assertSent(ContactAcknowledgement::class, function (ContactAcknowledgement $mail) {
            return $mail->hasTo('jane@northstar.example')
                && $mail->subjectLine === 'MoniERP – Requirements Review and Next Steps'
                && str_contains($mail->messageBody, 'Dear Northstar Capital,')
                && str_contains($mail->messageBody, 'provide feedback within one week');
        });
    }

    public function test_admin_can_view_structured_answers_and_download_the_pdf(): void
    {
        Storage::fake('local');
        $submission = ContactSubmission::create([
            'website_origin' => 'https://platform-a.example',
            'recipient' => 'inbox@example.com',
            'first_name' => 'Jane Smith',
            'last_name' => '',
            'email' => 'jane@northstar.example',
            'product' => 'MoniERP Pre-Demo Requirements',
            'message' => 'Structured form submission: MoniERP Pre-Demo Requirements',
            'form_key' => 'monierp-pre-demo',
            'form_title' => 'MoniERP Pre-Demo Requirements',
            'organization' => 'Northstar Capital',
            'contact_name' => 'Jane Smith',
            'structured_payload' => $this->payload(),
            'pdf_path' => 'contact-submissions/1.pdf',
            'status' => 'sent',
            'acknowledgement_status' => 'sent',
        ]);
        Storage::disk('local')->put($submission->pdf_path, '%PDF-1.4 test');
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.submissions.show', $submission))
            ->assertOk()
            ->assertSee('Northstar Capital')
            ->assertSee('Credit assessment')
            ->assertSee('Essential');

        $this->actingAs($admin)
            ->get(route('admin.submissions.pdf', $submission))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_structured_payload_cannot_choose_a_recipient_or_skip_consent(): void
    {
        $payload = $this->payload();
        $payload['recipient'] = 'attacker@example.com';

        $this->withHeader('Origin', 'https://platform-a.example')
            ->postJson('/api/contact', $payload)
            ->assertUnprocessable();

        unset($payload['recipient']);
        $payload['consent'] = false;
        $this->withHeader('Origin', 'https://platform-a.example')
            ->postJson('/api/contact', $payload)
            ->assertUnprocessable();

        $this->assertDatabaseCount('contact_submissions', 0);
    }

    public function test_disabling_pdf_attachments_omits_download_url_and_company_attachment(): void
    {
        Mail::fake();
        Queue::fake();
        Storage::fake('local');
        ContactSource::where('origin', 'https://platform-a.example')->update(['pdf_attachment_enabled' => false]);

        $response = $this->withHeader('Origin', 'https://platform-a.example')
            ->postJson('/api/contact', $this->payload());

        $response->assertAccepted()->assertJsonPath('pdf_url', null);
        $submission = ContactSubmission::firstOrFail();
        (new SendContactSubmission($submission->id))->handle();

        $submission->refresh();
        $this->assertNull($submission->pdf_path);
        Mail::assertSent(ContactSubmissionMail::class, fn (ContactSubmissionMail $mail) => $mail->hasTo('inbox@example.com')
            && $mail->attachments === []
            && $mail->rawAttachments === []
            && $mail->diskAttachments === []);
        $this->assertSame([], Storage::disk('local')->allFiles('contact-submissions'));
    }

    public function test_cleanup_command_deletes_pdfs_older_than_one_hour_and_clears_submission_path(): void
    {
        Storage::fake('local');
        $oldPath = 'contact-submissions/expired.pdf';
        $recentPath = 'contact-submissions/recent.pdf';
        Storage::disk('local')->put($oldPath, '%PDF-1.4 expired');
        Storage::disk('local')->put($recentPath, '%PDF-1.4 recent');
        touch(Storage::disk('local')->path($oldPath), now()->subMinutes(61)->getTimestamp());
        touch(Storage::disk('local')->path($recentPath), now()->subMinutes(20)->getTimestamp());

        $submission = ContactSubmission::create([
            'website_origin' => 'https://platform-a.example',
            'recipient' => 'inbox@example.com',
            'first_name' => 'Jane Smith',
            'last_name' => '',
            'email' => 'jane@northstar.example',
            'product' => 'MoniERP Pre-Demo Requirements',
            'message' => 'Structured form submission: MoniERP Pre-Demo Requirements',
            'form_key' => 'monierp-pre-demo',
            'form_title' => 'MoniERP Pre-Demo Requirements',
            'organization' => 'Northstar Capital',
            'contact_name' => 'Jane Smith',
            'structured_payload' => $this->payload(),
            'pdf_path' => $oldPath,
            'status' => 'sent',
        ]);

        $this->artisan('contact-submissions:clean-pdfs')->assertSuccessful();

        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($recentPath);
        $this->assertNull($submission->fresh()->pdf_path);
    }

    private function payload(): array
    {
        return [
            'formKey' => 'monierp-pre-demo',
            'formTitle' => 'MoniERP Pre-Demo Requirements',
            'organization' => 'Northstar Capital',
            'contact' => [
                'name' => 'Jane Smith',
                'email' => 'jane@northstar.example',
                'phone' => '+234 800 000 0000',
                'jobTitle' => 'Head of Operations',
            ],
            'sections' => [
                [
                    'title' => '01 · Organisation details',
                    'fields' => [
                        ['label' => 'Country of operation', 'value' => 'Nigeria'],
                        ['label' => 'Estimated system users', 'value' => '26–100'],
                    ],
                ],
                [
                    'title' => '02 · Modules and requirements',
                    'groups' => [[
                        'title' => 'Loans',
                        'priority' => 'Essential',
                        'selected' => ['Loan applications', 'Credit assessment'],
                        'notes' => 'Support multiple branches.',
                    ]],
                ],
                [
                    'title' => '04 · Demonstration priorities',
                    'fields' => [['label' => 'Top requirements', 'value' => 'Show the loan approval process.']],
                ],
            ],
            'consent' => true,
        ];
    }
}
