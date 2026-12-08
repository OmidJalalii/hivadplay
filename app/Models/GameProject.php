<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class GameProject extends Model {
 protected $table='game_projects';protected $guarded=['id'];
 protected function casts():array{return ['minimum'=>'integer','capacity'=>'integer','funding_floor'=>'integer','max_percent'=>'integer','duration_days'=>'integer','roadmap'=>'array','opens_at'=>'datetime','closes_at'=>'datetime','published'=>'boolean','paused'=>'boolean'];}
 public function season(){return $this->belongsTo(MarketSeason::class,'season_id');}
 public function investments(){return $this->hasMany(GameInvestment::class);}
}
