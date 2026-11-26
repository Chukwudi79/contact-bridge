@extends('admin.auth.layout', ['title' => 'Complete your signup - Contact Bridge'])
@section('content')
<div class="eyebrow">Workspace invitation</div><h1>Set up your account</h1><p>You were invited as a dashboard administrator for {{ $invitation->tenant?->name ?? 'the Contact Bridge' }}. Choose a password to activate your account.</p>
@if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('admin.signup.accept', ['token' => $token]) }}">@csrf
<label for="name">Full name</label><input id="name" name="name" value="{{ old('name', $invitation->name) }}" required autocomplete="name">
<label for="email">Email address</label><input id="email" type="email" value="{{ $invitation->email }}" disabled><small style="display:block;margin-top:6px;color:#667085">This invitation is linked to this email address.</small>
<label for="password">Password</label><input id="password" type="password" name="password" minlength="8" required autocomplete="new-password">
<label for="password_confirmation">Confirm password</label><input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
<button type="submit">Create account</button></form>
@endsection
