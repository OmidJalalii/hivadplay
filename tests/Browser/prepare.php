<?php
// Only used by the dedicated disposable browser database in GitHub Actions.
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$db=config('database.connections.mysql');
if(getenv('CI')!=='true'||!app()->environment('testing')||!config('hivad.demo_mode')||config('database.default')!=='mysql'||$db['database']!=='hivadplay_v2_browser_test'||$db['host']!=='127.0.0.1'||!empty($db['url'])||!empty($db['unix_socket']))throw new RuntimeException('Browser fixture requires the isolated CI database.');
use App\Models\{User,GameProject,ProjectStage};
use App\Services\{StageService,CouncilService};
use Illuminate\Support\Str;
$p=GameProject::where('code','demo-stage-lab')->firstOrFail();
$s=ProjectStage::where('game_project_id',$p->id)->orderBy('position')->firstOrFail();
$a=User::where('mobile','09120000001')->firstOrFail();
$service=app(StageService::class);
$service->open($a,$s->id);
foreach(range(21,27) as $n){
 $u=User::where('mobile','091200000'.$n)->firstOrFail();
 $service->join($u,$s->id,0,(string)Str::uuid());
}
// Simulate the end of admission only in this disposable fixture; no change
// to application clock or actual customer databases.
$s->refresh()->update(['gate_close_at'=>now()->subSecond()]);
$service->close($a,$s->id);
app(CouncilService::class)->start($a,$s->id);
echo "Browser fixture ready: active council, seven members and one observer.\n";
