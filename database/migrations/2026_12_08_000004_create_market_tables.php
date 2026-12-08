<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void {
        Schema::create('market_seasons',function(Blueprint $t){
            $t->id();$t->string('code',50)->unique();$t->string('title',120);$t->text('description');
            $t->timestamp('opens_at');$t->timestamp('closes_at');$t->boolean('published')->default(false);$t->timestamps();
        });
        Schema::create('game_projects',function(Blueprint $t){
            $t->id();$t->foreignId('season_id')->constrained('market_seasons')->restrictOnDelete();
            $t->string('code',50)->unique();$t->string('title',150);$t->string('genre',80);$t->text('description');$t->text('reference_game')->nullable();
            $t->string('cover_url',500)->nullable();$t->string('video_url',500)->nullable();$t->string('art',20)->default('puzzle');
            $t->unsignedBigInteger('minimum');$t->unsignedBigInteger('capacity');$t->unsignedBigInteger('funding_floor');
            $t->unsignedTinyInteger('max_percent')->default(15);$t->unsignedSmallInteger('duration_days');$t->string('risk',20);$t->text('risk_notes');
            $t->json('roadmap');$t->timestamp('opens_at');$t->timestamp('closes_at');
            $t->boolean('published')->default(false);$t->boolean('paused')->default(false);$t->timestamps();
        });
        Schema::create('game_investments',function(Blueprint $t){
            $t->id();$t->foreignId('user_id')->constrained()->restrictOnDelete();$t->foreignId('game_project_id')->constrained()->restrictOnDelete();
            $t->string('request_key',36);$t->unsignedBigInteger('amount');$t->unsignedBigInteger('gift_used');$t->unsignedBigInteger('cash_used');
            $t->json('terms_snapshot');$t->string('status',20)->default('committed');$t->timestamps();
            $t->unique(['user_id','request_key']);$t->index(['game_project_id','status']);
        });
        Schema::table('wallet_entries',function(Blueprint $t){$t->foreignId('investment_id')->nullable()->constrained('game_investments')->restrictOnDelete();});
    }
    public function down():void {
        Schema::table('wallet_entries',fn(Blueprint $t)=>$t->dropConstrainedForeignId('investment_id'));
        Schema::dropIfExists('game_investments');Schema::dropIfExists('game_projects');Schema::dropIfExists('market_seasons');
    }
};
