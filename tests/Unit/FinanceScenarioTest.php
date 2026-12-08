<?php
namespace Tests\Unit;
use App\Services\FinanceScenario;
use PHPUnit\Framework\TestCase;
class FinanceScenarioTest extends TestCase {
 public function test_integer_allocation_conserves_every_toman():void{
  $r=FinanceScenario::calculate(1000003,[2=>2000000,1=>3000000,3=>5000000],2000,200);
  $this->assertSame($r['positive_result'],$r['reserve']+$r['hivad']+$r['allocated']+$r['unallocated']);
  $this->assertSame($r['member_pool'],array_sum($r['allocations']));
  $this->assertGreaterThan($r['allocations'][2],$r['allocations'][1]);
 }
 public function test_loss_and_no_stakes_do_not_create_a_payable():void{
  $r=FinanceScenario::calculate(-200000,[1=>100],2000,200);
  $this->assertSame(0,$r['allocated']);$this->assertSame(-200000,$r['operating_result']);
  $r=FinanceScenario::calculate(1000,[],0,0);$this->assertSame(1000,$r['unallocated']);$this->assertSame(0,$r['allocated']);
 }
 public function test_large_products_without_overflow_and_rounding_ties():void{
  $r=FinanceScenario::calculate(1000000000000,[2=>1000000000,1=>1000000000,3=>1000000000],0,0);
  $this->assertSame(1000000000000,$r['allocated']);$this->assertSame(333333333334,$r['allocations'][1]);$this->assertSame(333333333333,$r['allocations'][2]);
  $r=FinanceScenario::calculate(5,[5=>1,4=>1,3=>1],0,0);$this->assertSame([3=>2,4=>2,5=>1],$r['allocations']);
 }
}
