<?php

namespace Tests\Feature;

use App\Mail\UserInvitationMail;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminAuthenticationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_inviting_a_dashboard_user_requires_admin_access(): void
    {
        Mail::fake();

        $this->post(route('admin.users.invite'), [
            'name' => 'Unapproved User',
            'email' => 'unapproved@example.com',
        ])->assertRedirect(route('admin.login'));

        $this->assertDatabaseMissing('user_invitations', ['email' => 'unapproved@example.com']);
        Mail::assertNothingSent();
    }

    public function test_admin_can_invite_a_user_to_choose_their_password_and_signup_link_is_one_time(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post(route('admin.users.invite'), [
            'name' => 'Invited User',
            'email' => 'invitee@example.com',
        ])->assertSessionHas('success');

        $invitation = UserInvitation::where('email', 'invitee@example.com')->firstOrFail();
        $this->assertNull($invitation->accepted_at);
        $this->assertTrue($invitation->expires_at->isFuture());
        Mail::assertSent(UserInvitationMail::class, function (UserInvitationMail $mail) {
            $html = $mail->render();

            return $mail->hasTo('invitee@example.com')
                && str_contains($mail->acceptUrl, '/admin/signup/')
                && str_contains($html, 'You’re invited, Invited User')
                && str_contains($html, 'Create your account');
        });

        $mail = Mail::sent(UserInvitationMail::class)->first();
        $token = basename(parse_url($mail->acceptUrl, PHP_URL_PATH));

        $this->get(route('admin.signup.show', ['token' => $token]))
            ->assertOk()
            ->assertSee('Set up your account')
            ->assertSee('invitee@example.com');

        $this->post(route('admin.signup.accept', ['token' => $token]), [
            'name' => 'Invited User',
            'password' => 'StrongPassword123',
            'password_confirmation' => 'StrongPassword123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseHas('users', ['email' => 'invitee@example.com', 'is_admin' => true]);
        $this->assertNotNull($invitation->fresh()->accepted_at);
        $this->assertAuthenticated();

        $this->post(route('admin.signup.accept', ['token' => $token]), [
            'name' => 'Invited User',
            'password' => 'AnotherPassword123',
            'password_confirmation' => 'AnotherPassword123',
        ])->assertSessionHasErrors();
    }

    public function test_signup_link_expires_after_24_hours(): void
    {
        $invitation = UserInvitation::create([
            'name' => 'Expired User',
            'email' => 'expired@example.com',
            'token_hash' => hash('sha256', 'expired-invitation-token'),
            'expires_at' => now()->subSecond(),
        ]);

        $this->get(route('admin.signup.show', ['token' => 'expired-invitation-token']))
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors();

        $this->assertDatabaseMissing('users', ['email' => $invitation->email]);
    }

    public function test_password_reset_is_available_and_changes_the_password(): void
    {
        Notification::fake();
        $user = User::factory()->create(['is_admin' => true]);

        $this->get(route('password.request'))->assertOk()->assertSee('Forgot your password?');
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status', 'If an account exists for that email, a password reset link has been sent.');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token) {
            $token = $notification->token;
            return true;
        });

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Choose a new password');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'UpdatedPassword123',
            'password_confirmation' => 'UpdatedPassword123',
        ])->assertRedirect(route('admin.login'))
            ->assertSessionHas('status', 'Your password has been reset. You can now sign in.');

        $this->assertTrue(Hash::check('UpdatedPassword123', $user->fresh()->password));
    }

    public function test_password_reset_request_has_the_same_confirmation_for_unknown_email(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'unknown@example.com'])
            ->assertSessionHas('status', 'If an account exists for that email, a password reset link has been sent.');

        Notification::assertNothingSent();
    }
}
