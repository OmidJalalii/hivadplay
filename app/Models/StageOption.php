<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class StageOption extends Model {protected $guarded=['id'];protected function casts():array{return ['approved'=>'boolean','cost'=>'integer','estimate_days'=>'integer','estimate_minutes'=>'integer'];}}
