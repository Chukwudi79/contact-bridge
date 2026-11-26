@extends('admin.auth.layout', ['title' => 'Create a workspace - Contact Bridge'])
@section('content')
<div class="eyebrow">Get started</div><h1>Create your workspace</h1><p>Your account gets its own isolated Contact Bridge workspace. Other customers cannot see your sources or submissions.</p>
@if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('signup.store') }}">@csrf
<label for="organization">Organisation name</label><input id="organization" name="organization" value="{{ old('organization') }}" maxlength="160" required autocomplete="organization">
<label for="name">Your full name</label><input id="name" name="name" value="{{ old('name') }}" required autocomplete="name">
<label for="email">Work email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
<label for="password">Password</label><input id="password" type="password" name="password" minlength="8" required autocomplete="new-password">
<label for="password_confirmation">Confirm password</label><input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
<button type="submit">Create workspace</button></form>
<div class="links">Already have an account? <a href="{{ route('admin.login') }}">Sign in</a></div>
@endsection
