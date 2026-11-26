<?php

namespace App\Http\Controllers;

use App\Mail\UserInvitationMail;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class AdminInvitationController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255'],
        ]);
        $email = mb_strtolower($validated['email']);
        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return back()->withErrors(['email' => 'A user with that email address already exists.'])->withInput();
        }

        $existingInvitation = UserInvitation::query()->where('email', $email)->first();
        if ($existingInvitation && ! $request->user()->isPlatformAdmin()
            && (int) $existingInvitation->tenant_id !== (int) $request->user()->tenant_id) {
            return back()->withErrors(['email' => 'That email address already has a pending invitation.'])->withInput();
        }

        $token = Str::random(64);
        $invitation = UserInvitation::updateOrCreate(
            ['email' => $email],
            [
                'name' => $validated['name'],
                'token_hash' => hash('sha256', $token),
                'tenant_id' => $request->user()->tenant_id,
                'invited_by' => $request->user()->id,
                'expires_at' => now()->addDay(),
                'accepted_at' => null,
            ],
        );

        try {
            Mail::to($invitation->email)->send(new UserInvitationMail(
                inviteeName: $invitation->name,
                acceptUrl: route('admin.signup.show', ['token' => $token]),
                expiresAt: $invitation->expires_at->toDayDateTimeString(),
                workspaceName: $invitation->tenant?->name ?? 'Contact Bridge',
            ));
        } catch (Throwable $exception) {
            $invitation->delete();
            Log::error('Contact Bridge invitation email failed', ['email' => $email, 'exception' => $exception::class]);

            return back()->with('error', 'The invitation could not be sent. Check the mail configuration and try again.');
        }

        return back()->with('success', 'Invitation sent. The signup link expires in 24 hours.');
    }

    public function show(string $token): View|RedirectResponse
    {
        $invitation = $this->findUsableInvitation($token);
        if (! $invitation) {
            return redirect()->route('admin.login')->withErrors([
                'email' => 'This signup link is invalid or has expired. Ask an administrator to send a new invitation.',
            ]);
        }

        return view('admin.auth.signup', compact('invitation', 'token'));
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($token, $validated) {
            $invitation = UserInvitation::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->first();

            if (! $invitation || ! $invitation->isUsable() || User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($invitation->email)])->exists()) {
                return null;
            }

            $user = User::create([
                'name' => $validated['name'],
                'email' => $invitation->email,
                'password' => $validated['password'],
                'is_admin' => true,
                'tenant_id' => $invitation->tenant_id,
                'email_verified_at' => now(),
            ]);

            $invitation->update(['accepted_at' => now()]);

            return $user;
        });

        if (! $user) {
            return back()->withErrors([
                'email' => 'This signup link is invalid or has expired. Ask an administrator to send a new invitation.',
            ]);
        }

        auth()->login($user);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard')->with('success', 'Your Contact Bridge account is ready.');
    }

    private function findUsableInvitation(string $token): ?UserInvitation
    {
        $invitation = UserInvitation::query()
            ->where('token_hash', hash('sha256', $token))
            ->first();

        return $invitation && $invitation->isUsable() && ! User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($invitation->email)])->exists()
            ? $invitation
            : null;
    }
}
