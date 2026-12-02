<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class CustomizationOption extends Model
{
    protected $fillable = ['game_id', 'key', 'title_fa', 'title_en', 'description_fa', 'description_en', 'complexity', 'base_price', 'delivery_days', 'is_available'];
    protected function casts(): array { return ['is_available' => 'boolean']; }
    public function game(): BelongsTo { return $this->belongsTo(Game::class); }
    public function getLocalizedTitleAttribute(): string { return app()->getLocale() === 'en' ? ($this->title_en ?: $this->title_fa) : $this->title_fa; }
}

