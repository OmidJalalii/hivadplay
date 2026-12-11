<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AuditLog extends Model {
    protected $fillable=['actor_id','subject_id','action','metadata'];
    protected function casts():array{return ['metadata'=>'array'];}
}
