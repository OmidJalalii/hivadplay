<?php
namespace App\Services;

use Random\Randomizer;

final class AcademyDraw
{
    public const SIZE = 8;

    // Each default topic gets one place. Custom questions also enter the draw.
    // Exhaust fresh questions before reusing any from the preceding attempt.
    public static function make(array $pool, array $previous = []): array
    {
        $rng = new Randomizer();
        $last = array_flip(array_column($previous, 'id'));
        $groups = [[], []];
        foreach ($rng->shuffleArray($pool) as $row) {
            $topic = explode('-', $row['code'] ?? '')[0];
            if (preg_match('/^q([1-8])$/D', $topic, $match)) {
                $topic = ['access','risk','council','scope','rights','progress','wallet','report'][$match[1]-1];
            }
            $groups[(int)isset($last[$row['id']])][$topic][] = $row;
        }
        $picked = [];
        foreach ($groups as $group) {
            while ($group) {
                foreach ($rng->shuffleArray(array_keys($group)) as $topic) {
                    $row = array_pop($group[$topic]);
                    if (!$group[$topic]) unset($group[$topic]);
                    $keys = $rng->shuffleArray(array_keys($row['options']));
                    $picked[] = [
                        'id' => $row['id'], 'prompt' => $row['prompt'],
                        'options' => array_map(fn($i) => $row['options'][$i], $keys),
                        'correct_index' => array_search($row['correct_index'], $keys, true),
                    ];
                    if (count($picked) === self::SIZE) break 3;
                }
            }
        }
        return $rng->shuffleArray($picked);
    }
}
