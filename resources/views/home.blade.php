@extends('layouts.app')
@section('title', __('ui.brand').' | '.__('ui.tagline'))
@section('content')
<section class="play-hero" data-play-hero>
    <div class="play-grid-bg"></div><div class="play-glow glow-yellow"></div><div class="play-glow glow-purple"></div>
    <div class="play-particles" aria-hidden="true">@for($i=0;$i<12;$i++)<i style="--i:{{ $i }}"></i>@endfor</div>
    <div class="container play-hero-grid">
        <div class="play-hero-copy" data-reveal>
            <div class="live-badge"><span></span>{{ __('ui.hero_eyebrow') }}</div>
            <h1>{{ __('ui.hero_title_1') }}<br><em>{{ __('ui.hero_title_2') }}</em></h1>
            <p>{{ __('ui.hero_description') }}</p>
            <div class="play-hero-actions"><a class="button play-primary" href="{{ route('games.index', ['locale' => app()->getLocale()]) }}">{{ __('ui.explore_games') }} <span>↗</span></a><a class="button play-secondary" href="{{ route('submissions.create', ['locale' => app()->getLocale()]) }}">{{ __('ui.submit_game') }}</a></div>
            <div class="play-audiences"><div><span>01</span><strong>{{ __('ui.for_game_owners') }}</strong><small>{{ __('ui.creator_action') }}</small></div><div><span>02</span><strong>{{ __('ui.for_brands') }}</strong><small>{{ __('ui.brand_action') }}</small></div></div>
        </div>

        <div class="play-stage" data-parallax-root data-reveal>
            <div class="stage-orbit orbit-one"></div><div class="stage-orbit orbit-two"></div>
            <div class="game-console" data-parallax="7">
                <div class="console-top"><div class="console-dots"><i></i><i></i><i></i></div><span>HIVAD PLAY / LIVE GAME</span><b><i></i>{{ __('ui.live_market') }}</b></div>
                <div class="console-scene"><img src="{{ asset('assets/images/hero-game.svg') }}" alt="{{ __('ui.sample_game_name') }}"><div class="scene-scan"></div>
                    <button class="game-hotspot hotspot-one" type="button"><i></i><span>{{ __('ui.ad_placement') }}<small>{{ __('ui.open_for_booking') }}</small></span></button>
                    <button class="game-hotspot hotspot-two" type="button"><i></i><span>{{ __('ui.campaigns') }}<small>{{ __('ui.campaign_ready') }}</small></span></button>
                    <div class="console-hud"><div><small>{{ __('ui.sample_game_page') }}</small><strong>{{ __('ui.sample_game_name') }}</strong></div><span>WEB · MOBILE</span></div>
                </div>
                <div class="console-bottom"><div class="console-paths"><span>AD</span><span>INV</span><span>CUS</span><span>CMP</span></div><div class="console-progress"><small>{{ __('ui.commercial_layer') }}</small><i><b></b></i></div></div>
            </div>
            <div class="play-float float-revenue" data-parallax="14"><span>↗</span><div><small>{{ __('ui.revenue_engine') }}</small><strong>{{ __('ui.active_opportunity') }}</strong></div></div>
            <div class="play-float float-campaign" data-parallax="10"><i></i><div><small>{{ __('ui.new_campaign') }}</small><strong>{{ __('ui.yalda_night') }}</strong></div><b>14D</b></div>
        </div>
    </div>
    <div class="container play-trustbar" data-reveal>
        <div><strong data-counter="{{ $stats['games'] }}">0</strong><span>{{ __('ui.verified_games') }}</span></div><i></i>
        <div><strong data-counter="4">0</strong><span>{{ __('ui.commercial_paths') }}</span></div><i></i>
        <div><strong data-counter="{{ $stats['categories'] }}">0</strong><span>{{ __('ui.game_categories') }}</span></div>
        <p><span>✓</span>{{ __('ui.verified_flow') }} <b>·</b> {{ __('ui.no_fund_custody') }}</p>
    </div>
</section>

<div class="play-ticker" aria-hidden="true"><div>@foreach([__('ui.ads'),__('ui.investment'),__('ui.customization'),__('ui.campaigns'),__('ui.ads'),__('ui.investment'),__('ui.customization'),__('ui.campaigns')] as $label)<span>{{ $label }} <i>✦</i></span>@endforeach</div></div>

<section class="section play-paths-section">
    <div class="container"><div class="play-section-head" data-reveal><div><span class="play-kicker">01 / {{ __('ui.collaboration_opportunities') }}</span><h2>{{ __('ui.four_paths') }}</h2></div><p>{{ __('ui.four_paths_subtitle') }}</p></div>
        <div class="play-path-grid">
            @foreach([['01','ads','ads_desc','placement'],['02','investment','investment_desc','match'],['03','customization','customization_desc','custom'],['04','campaigns','campaigns_desc','campaign']] as $path)
            <a class="play-path-card" data-reveal href="{{ route('games.index', ['locale' => app()->getLocale(), 'opportunity' => $path[1] === 'investment' ? 'investment' : ($path[1] === 'ads' ? 'ads' : $path[1])]) }}"><div class="path-card-top"><span>{{ $path[0] }}</span><b>↗</b></div><div class="play-path-icon icon-{{ $path[3] }}">@include('components.path-icon', ['type' => $path[3]])</div><h3>{{ __('ui.'.$path[1]) }}</h3><p>{{ __('ui.'.$path[2]) }}</p><small>{{ __('ui.discover_path') }}</small></a>
            @endforeach
        </div>
    </div>
</section>

<section class="play-engine-section"><div class="container play-engine-grid">
    <div class="engine-demo" data-reveal>
        <div class="engine-label"><i></i>{{ __('ui.sample_experience') }}</div><div class="engine-screen"><img src="{{ asset('assets/images/game-teahouse.svg') }}" alt="{{ __('ui.game_poster') }}"><span class="engine-target target-a"><i></i><b>{{ __('ui.placement_label') }}</b></span><span class="engine-target target-b"><i></i><b>{{ __('ui.brand_customizable') }}</b></span><div class="engine-gradient"></div><div class="engine-player"><button type="button">▶</button><div><small>00:18 / 01:00</small><i><b></b></i></div></div></div>
        <div class="engine-specs"><div><span>1920×1080</span><small>{{ __('ui.dimensions') }}</small></div><div><span>12 SEC</span><small>{{ __('ui.exposure') }}</small></div><div><span>WEB / APP</span><small>{{ __('ui.device_targets') }}</small></div></div>
    </div>
    <div class="engine-copy" data-reveal><span class="play-kicker">02 / {{ __('ui.commercial_layer') }}</span><h2>{{ __('ui.commercial_layer_title') }}</h2><p>{{ __('ui.commercial_layer_desc') }}</p><div class="engine-feature-list"><article><span>01</span><div><h3>{{ __('ui.real_placement') }}</h3><p>{{ __('ui.real_placement_desc') }}</p></div></article><article><span>02</span><div><h3>{{ __('ui.structured_brief') }}</h3><p>{{ __('ui.structured_brief_desc') }}</p></div></article><article><span>03</span><div><h3>{{ __('ui.managed_execution') }}</h3><p>{{ __('ui.managed_execution_desc') }}</p></div></article></div><a class="play-text-link" href="{{ route('games.index',['locale'=>app()->getLocale()]) }}">{{ __('ui.explore_games') }} <span>←</span></a></div>
</div></section>

<section class="section play-featured-section"><div class="container"><div class="play-section-head" data-reveal><div><span class="play-kicker">03 / {{ __('ui.market_selection') }}</span><h2>{{ __('ui.featured_games') }}</h2></div><div><p>{{ __('ui.featured_subtitle') }}</p><a class="play-text-link" href="{{ route('games.index', ['locale' => app()->getLocale()]) }}">{{ __('ui.view_all') }} <span>←</span></a></div></div><div class="games-grid play-games-grid">@forelse($featuredGames as $game)<div data-reveal><x-game-card :game="$game" /></div>@empty<div class="empty-state">{{ __('ui.seed_hint') }}</div>@endforelse</div></div></section>

<section class="play-process-section" id="how-it-works"><div class="play-process-glow"></div><div class="container"><div class="play-section-head light" data-reveal><div><span class="play-kicker">04 / {{ __('ui.collaboration_path') }}</span><h2>{{ __('ui.steps_title') }}</h2></div><p>{{ __('ui.steps_subtitle') }}</p></div><div class="play-process-grid">
    @foreach([[__('ui.step_1'),__('ui.step_1_desc')],[__('ui.step_2'),__('ui.step_2_desc')],[__('ui.step_3'),__('ui.step_3_desc')],[__('ui.step_4'),__('ui.step_4_desc')]] as $i => $step)<article data-reveal><span>{{ str_pad($i+1,2,'0',STR_PAD_LEFT) }}</span><div class="process-symbol">{!! ['＋','⌁','◎','↗'][$i] !!}</div><h3>{{ $step[0] }}</h3><p>{{ $step[1] }}</p></article>@endforeach
</div></div></section>

<section class="play-final-cta"><div class="container"><div class="play-cta-box" data-reveal><div class="cta-pixels"><i></i><i></i><i></i><i></i></div><div><span class="play-kicker">{{ __('ui.for_game_creators') }}</span><h2>{{ __('ui.cta_title') }}</h2><p>{{ __('ui.cta_description') }}</p></div><div class="cta-actions"><a class="button play-dark-button" href="{{ route('submissions.create', ['locale' => app()->getLocale()]) }}">{{ __('ui.submit_game') }} <span>↗</span></a><small>{{ __('ui.start_free_note') }}</small></div></div></div></section>
@endsection
