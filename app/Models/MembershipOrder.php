<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MembershipOrder extends Model {
    protected $table='membership_orders';
    protected $guarded=['id'];
    protected function casts():array{return ['snapshot'=>'array','paid_at'=>'datetime'];}
}
