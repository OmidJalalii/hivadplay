<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\ProjectSubmission;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GameController extends Controller
{
    public function index(Request $request): View
    {
        $games = Game::query()->with('studio')->published()
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q')->trim().'%';
                $query->where(fn ($q) => $q->where('title_fa', 'like', $term)->orWhere('title_en', 'like', $term)->orWhere('short_description_fa', 'like', $term));
            })
            ->when($request->filled('genre'), fn ($q) => $q->where('genre', $request->string('genre')->toString()))
            ->when($request->filled('platform'), fn ($q) => $q->whereJsonContains('platforms', $request->string('platform')->toString()))
            ->when($request->filled('opportunity'), function ($q) use ($request) {
                $column = match ($request->string('opportunity')->toString()) {
                    'ads' => 'allows_ads', 'investment' => 'allows_investment',
                    'customization' => 'allows_customization', 'campaigns' => 'allows_campaigns', default => null,
                };
                if ($column) $q->where($column, true);
            })
            ->latest('published_at')->paginate(9)->withQueryString();

        $genres = Game::published()->select('genre')->distinct()->orderBy('genre')->pluck('genre');
        return view('games.index', compact('games', 'genres'));
    }

    public function show(string $locale, Game $game): View
    {
        abort_unless($game->status === 'published', 404);
        $game->load(['studio', 'media', 'adSlots' => fn ($q) => $q->where('status', 'available')->with('media'), 'customizationOptions' => fn ($q) => $q->where('is_available', true), 'campaignPackages' => fn ($q) => $q->where('is_active', true), 'investmentOpportunity']);
        $project = ProjectSubmission::where('game_id', $game->id)->where('status', 'published')->first();
        return view('games.show', compact('game', 'project'));
    }
}

