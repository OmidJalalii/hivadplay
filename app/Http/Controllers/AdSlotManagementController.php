<?php

namespace App\Http\Controllers;

use App\Models\AdSlot;
use App\Models\AdSlotMedia;
use App\Models\Game;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdSlotManagementController extends Controller
{
    public function index(Request $request): View
    {
        $games = $this->manageableGames($request)->with(['adSlots.media'])->latest()->get();
        return view('dashboard.ad-slots.index', compact('games'));
    }

    public function create(Request $request, string $locale, Game $game): View
    {
        $this->authorizeGame($request, $game);
        return view('dashboard.ad-slots.form', ['game' => $game, 'slot' => new AdSlot]);
    }

    public function store(Request $request, string $locale, Game $game): RedirectResponse
    {
        $this->authorizeGame($request, $game);
        $data = $this->validated($request);
        DB::transaction(function () use ($request, $game, $data) {
            $slot = $game->adSlots()->create($data);
            $this->storeMedia($request, $slot);
            $game->update(['allows_ads' => true]);
        });
        return redirect()->route('dashboard.ad-slots.index', ['locale' => $locale])->with('success', __('ui.ad_slot_saved'));
    }

    public function edit(Request $request, string $locale, AdSlot $slot): View
    {
        $this->authorizeGame($request, $slot->game);
        $slot->load('media');
        return view('dashboard.ad-slots.form', ['game' => $slot->game, 'slot' => $slot]);
    }

    public function update(Request $request, string $locale, AdSlot $slot): RedirectResponse
    {
        $this->authorizeGame($request, $slot->game);
        $data = $this->validated($request);
        DB::transaction(function () use ($request, $slot, $data) {
            $slot->update($data);
            $this->storeMedia($request, $slot);
        });
        return redirect()->route('dashboard.ad-slots.index', ['locale' => $locale])->with('success', __('ui.ad_slot_saved'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title_fa' => ['required','string','max:190'], 'title_en' => ['nullable','string','max:190'],
            'description_fa' => ['required','string','max:2000'], 'description_en' => ['nullable','string','max:2000'],
            'placement' => ['required','string','max:190'], 'placement_scene_fa' => ['required','string','max:250'], 'placement_scene_en' => ['nullable','string','max:250'],
            'media_type' => ['required','in:environment_poster,billboard,results_screen,rewarded_video,product_placement,custom'],
            'format' => ['nullable','string','max:80'], 'visibility_seconds' => ['nullable','integer','min:1','max:3600'], 'view_frequency' => ['nullable','string','max:120'],
            'device_targets' => ['nullable','array'], 'device_targets.*' => ['in:web,android,ios,pc,console,vr,exhibition'],
            'audience_note_fa' => ['nullable','string','max:1000'], 'audience_note_en' => ['nullable','string','max:1000'],
            'technical_requirements_fa' => ['nullable','string','max:2000'], 'technical_requirements_en' => ['nullable','string','max:2000'],
            'asset_width' => ['nullable','integer','min:1','max:16000'], 'asset_height' => ['nullable','integer','min:1','max:16000'],
            'video_max_seconds' => ['nullable','integer','min:1','max:600'], 'duration_days' => ['required','integer','min:1','max:3650'],
            'estimated_views' => ['nullable','integer','min:0'], 'price' => ['nullable','numeric','min:0'], 'currency' => ['required','in:IRR,USD,EUR'],
            'exclusive_category' => ['nullable','boolean'], 'starts_at' => ['nullable','date'], 'ends_at' => ['nullable','date','after_or_equal:starts_at'],
            'status' => ['required','in:available,reserved,sold,inactive'],
            'media_files' => ['nullable','array','max:10'],
            'media_files.*' => ['file','mimes:jpg,jpeg,png,webp,mp4,webm,mov','max:51200'],
            'video_url' => ['nullable','url','max:500'],
        ]);
        unset($data['media_files'], $data['video_url']);
        $data['exclusive_category'] = $request->boolean('exclusive_category');
        $data['device_targets'] = $data['device_targets'] ?? [];
        return $data;
    }

    private function storeMedia(Request $request, AdSlot $slot): void
    {
        $hasPrimary = $slot->media()->where('is_primary', true)->exists();
        $next = (int) $slot->media()->max('sort_order') + 1;
        foreach ($request->file('media_files', []) as $file) {
            $isVideo = str_starts_with((string) $file->getMimeType(), 'video/');
            $path = $file->store('ad-slots/'.$slot->id, 'public');
            AdSlotMedia::create(['ad_slot_id' => $slot->id, 'type' => $isVideo ? 'video' : 'image', 'path' => 'storage/'.$path, 'sort_order' => $next++, 'is_primary' => ! $hasPrimary]);
            $hasPrimary = true;
        }
        if ($request->filled('video_url')) {
            AdSlotMedia::create(['ad_slot_id' => $slot->id, 'type' => 'video', 'external_url' => $request->string('video_url')->toString(), 'sort_order' => $next, 'is_primary' => ! $hasPrimary]);
        }
    }

    private function manageableGames(Request $request)
    {
        $query = Game::query();
        if (! $request->user()->hasRole('admin', 'expert')) {
            $query->whereHas('studio', fn ($q) => $q->where('user_id', $request->user()->id));
        }
        return $query;
    }

    private function authorizeGame(Request $request, Game $game): void
    {
        if ($request->user()->hasRole('admin', 'expert')) return;
        abort_unless($game->studio()->where('user_id', $request->user()->id)->exists(), 403);
    }
}
