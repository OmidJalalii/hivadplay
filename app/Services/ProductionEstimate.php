<?php

namespace App\Services;

use App\Models\GameProject;
use Illuminate\Support\Facades\DB;

final class ProductionEstimate
{
    private const MINUTES_PER_DAY = 1440;

    public function forProject(GameProject $project): array
    {
        $stages = $project->stages()->with(['options' => fn($q) => $q->where('approved', true)
            ->select('id', 'project_stage_id', 'stage_question_id', 'estimate_days')])->get()->keyBy('position');
        $questions = DB::table('stage_questions')->whereIn('project_stage_id', $stages->pluck('id'))
            ->select('id', 'project_stage_id', 'winner_count')->get()->groupBy('project_stage_id');
        $levels = [];
        $minimum = $maximum = 0;

        foreach ($project->roadmap ?? [] as $index => $plan) {
            $position = $index + 3;
            $stage = $stages->get($position);
            $planned = isset($plan['hours']) ? (int)$plan['hours'] * 60 : (int)$plan['days'] * self::MINUTES_PER_DAY;
            $decision = (bool)($stage?->rules['decision'] ?? $plan['rules']['decision'] ?? true);
            $range = null;
            if ($decision && $stage) {
                $sizes = $questions->get($stage->id, collect())->pluck('winner_count', 'id')->all() ?: [0 => 1];
                $range = self::optionRange($stage->options->toArray(), $sizes, $stage->result ?? []);
            }
            [$low, $high] = $range ?? [$planned, $planned];
            $levels[$position] = ['min_minutes' => $low, 'max_minutes' => $high, 'uses_plan' => $decision && $range === null];
            $minimum += $low;
            $maximum += $high;
        }

        if (!$levels) {
            $minimum = $maximum = $project->duration_days * self::MINUTES_PER_DAY;
        }

        return ['min_minutes' => $minimum, 'max_minutes' => $maximum, 'levels' => $levels];
    }

    public static function optionRange(array $options, array $winnerCounts, array $result): ?array
    {
        $groups = [];
        foreach ($options as $option) {
            $groups[$option['stage_question_id'] ?? 0][(int)$option['id']] = $option['estimate_days'];
        }

        $minimum = $maximum = 0;
        foreach ($winnerCounts as $questionId => $count) {
            $days = $groups[$questionId] ?? [];
            $locked = !empty($result['locked_at']);
            if ($locked) {
                $winners = $questionId
                    ? ($result['questions'][$questionId]['winner_ids'] ?? [])
                    : (isset($result['winner']) ? [$result['winner']] : []);
                $days = array_intersect_key($days, array_flip($winners));
                if (count($days) !== (int)$count) {
                    return null;
                }
            }
            if (count($days) < ($locked ? $count : max(2, $count)) || in_array(null, $days, true)) {
                return null;
            }
            sort($days, SORT_NUMERIC);
            $minimum += array_sum(array_slice($days, 0, $count));
            $maximum += array_sum(array_slice($days, -$count));
        }

        return [$minimum * self::MINUTES_PER_DAY, $maximum * self::MINUTES_PER_DAY];
    }
}
