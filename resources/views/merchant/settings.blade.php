@extends('merchant.layout')
@section('title', 'Settings')
@section('content')
<div class="dashboard-heading"><div><h1>Settings</h1><p>Your merchant account details.</p></div></div>
<section class="settings-card"><h2>Personal information</h2><form method="post" action="{{ route('developer.settings.update') }}">@csrf @method('PATCH')<div class="settings-grid">
<label><span>Name</span><input name="name" value="{{ old('name', auth()->user()->name) }}" maxlength="255" required></label>
<label><span>Business name</span><input name="business_name" value="{{ old('business_name', auth()->user()->business_name) }}" maxlength="255"></label>
<label><span>Email address</span><input value="{{ auth()->user()->email }}" readonly></label>
<label><span>Phone number</span><input name="phone" value="{{ old('phone', auth()->user()->phone) }}" maxlength="32"></label>
</div><div class="settings-footer"><button class="button" type="submit">Save changes</button></div></form></section>
@endsection
