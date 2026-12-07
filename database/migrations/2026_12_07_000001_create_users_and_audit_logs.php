<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void{
        Schema::create('users',function(Blueprint $t){$t->id();$t->string('name',100);$t->string('mobile',11)->unique();$t->string('role',20)->default('member')->index();$t->unsignedTinyInteger('membership_level')->default(1);$t->boolean('active')->default(true)->index();$t->timestamp('last_login_at')->nullable();$t->rememberToken();$t->timestamps();});
        Schema::create('audit_logs',function(Blueprint $t){$t->id();$t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();$t->foreignId('subject_id')->nullable()->constrained('users')->nullOnDelete();$t->string('action',80)->index();$t->json('metadata')->nullable();$t->timestamps();});
    }
    public function down():void{Schema::dropIfExists('audit_logs');Schema::dropIfExists('users');}
};
