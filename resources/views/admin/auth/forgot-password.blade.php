@extends('admin.auth.layout', ['title' => 'Reset password - Contact Bridge'])
@section('content')
<div class="eyebrow">Account recovery</div><h1>Forgot your password?</h1><p>Enter your account email and we’ll send a secure link to choose a new password.</p>
@if(session('status'))<div class="alert">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('password.email') }}">@csrf<label for="email">Email address</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"><button type="submit">Send reset link</button></form>
<div class="links"><a href="{{ route('admin.login') }}">Return to sign in</a></div>
@endsection
