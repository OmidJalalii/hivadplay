<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectSubmission extends Model
{
    protected $fillable = ['user_id', 'game_id', 'status', 'data', 'files', 'review_note'];

    protected function casts(): array { return ['data' => 'array', 'files' => 'array']; }

    public function game(): BelongsTo { return $this->belongsTo(Game::class); }
}
