<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Create admin account | KD Pay</title><link rel="stylesheet" href="{{ asset('merchant.css') }}"></head>
<body class="login-page"><main class="login-layout"><a class="login-brand brand" href="{{ route('home') }}"><span class="brand-mark">KD</span><span>KD Pay</span></a><section class="login-panel"><div class="login-heading"><span class="eyebrow">STAFF ACCESS</span><h1>Create admin account</h1><p>{{ $invitation === null ? 'Enter the QA setup code to create the first administrator.' : 'Accept your staff invitation.' }}</p></div>
@if ($errors->any()) <div class="form-error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
<form class="login-form" method="post" action="{{ $invitation === null ? route('admin.register.store') : route('admin.register.invite.store', request()->route('token')) }}">@csrf
<label for="name">Full name</label><input id="name" name="name" type="text" autocomplete="name" value="{{ old('name') }}" required maxlength="255">
@if ($invitation === null)
<label for="email">Staff email</label><input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required maxlength="255">
<label for="setup_key">Admin setup code</label><input id="setup_key" name="setup_key" type="password" autocomplete="off" required>
@else
<p><strong>Staff email:</strong> {{ $invitation->email }}</p>
@endif
<label for="password">Password (at least 12 characters)</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
<label for="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
<button class="button login-submit" type="submit">Create admin account</button></form><p class="signup-prompt">Already have an account? <a href="{{ route('admin.login') }}">Log in</a></p></section></main></body></html>
