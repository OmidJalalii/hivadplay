<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MarketSeason extends Model {
 protected $table='market_seasons';protected $guarded=['id'];
 public function projects(){return $this->hasMany(GameProject::class,'season_id');}
 protected function casts():array{return ['opens_at'=>'datetime','closes_at'=>'datetime','published'=>'boolean'];}
}
