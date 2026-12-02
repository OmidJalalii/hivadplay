<article class="game-card">
    <a href="{{ route('games.show', ['locale' => app()->getLocale(), 'game' => $game]) }}" class="game-cover">
        <img src="{{ asset($game->cover_path ?: 'assets/images/game-default.svg') }}" alt="{{ $game->localized_title }}">
        @if($game->is_demo)<span class="cover-badge">{{ __('ui.demo') }}</span>@endif
        <span class="genre-badge">{{ $game->genre }}</span>
    </a>
    <div class="game-card-body">
        <div class="game-meta"><span>{{ $game->studio->name }}</span><span>{{ implode(' · ', $game->platforms ?? []) }}</span></div>
        <h3><a href="{{ route('games.show', ['locale' => app()->getLocale(), 'game' => $game]) }}">{{ $game->localized_title }}</a></h3>
        <p>{{ $game->localized_short_description }}</p>
        <div class="opportunity-icons" aria-label="{{ __('ui.available_paths') }}">
            @if($game->allows_ads)<span title="{{ __('ui.ads') }}">AD</span>@endif
            @if($game->allows_investment)<span title="{{ __('ui.investment') }}">INV</span>@endif
            @if($game->allows_customization)<span title="{{ __('ui.customization') }}">CUS</span>@endif
            @if($game->allows_campaigns)<span title="{{ __('ui.campaigns') }}">CMP</span>@endif
        </div>
        <a class="text-link" href="{{ route('games.show', ['locale' => app()->getLocale(), 'game' => $game]) }}">{{ __('ui.view_game') }} <span>←</span></a>
    </div>
</article>

