<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Inquiry extends Model
{
    protected $fillable = ['game_id', 'user_id', 'type', 'name', 'company', 'phone', 'email', 'budget_min', 'budget_max', 'desired_start_at', 'message', 'payload', 'status'];
    protected function casts(): array { return ['payload' => 'array', 'desired_start_at' => 'date']; }
    public function game(): BelongsTo { return $this->belongsTo(Game::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}

