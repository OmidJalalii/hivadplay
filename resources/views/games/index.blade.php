@extends('layouts.app')
@section('title', __('ui.games').' | '.__('ui.brand'))
@section('content')
<section class="page-hero compact"><div class="container"><span class="eyebrow"><i></i>{{ __('ui.hero_eyebrow') }}</span><h1>{{ __('ui.games') }}</h1><p>{{ __('ui.four_paths_subtitle') }}</p></div></section>
<section class="catalog-section"><div class="container catalog-layout">
    <aside class="filters-panel" data-filter-panel>
        <div class="filter-head"><h2>{{ __('ui.filter') }}</h2><button type="button" data-filter-close>×</button></div>
        <form method="get" action="{{ route('games.index', ['locale' => app()->getLocale()]) }}">
            <label class="field"><span>{{ __('ui.search_games') }}</span><input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('ui.search_games') }}"></label>
            <label class="field"><span>{{ __('ui.genre') }}</span><select name="genre"><option value="">{{ __('ui.all') }}</option>@foreach($genres as $genre)<option value="{{ $genre }}" @selected(request('genre') === $genre)>{{ $genre }}</option>@endforeach</select></label>
            <label class="field"><span>{{ __('ui.platform') }}</span><select name="platform"><option value="">{{ __('ui.all') }}</option>@foreach(['web','android','ios','pc','console','vr','exhibition'] as $platform)<option value="{{ $platform }}" @selected(request('platform') === $platform)>{{ strtoupper($platform) }}</option>@endforeach</select></label>
            <div class="field"><span>{{ __('ui.opportunity') }}</span><div class="radio-list">
                @foreach(['' => __('ui.all'), 'ads' => __('ui.ads'), 'investment' => __('ui.investment'), 'customization' => __('ui.customization'), 'campaigns' => __('ui.campaigns')] as $value => $label)
                    <label><input type="radio" name="opportunity" value="{{ $value }}" @checked(request('opportunity', '') === $value)><span>{{ $label }}</span></label>
                @endforeach
            </div></div>
            <button class="button button-primary full" type="submit">{{ __('ui.filter') }}</button>
            <a class="clear-link" href="{{ route('games.index', ['locale' => app()->getLocale()]) }}">{{ __('ui.clear_filters') }}</a>
        </form>
    </aside>
    <div class="catalog-main">
        <div class="catalog-toolbar"><p><strong>{{ $games->total() }}</strong> {{ __('ui.results') }}</p><button class="button button-secondary mobile-filter" type="button" data-filter-open>{{ __('ui.filter') }}</button></div>
        <div class="games-grid">@forelse($games as $game)<x-game-card :game="$game" />@empty<div class="empty-state"><strong>{{ __('ui.no_results') }}</strong><a href="{{ route('games.index', ['locale' => app()->getLocale()]) }}">{{ __('ui.clear_filters') }}</a></div>@endforelse</div>
        <div class="pagination">{{ $games->links() }}</div>
    </div>
</div></section>
@endsection

