<?php

namespace Tests\Feature;

use App\Models\ContactSource;
use App\Models\ContactSubmission;
use App\Models\Tenant;
use App\Models\User;
use App\Mail\UserInvitationMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TenantSignupIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_signup_creates_a_new_isolated_workspace_and_logs_in_its_owner(): void
    {
        $this->get(route('signup'))->assertOk()->assertSee('Create your workspace');

        $this->post(route('signup.store'), [
            'organization' => 'North Star Finance',
            'name' => 'Ada Admin',
            'email' => 'ADA@northstar.example',
            'password' => 'StrongPassword123',
            'password_confirmation' => 'StrongPassword123',
        ])->assertRedirect(route('admin.dashboard'));

        $user = User::where('email', 'ada@northstar.example')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->is_admin);
        $this->assertDatabaseHas('tenants', ['id' => $user->tenant_id, 'name' => 'North Star Finance']);
        $this->assertNotNull($user->tenant_id);
    }

    public function test_tenant_admin_only_sees_and_manages_its_own_data(): void
    {
        $northStar = Tenant::create(['name' => 'North Star', 'slug' => 'north-star-test']);
        $harbor = Tenant::create(['name' => 'Harbor Finance', 'slug' => 'harbor-finance-test']);
        $northAdmin = User::factory()->create(['is_admin' => true, 'tenant_id' => $northStar->id, 'email' => 'north.admin@example.test']);
        User::factory()->create(['is_admin' => true, 'tenant_id' => $harbor->id, 'email' => 'harbor.admin@example.test']);
        $northSource = ContactSource::create([
            'tenant_id' => $northStar->id,
            'origin' => 'https://northstar.example',
            'recipient' => 'north@northstar.example',
            'is_active' => true,
        ]);
        $harborSource = ContactSource::create([
            'tenant_id' => $harbor->id,
            'origin' => 'https://harbor.example',
            'recipient' => 'hello@harbor.example',
            'is_active' => true,
        ]);
        $northSubmission = $this->makeSubmission($northStar, $northSource, 'NORTHSTAR PRIVATE MESSAGE');
        $harborSubmission = $this->makeSubmission($harbor, $harborSource, 'HARBOR PRIVATE MESSAGE');

        $this->actingAs($northAdmin)
            ->get(route('admin.submissions.index'))
            ->assertOk()
            ->assertSee('NORTHSTAR PRIVATE MESSAGE')
            ->assertDontSee('HARBOR PRIVATE MESSAGE');

        $this->get(route('admin.sources.index'))->assertOk()->assertSee($northSource->origin)->assertDontSee($harborSource->origin);
        $this->get(route('admin.users.index'))->assertOk()->assertSee('north.admin@example.test')->assertDontSee('harbor.admin@example.test');
        $this->get(route('admin.submissions.show', $harborSubmission))->assertNotFound();
        $this->patch(route('admin.submissions.update', $harborSubmission), ['status' => 'resolved'])->assertNotFound();
        $this->get(route('admin.sources.edit', $harborSource))->assertNotFound();

        $this->post(route('admin.sources.store'), [
            'origin' => 'https://new-northstar.example',
            'recipient' => 'ops@northstar.example',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('contact_sources', [
            'origin' => 'https://new-northstar.example',
            'tenant_id' => $northStar->id,
        ]);
        $this->assertDatabaseHas('contact_submissions', ['id' => $northSubmission->id, 'tenant_id' => $northStar->id]);
    }

    public function test_public_contact_submission_is_assigned_to_the_origin_workspace(): void
    {
        Mail::fake();
        Queue::fake();
        $tenant = Tenant::create(['name' => 'North Star', 'slug' => 'north-star-api-test']);
        ContactSource::create([
            'tenant_id' => $tenant->id,
            'origin' => 'https://northstar-api.example',
            'recipient' => 'contact@northstar.example',
            'is_active' => true,
        ]);

        $this->withHeader('Origin', 'https://northstar-api.example')->postJson('/api/contact', [
            'formKey' => 'workspace-intake',
            'formTitle' => 'Workspace intake',
            'organization' => 'North Star',
            'contact' => ['name' => 'Ada Admin', 'email' => 'ada@northstar.example'],
            'sections' => [['title' => 'Needs', 'fields' => [['label' => 'Area', 'value' => 'Operations']]]],
            'consent' => true,
        ])->assertAccepted();

        $this->assertDatabaseHas('contact_submissions', [
            'website_origin' => 'https://northstar-api.example',
            'tenant_id' => $tenant->id,
            'form_key' => 'workspace-intake',
        ]);
    }

    public function test_workspace_invitation_keeps_the_invited_admin_in_the_inviter_tenant(): void
    {
        Mail::fake();
        $tenant = Tenant::create(['name' => 'North Star', 'slug' => 'north-star-invite-test']);
        $admin = User::factory()->create(['is_admin' => true, 'tenant_id' => $tenant->id]);

        $this->actingAs($admin)->post(route('admin.users.invite'), [
            'name' => 'Team Admin',
            'email' => 'team.admin@northstar.example',
        ])->assertSessionHas('success');

        $mail = Mail::sent(UserInvitationMail::class)->first();
        $token = basename(parse_url($mail->acceptUrl, PHP_URL_PATH));
        $this->post(route('admin.signup.accept', ['token' => $token]), [
            'name' => 'Team Admin',
            'password' => 'StrongPassword123',
            'password_confirmation' => 'StrongPassword123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => 'team.admin@northstar.example',
            'tenant_id' => $tenant->id,
            'is_admin' => true,
        ]);
    }

    private function makeSubmission(Tenant $tenant, ContactSource $source, string $message): ContactSubmission
    {
        return ContactSubmission::create([
            'tenant_id' => $tenant->id,
            'website_origin' => $source->origin,
            'recipient' => $source->recipient,
            'first_name' => 'Visitor',
            'last_name' => 'Example',
            'email' => 'visitor@example.test',
            'product' => 'General Inquiry',
            'message' => $message,
            'status' => 'sent',
        ]);
    }
}
