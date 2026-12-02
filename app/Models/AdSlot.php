<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class AdSlot extends Model
{
    protected $fillable = ['game_id', 'title_fa', 'title_en', 'description_fa', 'description_en', 'placement', 'placement_scene_fa', 'placement_scene_en', 'media_type', 'format', 'visibility_seconds', 'view_frequency', 'device_targets', 'audience_note_fa', 'audience_note_en', 'technical_requirements_fa', 'technical_requirements_en', 'asset_width', 'asset_height', 'video_max_seconds', 'duration_days', 'estimated_views', 'price', 'currency', 'preview_path', 'exclusive_category', 'starts_at', 'ends_at', 'status'];
    protected function casts(): array { return ['device_targets' => 'array', 'exclusive_category' => 'boolean', 'starts_at' => 'date', 'ends_at' => 'date']; }
    public function game(): BelongsTo { return $this->belongsTo(Game::class); }
    public function media(): HasMany { return $this->hasMany(AdSlotMedia::class)->orderBy('sort_order'); }
    public function getLocalizedTitleAttribute(): string { return app()->getLocale() === 'en' ? ($this->title_en ?: $this->title_fa) : $this->title_fa; }
    public function getLocalizedDescriptionAttribute(): ?string { return app()->getLocale() === 'en' ? ($this->description_en ?: $this->description_fa) : $this->description_fa; }
    public function getLocalizedSceneAttribute(): ?string { return app()->getLocale() === 'en' ? ($this->placement_scene_en ?: $this->placement_scene_fa) : $this->placement_scene_fa; }
    public function getLocalizedAudienceNoteAttribute(): ?string { return app()->getLocale() === 'en' ? ($this->audience_note_en ?: $this->audience_note_fa) : $this->audience_note_fa; }
    public function getLocalizedRequirementsAttribute(): ?string { return app()->getLocale() === 'en' ? ($this->technical_requirements_en ?: $this->technical_requirements_fa) : $this->technical_requirements_fa; }
}

