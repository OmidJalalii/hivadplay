<?php
require __DIR__.'/../app/Services/AcademyDraw.php';
use App\Services\AcademyDraw;
function checkDraw(bool $ok):void {
    if (!$ok) throw new RuntimeException('Academy draw check failed');
}
$pool = [];
foreach (require __DIR__.'/../database/seeders/academy-bank.php' as $topic => $rows) {
    foreach ($rows as $n => $row) {
        $id = count($pool)+1;
        $code = $n ? "$topic-$n" : 'q'.(1+intdiv($id-1,5));
        $pool[$id] = ['id'=>$id,'code'=>$code,'prompt'=>array_shift($row),'options'=>$row,'correct_index'=>0];
        checkDraw(count(array_unique($row)) === 4);
    }
}
checkDraw(count(array_unique(array_column($pool,'prompt'))) === 40);
$last = $positions = $seen = [];
for ($i=0;$i<500;$i++) {
    $draw = AcademyDraw::make($pool, $last);
    $ids = array_column($draw,'id');
    checkDraw(count($draw) === 8 && count(array_unique($ids)) === 8);
    checkDraw(!array_intersect($ids,array_column($last,'id')));
    checkDraw(count(array_unique(array_map(fn($id)=>intdiv($id-1,5),$ids))) === 8);
    foreach ($draw as $question) {
        $q = $pool[$question['id']];
        checkDraw($question['options'][$question['correct_index']] === $q['options'][0]);
        $positions[$question['correct_index']] = true;
        $seen[$q['id']] = true;
    }
    $last = $draw;
}
checkDraw(count($positions) === 4 && count($seen) === 40);
foreach ([3,4,7,8,9,13,16] as $size) {
    $subset = array_slice($pool,0,$size);
    $a = AcademyDraw::make($subset);
    $b = AcademyDraw::make($subset,$a);
    checkDraw(count($b) === min($size,8));
    checkDraw(count(array_intersect(array_column($a,'id'),array_column($b,'id'))) === max(0,2*count($b)-$size));
}
echo "PASS: 500 draws, 40 questions, all answer positions, topic balance and small pools.\n";
