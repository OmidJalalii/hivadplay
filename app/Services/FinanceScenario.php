<?php
namespace App\Services;

/**
 * Illustrative allocation only; never creates a payable, changes a wallet,
 * reserves money or establishes legal ownership. All amounts are integer TOMAN.
 */
class FinanceScenario {
 public static function calculate(int $result,array $stakes,int $reserveBps,int $hivadBps):array{
  if($reserveBps<0||$reserveBps>10000||$hivadBps<0||$hivadBps>10000)throw new \InvalidArgumentException('Invalid rates');
  $stakes=array_filter($stakes,fn($n)=>is_int($n)&&$n>0);ksort($stakes);
  $profit=max(0,$result);$reserve=self::bps($profit,$reserveBps);$after=$profit-$reserve;$hivad=self::bps($after,$hivadBps);$pool=$after-$hivad;
  $total=array_sum($stakes);$shares=[];$remainders=[];
  if($total>0){
   // Decompose before multiplication, avoiding PHP float rounding and overflow.
   foreach($stakes as $id=>$stake){
    [$share,$rem]=self::mulDiv($pool,$stake,$total);$shares[$id]=$share;$remainders[$id]=$rem;
   }
   $left=$pool-array_sum($shares);
   $ids=array_keys($shares);usort($ids,fn($a,$b)=>($remainders[$b]<=>$remainders[$a])?:($a<=>$b));
   foreach(array_slice($ids,0,$left) as $id)$shares[$id]++;
  }
  return ['operating_result'=>$result,'positive_result'=>$profit,'reserve_bps'=>$reserveBps,'hivad_bps'=>$hivadBps,'reserve'=>$reserve,'hivad'=>$hivad,'member_pool'=>$pool,'allocated'=>array_sum($shares),'unallocated'=>$pool-array_sum($shares),'allocations'=>$shares,'illustrative_only'=>true];
 }
 private static function bps(int $n,int $bps):int{return intdiv($n,10000)*$bps+intdiv(($n%10000)*$bps,10000);}
 // Exact floor(a*b/d) and remainder, with b<=d. Binary doubling via modular arithmetic.
 private static function mulDiv(int $a,int $b,int $d):array{
  if($d<=0||$b<0||$b>$d||$a<0)throw new \InvalidArgumentException('Invalid amounts');
  $q=0;$r=0;$partQ=intdiv($a,$d);$partR=$a%$d;
  while($b>0){
   if($b&1){$q+=$partQ;if($r>=$d-$partR){$q++;$r-=$d-$partR;}else{$r+=$partR;}}
   $b=intdiv($b,2);if(!$b)break;
   $partQ*=2;if($partR>=$d-$partR){$partQ++;$partR-=$d-$partR;}else{$partR*=2;}
  }
  return [$q,$r];
 }
}
