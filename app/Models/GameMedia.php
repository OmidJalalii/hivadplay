<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class GameMedia extends Model
{
    protected $fillable = ['game_id', 'type', 'path', 'alt_fa', 'alt_en', 'sort_order'];
    public function game(): BelongsTo { return $this->belongsTo(Game::class); }
}

