<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AcademyAttempt extends Model {
    protected $table='academy_attempts';
    protected $guarded=['id'];
    protected function casts():array{return ['snapshot'=>'array','answers'=>'array','score'=>'integer','pass_mark'=>'integer','expires_at'=>'datetime','submitted_at'=>'datetime','reviewed_at'=>'datetime'];}
    protected $hidden=['snapshot','answers'];
}
