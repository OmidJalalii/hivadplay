<?php
namespace Tests\Feature;
use App\Models\{User,MembershipPackage,MembershipOrder,AcademyAttempt,WalletEntry,MarketSeason,GameProject,GameInvestment};
use App\Services\MarketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
class PhaseThreeTest extends TestCase {
    use RefreshDatabase;
    private function account(string $mobile='09120000201',bool $approved=true,string $role='member',int $gift=5000000):User{
        $u=User::create(['name'=>'کاربر تست','mobile'=>$mobile,'role'=>$role,'active'=>true,'membership_level'=>$approved&&$role==='member'?2:1]);
        if(!$approved||$role!=='member')return $u;
        $p=MembershipPackage::firstOrCreate(['code'=>'test-market'],['title'=>'بازار','description'=>'تست','price'=>5000000,'gift'=>5000000,'training'=>false,'market'=>true,'active'=>true,'featured'=>false]);
        $o=MembershipOrder::create(['user_id'=>$u->id,'package_id'=>$p->id,'reference'=>(string)Str::uuid(),'snapshot'=>$p->only(['code','title','price','gift','training','market']),'payment_mode'=>'demo','paid_at'=>now()]);
        AcademyAttempt::create(['user_id'=>$u->id,'order_id'=>$o->id,'status'=>'approved','snapshot'=>[],'score'=>100,'pass_mark'=>70,'expires_at'=>now(),'reviewed_at'=>now()]);
        if($gift)WalletEntry::create(['user_id'=>$u->id,'order_id'=>$o->id,'kind'=>'gift','amount'=>$gift,'reference'=>'membership-gift:'.$o->id,'metadata'=>['demo'=>true]]);
        return $u;
    }
    private function project(array $overrides=[]):GameProject{
        $s=MarketSeason::create(['code'=>(string)Str::uuid(),'title'=>'فصل تست','description'=>'نمونه','opens_at'=>now()->subDays(5),'closes_at'=>now()->addDays(10),'published'=>true]);
        return GameProject::create(array_merge(['season_id'=>$s->id,'code'=>(string)Str::uuid(),'title'=>'بازی تست','genre'=>'پازل','description'=>'پروژه نمونه','art'=>'puzzle','minimum'=>1000000,'capacity'=>40000000,'funding_floor'=>10000000,'max_percent'=>15,'duration_days'=>45,'risk'=>'medium','risk_notes'=>'ریسک تست','roadmap'=>[['title'=>'ایده','days'=>4,'description'=>'انتخاب ایده']],'opens_at'=>now()->subDay(),'closes_at'=>now()->addDays(5),'published'=>true,'paused'=>false],$overrides));
    }
    private function payload(GameProject $p,int $amount=2000000,?string $key=null):array{
        return ['amount'=>$amount,'request_key'=>$key??(string)Str::uuid(),'terms_version'=>app(MarketService::class)->data($p->fresh())['terms_version'],'confirm'=>true];
    }
    private function invest(GameProject $p,array $d){return $this->postJson('/api/v1/market/projects/'.$p->id.'/invest',$d);}
    public function test_qualified_member_can_invest_and_wallet_is_debited_once():void{
        $u=$this->account();$p=$this->project();$this->actingAs($u);
        $d=$this->payload($p);$id=$this->invest($p,$d)->assertOk()->assertJsonPath('balances.gift_balance',3000000)->json('investment.id');
        $this->invest($p,$d)->assertOk()->assertJsonPath('investment.id',$id);
        $this->assertDatabaseCount('game_investments',1);
        $this->assertDatabaseHas('wallet_entries',['investment_id'=>$id,'kind'=>'investment_gift','amount'=>-2000000]);
        $this->getJson('/api/v1/market')->assertJsonPath('projects.data.0.funded',2000000)->assertJsonPath('projects.data.0.remaining',38000000);
        $this->getJson('/api/v1/wallet')->assertJsonPath('available_balance',3000000);
        $this->getJson('/api/v1/academy')->assertJsonPath('gift_balance',3000000);
        $this->getJson('/api/v1/portfolio')->assertJsonPath('total',2000000)->assertJsonPath('projects.0.project.personal_percent_of_capacity',5);
    }
    public function test_topup_and_split_debit_with_idempotency():void{
        $u=$this->account(gift:1000000);$p=$this->project();$this->actingAs($u);
        $d=['amount'=>3000000,'request_key'=>(string)Str::uuid(),'confirm'=>true];
        $this->postJson('/api/v1/wallet/topup',$d)->assertOk()->assertJsonPath('balances.cash_balance',3000000);
        $this->postJson('/api/v1/wallet/topup',$d)->assertOk()->assertJsonPath('balances.cash_balance',3000000);
        $this->invest($p,$this->payload($p,2000000))->assertOk()->assertJsonPath('balances.gift_balance',0)->assertJsonPath('balances.cash_balance',2000000)->assertJsonPath('investment.gift_used',1000000)->assertJsonPath('investment.cash_used',1000000);
    }
    public function test_unqualified_member_cannot_read_opportunities_or_mutate_wallet():void{
        $u=$this->account(approved:false);$p=$this->project();$this->actingAs($u);
        $this->getJson('/api/v1/market')->assertJsonPath('market_access',false)->assertJsonCount(0,'projects');
        $this->invest($p,$this->payload($p))->assertForbidden();
        $this->postJson('/api/v1/wallet/topup',['amount'=>1000000,'request_key'=>(string)Str::uuid(),'confirm'=>true])->assertForbidden();
    }
    public function test_rejects_under_minimum_above_cap_and_insufficient_balance():void{
        $u=$this->account(gift:2000000);$p=$this->project();$this->actingAs($u);
        foreach([999999,6000001,3000000]as $n)$this->invest($p,$this->payload($p,$n))->assertUnprocessable();
        $this->assertDatabaseCount('game_investments',0);$this->getJson('/api/v1/wallet')->assertJsonPath('available_balance',2000000);
    }
    public function test_rejects_closed_upcoming_paused_and_unpublished_projects():void{
        $this->actingAs($this->account());
        foreach([['closes_at'=>now()->subHour()],['opens_at'=>now()->addHour()],['paused'=>true],['published'=>false]]as $changes){
            $p=$this->project($changes);$this->invest($p,$this->payload($p))->assertUnprocessable();
        }
        $this->assertDatabaseCount('game_investments',0);
    }
    public function test_capacity_and_single_initial_participation():void{
        $p=$this->project(['capacity'=>3000000,'funding_floor'=>1000000,'minimum'=>1000000,'max_percent'=>100]);
        $a=$this->account();$b=$this->account('09120000202');$this->actingAs($a);
        $this->invest($p,$this->payload($p,2000000))->assertOk();
        $this->invest($p,$this->payload($p,1000000))->assertUnprocessable();
        $this->actingAs($b);$this->invest($p,$this->payload($p,2000000))->assertUnprocessable();
        $this->invest($p,$this->payload($p,1000000))->assertOk();
        $this->getJson('/api/v1/market')->assertJsonPath('projects.data.0.status','full');
    }
    public function test_changed_terms_and_live_environment_rejected():void{
        $p=$this->project();$this->actingAs($this->account());$old=$this->payload($p);
        $p->update(['risk_notes'=>'تغییر ریسک']);$this->invest($p,$old)->assertUnprocessable();
        config(['hivad.demo_mode'=>false]);$this->invest($p,$this->payload($p))->assertForbidden();
        $this->postJson('/api/v1/wallet/topup',['amount'=>1000000,'request_key'=>(string)Str::uuid(),'confirm'=>true])->assertForbidden();
    }
    public function test_admin_can_create_season_and_project_and_member_cannot():void{
        $a=$this->account('09120000209',false,'admin');$u=$this->account();
        $d=['title'=>'فصل جدید','description'=>'نمونه','opens_at'=>now()->subDay()->toIso8601String(),'closes_at'=>now()->addDays(20)->toIso8601String(),'published'=>true];
        $this->actingAs($u)->postJson('/api/v1/admin/market/seasons',$d)->assertForbidden();
        $id=$this->actingAs($a)->postJson('/api/v1/admin/market/seasons',$d)->assertCreated()->json('season.id');
        $p=$this->project();$body=$p->only(['title','genre','description','reference_game','cover_url','video_url','art','minimum','capacity','funding_floor','max_percent','duration_days','risk','risk_notes','roadmap','published','paused']);
        $body['season_id']=$id;$body['opens_at']=now()->toIso8601String();$body['closes_at']=now()->addDays(7)->toIso8601String();
        $gameId=$this->postJson('/api/v1/admin/market/projects',$body)->assertCreated()->json('project.id');
        $stageId=$this->getJson('/api/v1/admin/stages?project_id='.$gameId)
            ->assertJsonPath('projects.0.stages.0.status','draft')->json('projects.0.stages.0.id');
        $this->postJson('/api/v1/admin/stages/'.$stageId.'/options',[
            'title'=>'گزینهٔ قبل از اجرا','description'=>'پیش‌نویس','cost'=>0,'approved'=>false,
        ])->assertOk();
        $this->postJson('/api/v1/admin/stages/projects/'.$gameId.'/initialize')->assertUnprocessable();
        $this->assertDatabaseHas('project_stages',['id'=>$stageId,'status'=>'draft']);
        $this->getJson('/api/v1/admin/market')->assertJsonPath('stats.projects',2);
    }
    public function test_contract_locked_after_first_investment_but_pause_allowed():void{
        $u=$this->account();$p=$this->project();$this->actingAs($u);$this->invest($p,$this->payload($p))->assertOk();
        $a=$this->account('09120000209',false,'admin');$this->actingAs($a);
        $p=$p->fresh();$d=$p->only(['season_id','title','genre','description','reference_game','cover_url','video_url','art','minimum','capacity','funding_floor','max_percent','duration_days','risk','risk_notes','roadmap','published','paused']);
        $d['opens_at']=$p->opens_at->toIso8601String();$d['closes_at']=$p->closes_at->toIso8601String();
        $changed=$d;$changed['capacity']=50000000;$this->putJson('/api/v1/admin/market/projects/'.$p->id,$changed)->assertUnprocessable();
        $d['paused']=true;$this->putJson('/api/v1/admin/market/projects/'.$p->id,$d)->assertOk()->assertJsonPath('project.paused',true);
        $this->assertSame(40000000,$p->fresh()->capacity);
    }
    public function test_market_cover_can_be_uploaded_replaced_and_viewed_only_with_market_access():void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $game=$this->project();
        $admin=$this->account('09120000220',false,'admin');
        $member=$this->account('09120000221');
        $learner=$this->account('09120000222',false);
        $fields=$game->only(['season_id','title','genre','description','reference_game','cover_url','video_url','art','minimum','capacity','funding_floor','max_percent','duration_days','risk','risk_notes','roadmap','published','paused']);
        $fields['opens_at']=$game->opens_at->toIso8601String();
        $fields['closes_at']=$game->closes_at->toIso8601String();
        $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aZ1sAAAAASUVORK5CYII=');
        $file=\Illuminate\Http\UploadedFile::fake()->createWithContent('cover.png',$png);
        $endpoint='/api/v1/admin/market/projects/'.$game->id;
        $url=$this->actingAs($admin)->post($endpoint,[
            '_method'=>'PUT','project_data'=>json_encode($fields,JSON_THROW_ON_ERROR),'cover_file'=>$file,
        ],['Accept'=>'application/json'])->assertOk()->json('project.cover_url');
        $this->assertStringStartsWith('/api/v1/market/media/',$url);
        $this->actingAs($learner)->getJson($url)->assertForbidden();
        $this->actingAs($member)->get($url)->assertOk()->assertHeader('Content-Type','image/png');
        $this->actingAs($admin)->putJson($endpoint,array_replace($fields,['cover_url'=>$url]))->assertOk()->assertJsonPath('project.cover_url',$url);
        $this->putJson($endpoint,array_replace($fields,['cover_url'=>'https://example.com/cover.png']))->assertOk();
        $this->getJson($url)->assertNotFound();
        \Illuminate\Support\Facades\Storage::disk('local')->assertMissing('market-media/'.basename($url));
    }
    public function test_portfolio_is_private():void{
        $a=$this->account();$b=$this->account('09120000202');$p=$this->project();
        $this->actingAs($a);$this->invest($p,$this->payload($p))->assertOk();
        $this->actingAs($b)->getJson('/api/v1/portfolio')->assertJsonPath('total',0)->assertJsonCount(0,'projects');
    }

    public function test_custom_flow_is_saved_and_invalid_order_is_rejected():void{
        $p=$this->project();$a=$this->account('09120000209',false,'admin');
        $d=$p->only(['season_id','title','genre','description','reference_game','cover_url','video_url','art','minimum','capacity','funding_floor','max_percent','duration_days','risk','risk_notes','roadmap','published','paused']);
        $d['opens_at']=$p->opens_at->toIso8601String();$d['closes_at']=$p->closes_at->toIso8601String();
        $rules=['rest_hours'=>0,'gate_hours'=>12,'council_hours'=>48,'entry_min'=>0,'credit_previous'=>false,'late_return'=>false,'late_fee_per_stage'=>0,'option_budget'=>0,'decision'=>true,'flow_mode'=>'compact','decision_steps'=>[['kind'=>'discussion','hours'=>6],['kind'=>'vote','hours'=>9,'visibility'=>'public']]];
        $d['roadmap'][0]['rules']=$rules;$d['roadmap'][0]['hours']=5;unset($d['roadmap'][0]['days']);$url='/api/v1/admin/market/projects/'.$p->id;
        $this->actingAs($a)->putJson($url,$d)->assertOk()->assertJsonPath('project.roadmap.0.hours',5)->assertJsonPath('project.roadmap.0.days',1)->assertJsonPath('project.roadmap.0.rules.council_hours',15)->assertJsonPath('project.roadmap.0.rules.decision_steps.1.visibility','public');
        $d['roadmap'][0]['rules']['decision_steps']=array_reverse($rules['decision_steps']);$this->putJson($url,$d)->assertUnprocessable();
        $this->assertSame(15,$p->fresh()->roadmap[0]['rules']['council_hours']);$this->assertSame(5,$p->fresh()->roadmap[0]['hours']);
        $d['roadmap'][0]['rules']=$rules;$d['roadmap'][0]['hours']=0;$this->putJson($url,$d)->assertUnprocessable();
        $d['roadmap'][0]['hours']=36;$this->putJson($url,$d)->assertOk()->assertJsonPath('project.roadmap.0.hours',36)->assertJsonPath('project.roadmap.0.days',2);
        $d['roadmap'][0]['rules']['decision_steps'][0]=['kind'=>'discussion','minutes'=>25];
        $this->putJson($url,$d)->assertOk()
            ->assertJsonPath('project.roadmap.0.rules.decision_steps.0.minutes',25)
            ->assertJsonPath('project.roadmap.0.rules.council_hours',10);
        $d['roadmap'][0]['rules']['decision_steps'][0]['minutes']=0;
        $this->putJson($url,$d)->assertUnprocessable();
        $this->assertDatabaseHas('audit_logs',['actor_id'=>$a->id,'action'=>'market.admin_project']);
    }
}
