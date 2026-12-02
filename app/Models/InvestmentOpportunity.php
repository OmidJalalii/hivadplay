<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class InvestmentOpportunity extends Model
{
    protected $fillable = ['game_id', 'stage', 'amount_min', 'amount_max', 'currency', 'use_of_funds_fa', 'use_of_funds_en', 'collaboration_types', 'status'];
    protected function casts(): array { return ['collaboration_types' => 'array']; }
    public function game(): BelongsTo { return $this->belongsTo(Game::class); }
}

