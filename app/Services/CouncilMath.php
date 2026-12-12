<?php
namespace App\Services;
final class CouncilMath {
 // Each request is first bounded by its conservative individual limit. Largest remainder
 // allocation is deterministic and never exceeds either individual requests or project capacity.
 public static function allocate(array $limits,int $capacity):array {
  ksort($limits,SORT_NUMERIC);$sum=array_sum($limits);$capacity=max(0,min($capacity,$sum));
  if(!$sum||!$capacity)return array_fill_keys(array_keys($limits),0);
  if($capacity===$sum)return $limits;
  $out=[];$remainders=[];
  foreach($limits as $id=>$n){$raw=$n*($capacity/$sum);$out[$id]=min($n,(int)floor($raw));$remainders[$id]=$raw-$out[$id];}
  arsort($remainders,SORT_NUMERIC);$remaining=$capacity-array_sum($out);
  foreach($remainders as $id=>$r){if($remaining<=0)break;if($out[$id]<$limits[$id]){$out[$id]++;$remaining--;}}
  return $out;
 }
 // Use all frozen eligible seats as denominator (abstention has no allocated votes).
 public static function scores(array $stakes,array $ballots,array $options):array {
  $total=array_sum($stakes);$count=count($stakes);$out=[];
  foreach($options as $id)$out[$id]=['weighted'=>0,'equal'=>0,'score'=>0.0];
  if(!$total||!$count)return $out;
  foreach($ballots as $uid=>$oid)if(isset($stakes[$uid],$out[$oid])){$out[$oid]['weighted']+=$stakes[$uid];$out[$oid]['equal']++;}
  foreach($out as &$r)$r['score']=65*$r['weighted']/$total+30*$r['equal']/$count;
  unset($r);uasort($out,fn($a,$b)=>$b['score']<=>$a['score']);return $out;
 }
 public static function multiScores(array $stakes,array $ballots,array $options):array {
  $total=array_sum($stakes);$count=count($stakes);$out=[];
  foreach($options as $id)$out[$id]=['weighted'=>0.0,'equal'=>0,'score'=>0.0];
  if(!$total||!$count)return $out;
  foreach($ballots as $uid=>$ids){if(!isset($stakes[$uid]))continue;$valid=array_values(array_intersect(array_unique($ids),$options));if(!$valid)continue;$n=count($valid);foreach($valid as $id){$out[$id]['weighted']+=$stakes[$uid]/$n;$out[$id]['equal']++;$out[$id]['score']+=(65*$stakes[$uid]/$total+30/$count)/$n;}}
  uksort($out,fn($a,$b)=>($out[$b]['score']<=>$out[$a]['score'])?:($a<=>$b));return $out;
 }
}
