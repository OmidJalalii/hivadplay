<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class InvestorProfile extends Model
{
    protected $fillable = ['user_id', 'investor_type', 'ticket_min', 'ticket_max', 'currency', 'genres', 'platforms', 'stages', 'bio', 'visibility', 'verification_status'];
    protected function casts(): array { return ['genres' => 'array', 'platforms' => 'array', 'stages' => 'array']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}

