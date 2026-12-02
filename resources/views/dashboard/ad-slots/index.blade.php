@extends('layouts.app')
@section('title', __('ui.ad_slot_manager').' | '.__('ui.brand'))
@section('content')
<section class="dashboard-page"><div class="container dashboard-shell">@include('dashboard.partials.sidebar')<div class="dashboard-content">
    <div class="dashboard-head"><div><span class="section-kicker">{{ __('ui.manage_ad_slots') }}</span><h1>{{ __('ui.ad_slot_manager') }}</h1><p>{{ __('ui.ad_slot_manager_intro') }}</p></div></div>
    @forelse($games as $game)<section class="manage-game-card"><div class="manage-game-head"><div><span>{{ $game->status }}</span><h2>{{ $game->localized_title }}</h2></div><a class="button button-primary button-sm" href="{{ route('dashboard.ad-slots.create',['locale'=>app()->getLocale(),'game'=>$game]) }}">+ {{ __('ui.add_ad_slot') }}</a></div>
        <div class="slot-manage-grid">@forelse($game->adSlots as $slot)<article class="slot-manage-card">@php($media=$slot->media->firstWhere('is_primary',true) ?? $slot->media->first())@if($media && $media->type==='image')<img src="{{ $media->source }}" alt="{{ $slot->localized_title }}">@elseif($slot->preview_path)<img src="{{ asset($slot->preview_path) }}" alt="{{ $slot->localized_title }}">@else<div class="slot-placeholder"><span>＋</span></div>@endif<div><span class="status-pill">{{ $slot->status }}</span><h3>{{ $slot->localized_title }}</h3><p>{{ $slot->placement }} · {{ $slot->format }}</p><a href="{{ route('dashboard.ad-slots.edit',['locale'=>app()->getLocale(),'slot'=>$slot]) }}">{{ __('ui.edit') }} ←</a></div></article>@empty<div class="empty-inline">{{ __('ui.no_media_yet') }}</div>@endforelse</div>
    </section>@empty<div class="empty-state"><strong>{{ __('ui.empty') }}</strong><a class="button button-primary" href="{{ route('submissions.create',['locale'=>app()->getLocale()]) }}">{{ __('ui.new_game') }}</a></div>@endforelse
</div></div></section>
@endsection
