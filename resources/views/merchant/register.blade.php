<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Create account | KD Pay</title><link rel="stylesheet" href="{{ asset('merchant.css') }}"></head>
<body class="login-page"><main class="login-layout"><a class="login-brand brand" href="{{ route('home') }}"><span class="brand-mark">KD</span><span>KD Pay</span></a><section class="login-panel"><div class="login-heading"><span class="eyebrow">GET STARTED</span><h1>Create your <span>account.</span></h1><p>Set up your merchant account to manage payments.</p></div>
@if ($errors->any()) <div class="form-error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
<form class="login-form" method="post" action="{{ route('developer.register.store') }}">@csrf
<label for="name">Full name</label><input id="name" name="name" type="text" autocomplete="name" value="{{ old('name') }}" maxlength="255" required>
<label for="business_name">Business name</label><input id="business_name" name="business_name" type="text" autocomplete="organization" value="{{ old('business_name') }}" maxlength="255" required>
<label for="phone">Phone number (optional)</label><input id="phone" name="phone" type="tel" autocomplete="tel" value="{{ old('phone') }}" maxlength="32">
<label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" maxlength="255" required>
<label for="password">Password (at least 12 characters)</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
<label for="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
<button class="button login-submit" type="submit">Create account</button></form><p class="signup-prompt">Already have an account? <a href="{{ route('developer.login') }}">Log in</a></p></section></main></body></html>
