<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Inquiry;
use App\Models\InvestmentOpportunity;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $gameQuery = Game::query();
        $requestQuery = Inquiry::query()->with('game');

        if ($user->role === 'owner') {
            $gameQuery->whereHas('studio', fn ($q) => $q->where('user_id', $user->id));
            $requestQuery->whereHas('game.studio', fn ($q) => $q->where('user_id', $user->id));
        } elseif (in_array($user->role, ['brand', 'investor'], true)) {
            $requestQuery->where('user_id', $user->id);
            if ($user->role === 'investor') $requestQuery->where('type', 'investment_intro');
            $gameQuery->whereRaw('1 = 0');
        }

        $games = (clone $gameQuery)->withCount('adSlots')->latest()->take(6)->get();
        $requests = (clone $requestQuery)->latest()->take(8)->get();
        $metrics = [
            'games' => (clone $gameQuery)->count(),
            'published' => (clone $gameQuery)->published()->count(),
            'requests' => (clone $requestQuery)->count(),
            'active' => (clone $requestQuery)->whereNotIn('status', ['closed', 'cancelled'])->count(),
        ];
        $opportunities = $user->role === 'investor'
            ? InvestmentOpportunity::with('game')->where('status', 'open')->latest()->take(6)->get()
            : collect();

        return view('dashboard.index', compact('metrics', 'requests', 'games', 'opportunities', 'user'));
    }
}

