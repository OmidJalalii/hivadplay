<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdSlotMedia extends Model
{
    protected $table = 'ad_slot_media';
    protected $fillable = ['ad_slot_id', 'type', 'path', 'external_url', 'caption_fa', 'caption_en', 'sort_order', 'is_primary'];
    protected function casts(): array { return ['is_primary' => 'boolean']; }
    public function adSlot(): BelongsTo { return $this->belongsTo(AdSlot::class); }
    public function getLocalizedCaptionAttribute(): ?string { return app()->getLocale() === 'en' ? ($this->caption_en ?: $this->caption_fa) : $this->caption_fa; }
    public function getSourceAttribute(): ?string { return $this->path ? asset($this->path) : $this->external_url; }
}
