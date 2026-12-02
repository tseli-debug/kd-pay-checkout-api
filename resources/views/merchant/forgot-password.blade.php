<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Forgot password | KD Pay</title><link rel="stylesheet" href="{{ asset('merchant.css') }}"></head>
<body class="login-page"><main class="login-layout"><a class="login-brand brand" href="{{ route('home') }}"><span class="brand-mark">KD</span><span>KD Pay</span></a><section class="login-panel"><div class="login-heading"><h1>Reset your <span>password.</span></h1><p>Enter your email and we’ll send you a reset link.</p></div>
@if (session('status')) <div role="status">{{ session('status') }}</div> @endif
@if ($errors->any()) <div class="form-error" role="alert">{{ $errors->first() }}</div> @endif
<form class="login-form" method="post" action="{{ route('password.email') }}">@csrf<label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" maxlength="255" required><button class="button login-submit" type="submit">Send reset link</button></form><p class="signup-prompt"><a href="{{ route('login') }}">Back to login</a></p></section></main></body></html>
