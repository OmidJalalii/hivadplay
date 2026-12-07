<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AcademyLesson extends Model {
    protected $table='academy_lessons';
    protected $guarded=['id'];
    protected function casts():array{return ['minutes'=>'integer','position'=>'integer','published'=>'boolean'];}
}
