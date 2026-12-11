<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MembershipPackage extends Model {
    protected $table='membership_packages';
    protected $guarded=['id'];
    protected function casts():array{return ['price'=>'integer','gift'=>'integer','training'=>'boolean','market'=>'boolean','active'=>'boolean','featured'=>'boolean'];}
}
