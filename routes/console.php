<?php
use Illuminate\Support\Facades\Artisan;
Artisan::command('hivad:reset-demo',function(){
    $db=config('database.connections.mysql');
    if(!app()->environment('local')||!config('hivad.demo_mode')||config('database.default')!=='mysql'||$db['database']!=='hivadplay_v2_demo'||!in_array($db['host'],['127.0.0.1','localhost'],true)||!empty($db['url'])||!empty($db['unix_socket'])){$this->error('Reset is allowed only on local v2 demo database.');return 1;}
    if($this->ask('Type RESET to destroy demo data')!=='RESET')return 0;
    return $this->call('migrate:fresh',['--seed'=>true,'--force'=>true]);
});

Artisan::command('hivad:reset-road-workshop {--confirm-reset}',function(){
    if(!$this->option('confirm-reset')){$this->error('Pass --confirm-reset to replace all workshop data.');return 1;}
    app(\App\Services\DemoResetService::class)->resetRoadWorkshop();
    $this->info('Workshop reset. Season 1 and Teh-e Jadeh are ready.');
    return 0;
});

Artisan::command('hivad:clear-workshop-runs {--confirm-clear}',function(){
    if(!app()->environment('local')||!$this->option('confirm-clear')){
        $this->error('Use --confirm-clear on the local workshop database to delete workshop runs.');
        return 1;
    }
    $count=app(\App\Services\WorkshopRunCleanup::class)->clear();
    $this->info("Removed {$count} workshop runs. Source games are ready for a fresh test.");
    return 0;
});

Artisan::command('hivad:release-check',function(){
    $checks=app(\App\Services\ReleaseReadiness::class)->checks();
    foreach($checks as $name=>$passed)$this->line(($passed?'PASS ':'FAIL ').$name);
    $this->warn('Configuration checks only. Financial operations, legal approval, browser acceptance and hosting review remain separate release gates.');
    return in_array(false,$checks,true)?1:0;
});

// Local demo and workshop automation; easy-run starts the scheduler.
\Illuminate\Support\Facades\Schedule::call(fn()=>app(\App\Services\CouncilAutomation::class)->run())->name('hivad:council-auto')->everyTenSeconds()->withoutOverlapping();

Artisan::command('hivad:pilot-tick',function(){
    if(!app()->environment('staging')||!\App\Services\TeamPilot::enabled()){
        $this->error('This command requires the isolated team staging environment.');
        return 1;
    }
    $this->line((string)app(\App\Services\CouncilAutomation::class)->run());
    return 0;
});

Artisan::command('hivad:prepare-team-pilot',function(){
    if(!app()->environment('staging')||!\App\Services\TeamPilot::enabled()||app()->configurationIsCached()){
        $this->error('Prepare an uncached, separate staging installation first.');
        return 1;
    }
    $hasPilot=\Illuminate\Support\Facades\Schema::hasTable('game_projects')
        && \App\Models\GameProject::where('code',\App\Services\TeamPilot::GAME)->exists();
    if(!$hasPilot&&((\Illuminate\Support\Facades\Schema::hasTable('users')&&\App\Models\User::exists())
        ||(\Illuminate\Support\Facades\Schema::hasTable('game_projects')&&\App\Models\GameProject::exists()))){
        $this->error('Use a new database for the first team pilot installation.');
        return 1;
    }
    if(!config('app.key')&&$this->call('key:generate',['--force'=>true])!==0)return 1;
    if($this->call('migrate',['--force'=>true])!==0)return 1;
    return $this->call('db:seed',['--class'=>\Database\Seeders\TeamPilotSeeder::class,'--force'=>true]);
});
