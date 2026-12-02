<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InquiryController extends Controller
{
    public function create(string $locale, Game $game, string $type): View
    {
        $this->ensureAvailable($game, $type);
        $this->authorizeType(request(), $type);
        $game->load(['adSlots.media', 'customizationOptions', 'campaignPackages']);
        return view('orders.create', compact('game', 'type'));
    }

    public function store(Request $request, string $locale, Game $game, string $type): RedirectResponse
    {
        $this->ensureAvailable($game, $type);
        $this->authorizeType($request, $type);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'company' => ['nullable', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:24'], 'email' => ['required', 'email', 'max:190'],
            'budget_min' => ['nullable', 'numeric', 'min:0'], 'budget_max' => ['nullable', 'numeric', 'gte:budget_min'],
            'desired_start_at' => ['nullable', 'date', 'after_or_equal:today'], 'message' => ['nullable', 'string', 'max:3000'],
            'selected_items' => ['nullable', 'array'], 'selected_items.*' => ['string', 'max:120'],
        ]);
        $data['game_id'] = $game->id; $data['user_id'] = $request->user()->id; $data['type'] = $type; $data['payload'] = ['selected_items' => $data['selected_items'] ?? []]; unset($data['selected_items']);
        Inquiry::create($data);
        return redirect()->route('games.show', ['locale' => $locale, 'game' => $game])->with('success', __('ui.request_received'));
    }

    private function ensureAvailable(Game $game, string $type): void
    {
        abort_unless($game->status === 'published', 404);
        if ($type === 'investment_intro') {
            abort_unless($game->allows_investment && $game->investmentOpportunity()->where('status', 'open')->exists(), 404);
        }
    }

    private function authorizeType(Request $request, string $type): void
    {
        if (in_array($request->user()->role, ['admin', 'expert'], true)) return;
        abort_if($type === 'investment_intro' && $request->user()->role !== 'investor', 403);
        abort_if($type !== 'investment_intro' && $request->user()->role !== 'brand', 403);
    }
}

