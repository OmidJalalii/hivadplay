<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AcademyProgress extends Model {
    protected $table='academy_progress';
    protected $guarded=['id'];
    protected function casts():array{return ['completed_at'=>'datetime'];}
}
