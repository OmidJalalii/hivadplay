<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class GameInvestment extends Model {
 protected $table='game_investments';protected $guarded=['id'];
 protected function casts():array{return ['amount'=>'integer','gift_used'=>'integer','cash_used'=>'integer','terms_snapshot'=>'array'];}
 public function project(){return $this->belongsTo(GameProject::class,'game_project_id');}
}
