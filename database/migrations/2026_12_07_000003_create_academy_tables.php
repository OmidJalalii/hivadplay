<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up():void {
        Schema::create('membership_packages',function(Blueprint $t){
            $t->id();$t->string('code',40)->unique();$t->string('title',120);$t->text('description');
            $t->unsignedBigInteger('price');$t->unsignedBigInteger('gift');$t->boolean('training');$t->boolean('market');
            $t->boolean('active')->default(true);$t->boolean('featured')->default(false);$t->timestamps();
        });
        Schema::create('membership_orders',function(Blueprint $t){
            $t->id();$t->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $t->foreignId('package_id')->constrained('membership_packages')->restrictOnDelete();
            $t->string('reference',36)->unique();$t->json('snapshot');$t->string('payment_mode',20)->default('demo');$t->timestamp('paid_at');$t->timestamps();
        });
        Schema::create('academy_lessons',function(Blueprint $t){
            $t->id();$t->string('code',50)->unique();$t->string('title',150);$t->longText('body');$t->string('video_url',500)->nullable();
            $t->unsignedSmallInteger('minutes')->default(10);$t->unsignedSmallInteger('position')->default(0);$t->boolean('published')->default(false);$t->timestamps();
        });
        Schema::create('academy_progress',function(Blueprint $t){
            $t->id();$t->foreignId('user_id')->constrained()->restrictOnDelete();$t->foreignId('lesson_id')->constrained('academy_lessons')->restrictOnDelete();
            $t->timestamp('completed_at');$t->unique(['user_id','lesson_id']);$t->timestamps();
        });
        Schema::create('academy_questions',function(Blueprint $t){
            $t->id();$t->string('code',50)->unique();$t->text('prompt');$t->json('options');$t->unsignedTinyInteger('correct_index');$t->boolean('published')->default(false);$t->timestamps();
        });
        Schema::create('academy_attempts',function(Blueprint $t){
            $t->id();$t->foreignId('user_id')->constrained()->restrictOnDelete();$t->foreignId('order_id')->constrained('membership_orders')->restrictOnDelete();
            $t->string('status',20)->index();$t->json('snapshot');$t->json('answers')->nullable();$t->unsignedTinyInteger('score')->nullable();
            $t->unsignedTinyInteger('pass_mark')->default(70);$t->timestamp('expires_at');$t->timestamp('submitted_at')->nullable();$t->timestamp('reviewed_at')->nullable();
            $t->foreignId('reviewer_id')->nullable()->constrained('users')->restrictOnDelete();$t->text('review_note')->nullable();$t->timestamps();
            $t->index(['user_id','status']);
        });
        Schema::create('wallet_entries',function(Blueprint $t){
            $t->id();$t->foreignId('user_id')->constrained()->restrictOnDelete();$t->foreignId('order_id')->nullable()->constrained('membership_orders')->restrictOnDelete();
            $t->string('kind',30);$t->string('currency',8)->default('TOMAN');$t->bigInteger('amount');$t->string('reference',100)->unique();
            $t->json('metadata')->nullable();$t->timestamps();$t->index(['user_id','kind']);
        });
    }
    public function down():void {
        foreach(['wallet_entries','academy_attempts','academy_questions','academy_progress','academy_lessons','membership_orders','membership_packages'] as $name)Schema::dropIfExists($name);
    }
};
