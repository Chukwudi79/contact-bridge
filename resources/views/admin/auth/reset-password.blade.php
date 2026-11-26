@extends('admin.auth.layout', ['title' => 'Choose a new password - Contact Bridge'])
@section('content')
<div class="eyebrow">Account recovery</div><h1>Choose a new password</h1><p>Use at least eight characters. Your reset link can only be used once.</p>
@if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('password.update') }}">@csrf<input type="hidden" name="token" value="{{ $token }}"><label for="email">Email address</label><input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email"><label for="password">New password</label><input id="password" type="password" name="password" minlength="8" required autocomplete="new-password"><label for="password_confirmation">Confirm new password</label><input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password"><button type="submit">Reset password</button></form>
@endsection
