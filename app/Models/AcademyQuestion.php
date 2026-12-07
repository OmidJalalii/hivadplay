<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AcademyQuestion extends Model {
    protected $table='academy_questions';
    protected $guarded=['id'];
    protected function casts():array{return ['options'=>'array','correct_index'=>'integer','published'=>'boolean'];}
    protected $hidden=['correct_index'];
}
