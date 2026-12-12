<?php
namespace Tests\Unit;
use App\Services\CouncilMath;
use PHPUnit\Framework\TestCase;
class CouncilMathTest extends TestCase {
 public function test_proportional_allocation():void {$this->assertSame([1=>3,2=>2,3=>0],CouncilMath::allocate([1=>6,2=>4,3=>0],5));}
 public function test_no_capacity():void {$this->assertSame([1=>0,2=>0],CouncilMath::allocate([1=>8,2=>6],0));}
 public function test_deterministic_tie():void {$this->assertSame([1=>1,2=>0,3=>0],CouncilMath::allocate([3=>1,2=>1,1=>1],1));}
 public function test_vote_weight_and_abstention():void {$r=CouncilMath::scores([1=>200,2=>100],[1=>7],[7,8]);$this->assertEqualsWithDelta(65*2/3+15,$r[7]['score'],1e-9);$this->assertEqualsWithDelta(0.0,$r[8]['score'],1e-9);}
 public function test_equal_stake_tie_and_95_total():void {$r=CouncilMath::scores([1=>100,2=>100],[1=>7,2=>8],[7,8]);$this->assertEqualsWithDelta(47.5,$r[7]['score'],1e-9);$this->assertEqualsWithDelta(95,array_sum(array_column($r,'score')),1e-9);}

 public function test_multi_choice_does_not_multiply_member_weight():void{
  $scores=\App\Services\CouncilMath::multiScores([1=>100,2=>100],[1=>[10,11],2=>[12]],[10,11,12]);
  $this->assertEqualsWithDelta(95,array_sum(array_column($scores,'score')),0.000001);
  $this->assertEqualsWithDelta(23.75,$scores[10]['score'],0.000001);
  $this->assertEqualsWithDelta(47.5,$scores[12]['score'],0.000001);
 }
}
