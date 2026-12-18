<?php

namespace Tests\Feature;

use App\Models\{GameProject, MembershipPackage, User};
use App\Services\{AcademyService, CouncilService, MarketService, StageService, TeamPilot};
use Database\Seeders\TeamPilotSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class TeamPilotTest extends TestCase
{
    use RefreshDatabase;

    public function test_five_real_seats_can_fund_enter_and_resolve_all_physics_questions(): void
    {
        config(['hivad.team_pilot'=>true,'hivad.pilot_admin'=>'09120000200',
            'hivad.pilot_members'=>'09120000201,09120000202,09120000203,09120000204,09120000205']);
        $this->seed(TeamPilotSeeder::class);
        $this->seed(TeamPilotSeeder::class);
        $this->assertDatabaseCount('users',6);
        $this->assertDatabaseCount('game_projects',1);
        $this->assertDatabaseCount('membership_orders',0);
        $this->assertDatabaseCount('academy_attempts',0);
        $this->assertDatabaseCount('wallet_entries',0);
        $p=GameProject::where('code',TeamPilot::GAME)->firstOrFail();
        $this->assertSame('ته جاده',$p->title);
        $this->assertSame(7,TeamPilot::quorum(new GameProject(['code'=>'unrelated'])));
        $admin=User::where('role','admin')->firstOrFail();
        $members=User::where('role','member')->get();
        $market=app(MarketService::class);
        $academy=app(AcademyService::class);
        $marketPackage=MembershipPackage::where('code','market')->firstOrFail();
        $this->assertFalse($academy->canSkipDemo());
        $this->assertFalse($market->canTopup());
        foreach($members as $member){
            $this->assertSame(1,$member->membership_level);
            $this->assertFalse($market->access($member));
            $academy->purchase($member,$marketPackage->id,$marketPackage->price);
            $attempt=$academy->start($member,true);
            $answers=collect($attempt->snapshot)->mapWithKeys(fn($question)=>[$question['id']=>$question['correct_index']])->all();
            $academy->submit($member,$attempt->id,$answers);
            $academy->review($admin,$attempt->id,'approve',null);
            $member->refresh();
            $this->assertTrue($market->access($member));
            $market->invest($member,$p->id,1000000,(string)Str::uuid(),$market->data($p,$member)['terms_version']);
        }
        $stages=app(StageService::class);
        $council=app(CouncilService::class);
        $this->assertTrue($stages->launchReadiness($p->fresh())['ready']);
        $stage=$stages->initialize($admin,$p->id);
        $stages->open($admin,$stage->id,true);
        $stages->closeReadyGate($admin,$stage->id);
        $council->start($admin,$stage->id);
        $questions=DB::table('stage_questions')->where('project_stage_id',$stage->id)->get();
        $this->assertCount(4,$questions);
        $this->assertDatabaseCount('council_seats',5);
        $this->travel(16)->minutes();
        foreach($questions as $question){
            $choice=$stage->options()->where('stage_question_id',$question->id)->firstOrFail()->id;
            foreach($members as $member)$council->voteQuestion($member,$stage->id,$question->id,[$choice]);
        }
        $this->travel(10)->minutes();
        $this->assertTrue($council->finalize($admin,$stage->id));
        foreach($stage->fresh()->result['questions'] as $row){
            $this->assertSame(5,$row['voters']);
            $this->assertArrayNotHasKey('fallback_reason',$row);
        }
        $this->assertSame('completed',$stage->fresh()->status);
    }
}
