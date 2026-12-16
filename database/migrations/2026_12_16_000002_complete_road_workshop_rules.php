<?php

use App\Services\CouncilService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $source = DB::table('game_projects')->where('code', 'teh-jadeh')->value('id');
        if (!$source) {
            return;
        }

        DB::table('game_projects')
            ->where(fn ($query) => $query->where('id', $source)->orWhere('code', 'like', 'workshop-run-'.$source.'-%'))
            ->select(['id','roadmap','duration_days'])
            ->eachById(function ($game) {
                $roadmap = json_decode($game->roadmap, true, 512, JSON_THROW_ON_ERROR);
                foreach ($roadmap as &$level) {
                    if (empty($level['rules'])) {
                        continue;
                    }
                    $steps = $level['rules']['decision_steps'] ?? [];
                    $level['rules'] += [
                        'council_hours'=>$steps ? max(1, (int) ceil(CouncilService::decisionMinutes($steps)/60)) : 1,
                        'credit_previous'=>true,'late_return'=>false,'late_fee_per_stage'=>0,'option_budget'=>0,
                    ];
                }
                unset($level);
                $days = array_sum(array_map(fn ($level) => (int)($level['days'] ?? 0), $roadmap));
                DB::table('game_projects')->where('id', $game->id)->update([
                    'roadmap'=>json_encode($roadmap, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'duration_days'=>(int)$game->duration_days ?: max(1, $days),
                ]);
            });
    }

    public function down(): void
    {
        // Keep valid settings because they may have been edited after the backfill.
    }
};
