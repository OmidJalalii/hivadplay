<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class CampaignPackage extends Model
{
    protected $fillable = ['game_id', 'title_fa', 'title_en', 'occasion', 'duration_days', 'capacity', 'features', 'base_price', 'currency', 'is_active'];
    protected function casts(): array { return ['features' => 'array', 'is_active' => 'boolean']; }
    public function game(): BelongsTo { return $this->belongsTo(Game::class); }
    public function getLocalizedTitleAttribute(): string { return app()->getLocale() === 'en' ? ($this->title_en ?: $this->title_fa) : $this->title_fa; }
}

