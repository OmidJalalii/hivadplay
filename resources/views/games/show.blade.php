@extends('layouts.app')
@section('title', $game->localized_title.' | '.__('ui.brand'))
@section('description', $game->localized_short_description)
@section('content')
<section class="game-detail-hero"><div class="container detail-hero-grid">
    <div class="detail-cover"><img src="{{ asset($game->cover_path ?: 'assets/images/game-default.svg') }}" alt="{{ $game->localized_title }}">@if($game->is_demo)<span class="cover-badge">{{ __('ui.demo') }}</span>@endif</div>
    <div class="detail-summary"><div class="crumbs"><a href="{{ route('games.index', ['locale' => app()->getLocale()]) }}">{{ __('ui.games') }}</a><span>/</span><span>{{ $game->localized_title }}</span></div><span class="genre-badge static">{{ $game->genre }}</span><h1>{{ $game->localized_title }}</h1><p class="lead">{{ $game->localized_short_description }}</p>
        <div class="detail-meta"><div><small>{{ __('ui.studio') }}</small><strong>{{ $game->studio->name }}</strong></div><div><small>{{ __('ui.platform') }}</small><strong>{{ implode(' · ', array_map('strtoupper', $game->platforms ?? [])) }}</strong></div><div><small>{{ __('ui.release_status') }}</small><strong>{{ $game->release_status }}</strong></div></div>
        <div class="hero-actions">@if($game->play_url)<a class="button button-primary" href="{{ $game->play_url }}" target="_blank" rel="nofollow">{{ __('ui.play_demo') }}</a>@endif<a class="button button-secondary" href="#opportunities">{{ __('ui.view_game') }}</a></div>
    </div>
</div></section>

<section class="detail-content section"><div class="container detail-layout">
    <div class="detail-main">
        <article class="content-card"><h2>{{ __('ui.about_game') }}</h2><p>{{ $game->localized_description ?: $game->localized_short_description }}</p></article>
        @if($project)
            <article class="content-card project-gallery">
                <h2>{{ __('submission.options.'.$project->data['kind']) }}</h2>
                <p>{{ __('submission.options.'.$game->release_status) }} · {{ $project->data['display_name'] }}</p>
                @if(!empty($project->files['logo']))
                    <img class="project-logo" alt="{{ __('submission.fields.logo') }}" src="{{ route('submissions.media', ['project' => $project, 'key' => 'logo']) }}">
                @endif
                @if($project->files['screenshots'] ?? [])
                    <div class="project-shots">
                        @foreach($project->files['screenshots'] as $index => $file)
                            <img loading="lazy" src="{{ route('submissions.media', ['project' => $project, 'key' => 'screenshots-'.$index]) }}" alt="{{ __('submission.gallery') }} {{ $index + 1 }}">
                        @endforeach
                    </div>
                @endif
                @if(!empty($project->files['video']))
                    <video controls playsinline preload="none" src="{{ route('submissions.media', ['project' => $project, 'key' => 'video']) }}"></video>
                @endif
                @if($game->trailer_url)<p><a rel="noopener noreferrer" target="_blank" href="{{ $game->trailer_url }}">{{ __('submission.trailer_link') }}</a></p>@endif
                <p><strong>{{ __('submission.funds_public') }}:</strong> {{ number_format($project->data['amount']) }} IRR</p>
                <p class="project-text">{{ $project->data['funds'] }}</p>
            </article>
        @endif
        <div id="opportunities" class="opportunity-stack">
            @if($game->allows_ads)
            <section class="opportunity-section"><div class="opportunity-head"><div class="path-icon icon-placement">@include('components.path-icon',['type'=>'placement'])</div><div><h2>{{ __('ui.ad_slots') }}</h2><p>{{ __('ui.ads_desc') }}</p></div></div>
                <div class="ad-placement-list">@forelse($game->adSlots as $slot)@php($primary=$slot->media->firstWhere('is_primary',true) ?? $slot->media->first())<article class="ad-placement-card">
                    <div class="placement-media" data-placement-gallery>@if($primary)@if($primary->type==='video')<video src="{{ $primary->source }}" controls muted playsinline></video>@else<img src="{{ $primary->source }}" alt="{{ $slot->localized_title }}">@endif @elseif($slot->preview_path)<img src="{{ asset($slot->preview_path) }}" alt="{{ $slot->localized_title }}">@else<div class="placement-empty">{{ __('ui.no_media_yet') }}</div>@endif
                        <span class="media-caption">{{ __('ui.placement_preview') }}</span>@if($slot->media->count()>1)<div class="media-thumbs">@foreach($slot->media as $media)<button type="button" data-media-source="{{ $media->source }}" data-media-type="{{ $media->type }}">@if($media->type==='image')<img src="{{ $media->source }}" alt="">@else<span>▶</span>@endif</button>@endforeach</div>@endif</div>
                    <div class="placement-content"><div class="placement-top"><span class="status-dot">{{ __('ui.available') }}</span><span>{{ $slot->media_type }}</span></div><h3>{{ $slot->localized_title }}</h3><p>{{ $slot->localized_description }}</p><dl class="placement-specs"><div><dt>{{ __('ui.placement') }}</dt><dd>{{ $slot->placement }}</dd></div>@if($slot->localized_scene)<div><dt>{{ __('ui.scene') }}</dt><dd>{{ $slot->localized_scene }}</dd></div>@endif<div><dt>{{ __('ui.format') }}</dt><dd>{{ $slot->format ?: '—' }}</dd></div>@if($slot->asset_width)<div><dt>{{ __('ui.dimensions') }}</dt><dd>{{ $slot->asset_width }}×{{ $slot->asset_height }} px</dd></div>@endif @if($slot->visibility_seconds)<div><dt>{{ __('ui.exposure') }}</dt><dd>{{ $slot->visibility_seconds }}s · {{ $slot->view_frequency }}</dd></div>@endif @if($slot->estimated_views)<div><dt>{{ __('ui.estimated_views') }}</dt><dd>{{ number_format($slot->estimated_views) }}</dd></div>@endif</dl>
                        @if($slot->localized_audience_note)<div class="placement-note"><strong>{{ __('ui.audience_note') }}</strong><p>{{ $slot->localized_audience_note }}</p></div>@endif @if($slot->localized_requirements)<div class="placement-note"><strong>{{ __('ui.requirements') }}</strong><p>{{ $slot->localized_requirements }}</p></div>@endif
                        <div class="placement-cta"><div><small>{{ $slot->duration_days }} {{ __('ui.days') }}</small><strong>{{ $slot->price ? number_format($slot->price).' '.$slot->currency : __('ui.contact_for_price') }}</strong></div>@if(!auth()->check() || auth()->user()->hasRole('brand','admin'))<a class="button button-primary" href="{{ route('inquiries.create',['locale'=>app()->getLocale(),'game'=>$game,'type'=>'ad','slot'=>$slot->id]) }}">{{ auth()->check() ? __('ui.request') : __('ui.sign_in_to_request') }}</a>@endif</div>
                    </div></article>@empty<p class="muted-box">{{ __('ui.contact_for_price') }}</p>@endforelse</div>
            </section>@endif

            @if($game->allows_customization)
            <section class="opportunity-section"><div class="opportunity-head"><div class="path-icon icon-custom">@include('components.path-icon',['type'=>'custom'])</div><div><h2>{{ __('ui.custom_options') }}</h2><p>{{ __('ui.customization_desc') }}</p></div></div>
                <div class="option-list">@foreach($game->customizationOptions as $option)<div class="option-row"><span class="checkmark">✓</span><div><h3>{{ $option->localized_title }}</h3><p>{{ $option->complexity }} · {{ $option->delivery_days }} {{ __('ui.days') }}</p></div><strong>{{ $option->base_price ? number_format($option->base_price) : __('ui.contact_for_price') }}</strong></div>@endforeach</div>
                @if(!auth()->check() || auth()->user()->hasRole('brand','admin'))<a class="button button-primary" href="{{ route('inquiries.create',['locale'=>app()->getLocale(),'game'=>$game,'type'=>'customization']) }}">{{ auth()->check() ? __('ui.request') : __('ui.sign_in_to_request') }}</a>@endif
            </section>@endif

            @if($game->allows_campaigns)
            <section class="opportunity-section"><div class="opportunity-head"><div class="path-icon icon-campaign">@include('components.path-icon',['type'=>'campaign'])</div><div><h2>{{ __('ui.campaign_packages') }}</h2><p>{{ __('ui.campaigns_desc') }}</p></div></div>
                <div class="package-grid">@foreach($game->campaignPackages as $package)<article class="package-card"><span>{{ $package->occasion }}</span><h3>{{ $package->localized_title }}</h3><div class="package-number"><strong>{{ $package->duration_days }}</strong><small>{{ __('ui.days') }}</small></div><ul>@foreach(($package->features ?? []) as $feature)<li>{{ $feature }}</li>@endforeach</ul><strong class="price">{{ $package->base_price ? number_format($package->base_price) : __('ui.contact_for_price') }}</strong>@if(!auth()->check() || auth()->user()->hasRole('brand','admin'))<a class="button button-secondary full" href="{{ route('inquiries.create',['locale'=>app()->getLocale(),'game'=>$game,'type'=>'campaign','package'=>$package->id]) }}">{{ auth()->check() ? __('ui.request') : __('ui.sign_in_to_request') }}</a>@endif</article>@endforeach</div>
            </section>@endif

            @if($game->allows_investment && $game->investmentOpportunity)
            <section class="opportunity-section investment-panel"><div class="opportunity-head"><div class="path-icon icon-match">@include('components.path-icon',['type'=>'match'])</div><div><h2>{{ __('ui.investor_intro') }}</h2><p>{{ __('ui.investment_desc') }}</p></div></div><div class="investment-facts"><div><small>{{ __('ui.stage') }}</small><strong>{{ $game->investmentOpportunity->stage }}</strong></div><div><small>{{ __('ui.investment_range') }}</small><strong>{{ number_format($game->investmentOpportunity->amount_min) }} – {{ number_format($game->investmentOpportunity->amount_max) }}</strong></div></div>@if(!auth()->check() || auth()->user()->hasRole('investor','admin'))<a class="button button-dark" href="{{ route('inquiries.create',['locale'=>app()->getLocale(),'game'=>$game,'type'=>'investment_intro']) }}">{{ auth()->check() ? __('ui.request') : __('ui.sign_in_to_request') }}</a>@endif</section>
            @endif
        </div>
    </div>
    <aside class="detail-aside"><div class="sticky-card"><span class="section-kicker">{{ __('ui.work_with_game') }}</span><h3>{{ $game->localized_title }}</h3><div class="aside-paths">@if($game->allows_ads)<a href="#opportunities">{{ __('ui.ads') }}<span>←</span></a>@endif @if($game->allows_customization)<a href="#opportunities">{{ __('ui.customization') }}<span>←</span></a>@endif @if($game->allows_campaigns)<a href="#opportunities">{{ __('ui.campaigns') }}<span>←</span></a>@endif @if($game->allows_investment)<a href="#opportunities">{{ __('ui.investment') }}<span>←</span></a>@endif</div><p>{{ __('ui.controlled_intro_note') }}</p></div></aside>
</div></section>
@endsection

