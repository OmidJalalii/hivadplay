@extends('layouts.app')
@section('title', __('ui.login').' | '.__('ui.brand'))
@section('content')
<section class="auth-page"><div class="container auth-shell">
    <div class="auth-showcase"><span class="auth-orb"></span><div class="auth-showcase-copy"><span class="section-kicker">HIVAD PLAY</span><h1>{{ __('ui.hero_title_1') }}<br><em>{{ __('ui.hero_title_2') }}</em></h1><p>{{ __('ui.hero_description') }}</p><div class="auth-features"><span>✓ {{ __('ui.verified_games') }}</span><span>✓ {{ __('ui.role_panel') }}</span><span>✓ {{ __('ui.controlled_intro') }}</span></div></div></div>
    <div class="auth-card-wrap"><form class="auth-card" method="post" action="{{ route('login.store',['locale'=>app()->getLocale()]) }}">@csrf
        <a href="{{ route('home',['locale'=>app()->getLocale()]) }}" class="brand auth-brand"><span class="brand-mark"><i></i><i></i><i></i></span><strong>{{ __('ui.brand') }}</strong></a>
        <span class="eyebrow"><i></i>{{ __('ui.login') }}</span><h2>{{ __('ui.welcome_back') }}</h2><p>{{ __('ui.login_intro') }}</p>
        @if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
        <label class="field"><span>{{ __('ui.email_or_phone') }}</span><input name="login" value="{{ old('login') }}" autocomplete="username" required autofocus></label>
        <label class="field"><span>{{ __('ui.password') }}</span><input type="password" name="password" autocomplete="current-password" required></label>
        <label class="remember-row"><input type="checkbox" name="remember" value="1"><span>{{ __('ui.remember_me') }}</span></label>
        <button class="button button-primary full" type="submit">{{ __('ui.login') }}</button>
        <div class="auth-switch">{{ __('ui.no_account') }} <a href="{{ route('register',['locale'=>app()->getLocale()]) }}">{{ __('ui.register') }}</a></div>
    </form></div>
</div></section>
@endsection
