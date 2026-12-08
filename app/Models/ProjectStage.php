<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ProjectStage extends Model {
 protected $guarded=['id'];
 protected function casts():array{return ['rules'=>'array','result'=>'array','rest_until'=>'datetime','gate_open_at'=>'datetime','gate_close_at'=>'datetime','council_close_at'=>'datetime','position'=>'integer'];}
 public function project(){return $this->belongsTo(GameProject::class,'game_project_id');}
 public function options(){return $this->hasMany(StageOption::class);}
 public function memberships(){return $this->hasMany(StageMembership::class);}
}
