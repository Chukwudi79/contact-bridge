<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicSignupController extends Controller
{
    public function create(): View
    {
        return view('admin.auth.public-signup');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'organization' => ['required', 'string', 'max:160'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $email = mb_strtolower($validated['email']);

        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return back()->withErrors(['email' => 'An account already exists for that email. Sign in or reset your password.'])->withInput();
        }

        $tenant = DB::transaction(function () use ($validated, $email) {
            $slug = (Str::slug($validated['organization']) ?: 'workspace').'-'.Str::lower(Str::random(8));

            $tenant = Tenant::create(['name' => $validated['organization'], 'slug' => $slug]);
            $user = $tenant->users()->create([
                'name' => $validated['name'],
                'email' => $email,
                'password' => $validated['password'],
                'is_admin' => true,
                'email_verified_at' => now(),
            ]);

            return [$tenant, $user];
        });

        [, $user] = $tenant;
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard')->with('success', 'Your isolated Contact Bridge workspace is ready.');
    }
}
