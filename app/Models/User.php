<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
class User extends Authenticatable {
    public const ROLES=['admin','production','finance','member'];
    protected $fillable=['name','mobile','role','membership_level','active','last_login_at'];
    protected $hidden=['remember_token','avatar_path'];
    protected function casts():array {return ['active'=>'boolean','membership_level'=>'integer','last_login_at'=>'datetime'];}
    public function isAdmin():bool{return $this->role==='admin';}
    public function publicData():array{return ['id'=>$this->id,'name'=>$this->name,'avatar_url'=>$this->avatar_path?'/api/v1/users/'.$this->id.'/avatar?v='.basename($this->avatar_path):null,'mobile'=>$this->mobile,'role'=>$this->role,'membership_level'=>$this->membership_level,'active'=>$this->active,'last_login_at'=>$this->last_login_at?->toIso8601String(),'created_at'=>$this->created_at?->toIso8601String()];}
}
