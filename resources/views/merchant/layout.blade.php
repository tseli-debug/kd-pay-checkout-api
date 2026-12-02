<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title') | KD Pay</title><link rel="stylesheet" href="{{ asset('merchant.css') }}"></head>
<body class="dashboard-page">
<aside class="dashboard-sidebar">
    <a class="brand dashboard-brand" href="{{ route('dashboard') }}"><span class="brand-mark">KD</span><span>KD Pay</span></a>
    <nav class="dashboard-nav" aria-label="Dashboard navigation">
        <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a>
        <a class="{{ request()->routeIs('merchant.transactions') ? 'active' : '' }}" href="{{ route('merchant.transactions') }}">Transactions</a>
        <a class="{{ request()->routeIs('merchant.links') ? 'active' : '' }}" href="{{ route('merchant.links') }}">Payment Links</a>
        <a class="{{ request()->routeIs('merchant.withdrawals') ? 'active' : '' }}" href="{{ route('merchant.withdrawals') }}">Withdrawals</a>
        <a class="{{ request()->routeIs('merchant.settings') ? 'active' : '' }}" href="{{ route('merchant.settings') }}">Settings</a>
        <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Log out</button></form>
    </nav>
    <div class="sidebar-bottom"><span class="sidebar-avatar">KD</span><span><strong>{{ auth()->user()->business_name ?: auth()->user()->name }}</strong><small>Merchant account</small></span></div>
</aside>
<main class="dashboard-main">
    <header class="dashboard-topbar"><strong>KD Pay</strong><span>{{ auth()->user()->name }}</span></header>
    <div class="dashboard-content">
        @if (session('status')) <div class="dashboard-alert success-alert" role="status">{{ session('status') }}</div> @endif
        @if ($errors->any()) <div class="dashboard-alert error-alert" role="alert">{{ $errors->first() }}</div> @endif
        @yield('content')
    </div>
</main>
</body></html>
