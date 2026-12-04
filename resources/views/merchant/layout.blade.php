<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title') | KD Pay</title><link rel="stylesheet" href="{{ asset('merchant.css') }}"></head>
<body class="dashboard-page">
<aside class="dashboard-sidebar">
    <a class="brand dashboard-brand" href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('developer.dashboard') }}"><span class="brand-mark">KD</span><span>KD Pay</span></a>
    <nav class="dashboard-nav" aria-label="Dashboard navigation">
        @if (auth()->user()->isAdmin())
        <a class="{{ request()->routeIs('admin.dashboard') || request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">Admin dashboard</a>
        <a class="{{ request()->routeIs('admin.links') ? 'active' : '' }}" href="{{ route('admin.links') }}">Payment links</a>
        <a class="{{ request()->routeIs('admin.merchant-accounts') ? 'active' : '' }}" href="{{ route('admin.merchant-accounts') }}">Merchant accounts</a>
        <a class="{{ request()->routeIs('admin.activity') ? 'active' : '' }}" href="{{ route('admin.activity') }}">API activity</a>
        @else
        <a class="{{ request()->routeIs('developer.dashboard') || request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('developer.dashboard') }}">Dashboard</a>
        <a class="{{ request()->routeIs('merchant.transactions', 'developer.transactions') ? 'active' : '' }}" href="{{ route('developer.transactions') }}">Transactions</a>
        <a class="{{ request()->routeIs('merchant.links', 'developer.links') ? 'active' : '' }}" href="{{ route('developer.links') }}">Payment Links</a>
        <a class="{{ request()->routeIs('developer.merchant-accounts') ? 'active' : '' }}" href="{{ route('developer.merchant-accounts') }}">Merchant accounts</a>
        <a class="{{ request()->routeIs('developer.credentials') ? 'active' : '' }}" href="{{ route('developer.credentials') }}">API credentials</a>
        <a class="{{ request()->routeIs('merchant.withdrawals', 'developer.withdrawals') ? 'active' : '' }}" href="{{ route('developer.withdrawals') }}">Withdrawals</a>
        <a class="{{ request()->routeIs('merchant.settings', 'developer.settings') ? 'active' : '' }}" href="{{ route('developer.settings') }}">Settings</a>
        @endif
        <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Log out</button></form>
    </nav>
    <div class="sidebar-bottom"><span class="sidebar-avatar">KD</span><span><strong>{{ auth()->user()->business_name ?: auth()->user()->name }}</strong><small>{{ auth()->user()->isAdmin() ? 'Administrator' : 'Developer account' }}</small></span></div>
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
