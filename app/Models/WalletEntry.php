<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class WalletEntry extends Model {
    protected $table='wallet_entries';
    protected $guarded=['id'];
    protected function casts():array{return ['amount'=>'integer','metadata'=>'array'];}
}
