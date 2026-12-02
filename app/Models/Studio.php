<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Studio extends Model
{
    protected $fillable = ['user_id', 'name', 'legal_name', 'bio_fa', 'bio_en', 'website', 'country', 'city', 'verification_status'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function games(): HasMany { return $this->hasMany(Game::class); }
}

