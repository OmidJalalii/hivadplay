@extends('layouts.app')
@section('title', __('ui.register').' | '.__('ui.brand'))
@section('content')
<section class="auth-page register-page"><div class="container auth-shell">
    <div class="auth-showcase"><span class="auth-orb"></span><div class="auth-showcase-copy"><span class="section-kicker">HIVAD PLAY</span><h1>{{ __('ui.create_account') }}</h1><p>{{ __('ui.register_intro') }}</p><div class="auth-role-preview"><b>01</b><span>{{ __('ui.role_owner') }}</span><b>02</b><span>{{ __('ui.role_brand') }}</span><b>03</b><span>{{ __('ui.role_investor') }}</span></div></div></div>
    <div class="auth-card-wrap"><form class="auth-card auth-card-wide" method="post" action="{{ route('register.store',['locale'=>app()->getLocale()]) }}" data-role-form>@csrf
        <a href="{{ route('home',['locale'=>app()->getLocale()]) }}" class="brand auth-brand"><span class="brand-mark"><i></i><i></i><i></i></span><strong>{{ __('ui.brand') }}</strong></a>
        <span class="eyebrow"><i></i>{{ __('ui.register') }}</span><h2>{{ __('ui.create_account') }}</h2><p>{{ __('ui.register_intro') }}</p>
        @if($errors->any())<div class="alert error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <div class="role-picker">@foreach(['owner','brand','investor'] as $role)<label><input type="radio" name="role" value="{{ $role }}" @checked(old('role','owner')===$role)><span><i></i><strong>{{ __('ui.role_'.$role) }}</strong></span></label>@endforeach</div>
        <div class="form-grid"><label class="field"><span>{{ __('ui.owner_name') }}</span><input name="name" value="{{ old('name') }}" required></label><label class="field"><span>{{ __('ui.phone') }}</span><input name="phone" value="{{ old('phone') }}" required></label><label class="field full-span"><span>{{ __('ui.email') }}</span><input type="email" name="email" value="{{ old('email') }}" required></label>
            <label class="field role-extra" data-for-role="owner"><span>{{ __('ui.studio_name') }}</span><input name="studio_name" value="{{ old('studio_name') }}"></label>
            <label class="field role-extra" data-for-role="investor" hidden><span>{{ __('ui.investor_type') }}</span><select name="investor_type"><option value="individual">{{ __('ui.individual') }}</option><option value="company">{{ __('ui.company') }}</option><option value="fund">{{ __('ui.fund') }}</option></select></label>
            <label class="field role-extra" data-for-role="investor" hidden><span>{{ __('ui.ticket_max') }}</span><input type="number" min="1" name="ticket_max" value="{{ old('ticket_max') }}"></label>
            <label class="field"><span>{{ __('ui.password') }}</span><input type="password" name="password" minlength="8" required></label><label class="field"><span>{{ __('ui.password_confirmation') }}</span><input type="password" name="password_confirmation" minlength="8" required></label>
        </div>
        <button class="button button-primary full" type="submit">{{ __('ui.register') }}</button><div class="auth-switch">{{ __('ui.has_account') }} <a href="{{ route('login',['locale'=>app()->getLocale()]) }}">{{ __('ui.login') }}</a></div>
    </form></div>
</div></section>
@endsection
