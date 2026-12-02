<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'fa' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('ui.brand'))</title>
    <meta name="description" content="@yield('description', __('ui.footer_about'))">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/project-flow.css') }}">
</head>
<body>
@php($locale = app()->getLocale())
<header class="site-header">
    <div class="container nav-wrap">
        <a href="{{ route('home', ['locale' => $locale]) }}" class="brand" aria-label="{{ __('ui.brand') }}">
            <span class="brand-mark"><i></i><i></i><i></i></span>
            <span><strong>{{ __('ui.brand') }}</strong><small>{{ __('ui.tagline') }}</small></span>
        </a>
        <button class="nav-toggle" type="button" aria-label="Menu" data-nav-toggle><span></span><span></span></button>
        <nav class="main-nav" data-nav>
            <a href="{{ route('home', ['locale' => $locale]) }}">{{ __('ui.home') }}</a>
            <a href="{{ route('games.index', ['locale' => $locale]) }}">{{ __('ui.games') }}</a>
            <a href="{{ route('home', ['locale' => $locale]) }}#how-it-works">{{ __('ui.how_it_works') }}</a>
            @if(!auth()->check() || auth()->user()->hasRole('owner','admin'))<a href="{{ route('submissions.create', ['locale' => $locale]) }}">{{ __('ui.submit_game') }}</a>@endif
            @if(auth()->user()?->hasRole('expert','admin'))<a href="{{ route('submissions.queue', ['locale' => $locale]) }}">{{ __('submission.queue') }}</a>@endif
        </nav>
        <div class="nav-actions">
            <a class="lang-switch" href="{{ route('home', ['locale' => $locale === 'fa' ? 'en' : 'fa']) }}">{{ __('ui.switch_language') }}</a>
            @auth<a class="nav-user" href="{{ route('dashboard', ['locale' => $locale]) }}"><span>{{ mb_substr(auth()->user()->name,0,1) }}</span><b>{{ auth()->user()->name }}</b></a>@else<a class="button button-secondary button-sm" href="{{ route('login', ['locale' => $locale]) }}">{{ __('ui.login') }}</a><a class="button button-ghost button-sm" href="{{ route('register', ['locale' => $locale]) }}">{{ __('ui.register') }}</a>@endauth
        </div>
    </div>
</header>

@if(session('success'))
    <div class="container"><div class="alert success">{{ session('success') }}</div></div>
@endif

<main>@yield('content')</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a class="brand footer-brand" href="{{ route('home', ['locale' => $locale]) }}"><span class="brand-mark"><i></i><i></i><i></i></span><strong>{{ __('ui.brand') }}</strong></a>
            <p>{{ __('ui.footer_about') }}</p>
        </div>
        <div><h4>{{ __('ui.footer_product') }}</h4><a href="{{ route('games.index', ['locale' => $locale]) }}">{{ __('ui.games') }}</a><a href="{{ route(auth()->check() ? 'dashboard' : 'register', ['locale' => $locale]) }}">{{ auth()->check() ? __('ui.dashboard') : __('ui.register') }}</a></div>
        <div><h4>{{ __('ui.footer_company') }}</h4><a href="#">{{ __('ui.contact') }}</a><a href="#">{{ __('ui.privacy') }}</a><a href="#">{{ __('ui.terms') }}</a></div>
    </div>
    <div class="container footer-bottom"><span>© {{ date('Y') }} {{ __('ui.brand') }}</span><span>Hivad IT · {{ __('ui.company_slogan') }}</span></div>
</footer>
<script src="{{ asset('assets/js/app.js') }}" defer></script>
</body>
</html>

