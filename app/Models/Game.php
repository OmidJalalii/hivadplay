<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Game extends Model
{
    protected $fillable = [
        'studio_id', 'slug', 'title_fa', 'title_en', 'short_description_fa', 'short_description_en',
        'description_fa', 'description_en', 'genre', 'platforms', 'release_status', 'audience',
        'cover_path', 'trailer_url', 'play_url', 'declared_players', 'is_featured', 'is_demo',
        'allows_ads', 'allows_investment', 'allows_customization', 'allows_campaigns', 'status', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'platforms' => 'array', 'is_featured' => 'boolean', 'is_demo' => 'boolean',
            'allows_ads' => 'boolean', 'allows_investment' => 'boolean',
            'allows_customization' => 'boolean', 'allows_campaigns' => 'boolean', 'published_at' => 'datetime',
        ];
    }

    public function studio(): BelongsTo { return $this->belongsTo(Studio::class); }
    public function media(): HasMany { return $this->hasMany(GameMedia::class); }
    public function adSlots(): HasMany { return $this->hasMany(AdSlot::class); }
    public function customizationOptions(): HasMany { return $this->hasMany(CustomizationOption::class); }
    public function campaignPackages(): HasMany { return $this->hasMany(CampaignPackage::class); }
    public function investmentOpportunity(): HasOne { return $this->hasOne(InvestmentOpportunity::class); }

    public function scopePublished(Builder $query): Builder { return $query->where('status', 'published'); }
    public function getLocalizedTitleAttribute(): string { return app()->getLocale() === 'en' ? ($this->title_en ?: $this->title_fa) : $this->title_fa; }
    public function getLocalizedShortDescriptionAttribute(): string { return app()->getLocale() === 'en' ? ($this->short_description_en ?: $this->short_description_fa) : $this->short_description_fa; }
    public function getLocalizedDescriptionAttribute(): string { return app()->getLocale() === 'en' ? ($this->description_en ?: $this->description_fa) : $this->description_fa; }
}

