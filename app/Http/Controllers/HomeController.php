<?php

namespace App\Http\Controllers;

use App\Models\Game;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $featuredGames = Game::query()->with('studio')->published()->where('is_featured', true)->latest('published_at')->take(3)->get();
        $stats = [
            'games' => Game::published()->count(),
            'opportunities' => Game::published()->where(fn ($q) => $q->where('allows_ads', true)->orWhere('allows_customization', true)->orWhere('allows_campaigns', true))->count(),
            'categories' => Game::published()->distinct('genre')->count('genre'),
        ];

        return view('home', compact('featuredGames', 'stats'));
    }
}

