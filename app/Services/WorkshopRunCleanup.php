<?php

namespace App\Services;

use App\Models\GameProject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class WorkshopRunCleanup
{
    public function clear(): int
    {
        $database = app()->environment('testing') ? 'hivadplay_v2_test' : 'hivadplay_v2_workshop';
        $config = config('database.connections.mysql');
        abort_unless(BuildWorkshopService::enabled() && DB::connection()->getDriverName() === 'mysql'
            && empty($config['read']) && empty($config['write'])
            && DB::selectOne('SELECT DATABASE() AS name')->name === $database, 403);

        [$count, $files] = DB::transaction(function () {
            $runs = GameProject::where('code', 'like', BuildWorkshopService::RUN_PREFIX.'%')
                ->lockForUpdate()->get(['id', 'code'])
                ->filter(fn ($run) => preg_match('/\Aworkshop-run-[1-9]\d*-[a-z0-9]{12}\z/', $run->code))
                ->pluck('id');
            if ($runs->isEmpty()) return [0, []];

            $stages = DB::table('project_stages')->whereIn('game_project_id', $runs)->pluck('id');
            $options = DB::table('stage_options')->whereIn('project_stage_id', $stages)->pluck('id');
            $councils = DB::table('stage_councils')->whereIn('project_stage_id', $stages)->pluck('id');
            $messages = DB::table('stage_messages')->whereIn('project_stage_id', $stages)->pluck('id');
            $investments = DB::table('game_investments')->whereIn('game_project_id', $runs)->pluck('id');
            $reports = DB::table('project_weekly_reports')->whereIn('game_project_id', $runs)->pluck('id');
            $builds = DB::table('play_builds')->whereIn('project_id', $runs)->pluck('id');

            $optionMedia = DB::table('stage_option_media')->whereIn('stage_option_id', $options);
            $reportMedia = DB::table('project_report_media')->whereIn('project_weekly_report_id', $reports);
            $feedback = DB::table('play_feedback')->whereIn('build_id', $builds);
            $files = $optionMedia->pluck('path')->concat($reportMedia->pluck('path'))->concat($feedback->pluck('image'))
                ->concat(DB::table('stage_messages')->whereIn('id', $messages)->pluck('image_path'))
                ->filter(fn ($path) => is_string($path) && !str_contains($path, '..')
                    && preg_match('~\A(?:workshop-media|stage-options|production-reports|playtest|stage-chat)/[a-zA-Z0-9_./-]+\z~', $path))
                ->unique()->values()->all();

            $optionMedia->delete();
            $reportMedia->delete();
            $feedback->delete();
            DB::table('play_builds')->whereIn('id', $builds)->delete();
            DB::table('project_weekly_reports')->whereIn('id', $reports)->delete();
            DB::table('release_credits')->whereIn('project_id', $runs)->delete();

            DB::table('stage_message_reports')->whereIn('stage_message_id', $messages)->delete();
            DB::table('stage_messages')->whereIn('id', $messages)->update(['reply_to_id' => null]);
            DB::table('stage_messages')->whereIn('id', $messages)->delete();
            DB::table('stage_circles')->whereIn('project_stage_id', $stages)->delete();
            DB::table('council_capital_requests')->whereIn('council_id', $councils)->delete();
            DB::table('council_ballots')->whereIn('council_id', $councils)->delete();
            DB::table('council_seats')->whereIn('council_id', $councils)->delete();
            DB::table('stage_councils')->whereIn('id', $councils)->delete();
            DB::table('stage_memberships')->whereIn('project_stage_id', $stages)->delete();
            DB::table('stage_options')->whereIn('id', $options)->delete();

            // Preserve wallet and audit history while removing its link to the deleted investment rows.
            DB::table('wallet_entries')->whereIn('investment_id', $investments)->update(['investment_id' => null]);
            DB::table('game_investments')->whereIn('id', $investments)->delete();
            DB::table('project_stages')->whereIn('id', $stages)->delete();

            $finance = DB::table('project_finance_entries')->whereIn('game_project_id', $runs);
            $finance->update(['reverses_id' => null]);
            $finance->delete();
            DB::table('project_exit_requests')->whereIn('game_project_id', $runs)->delete();
            DB::table('member_notices')->whereIn('link', $runs->map(fn ($id) => '#/stages?project='.$id))->delete();
            GameProject::whereKey($runs->all())->delete();

            return [$runs->count(), $files];
        }, 3);

        if ($files) Storage::disk('local')->delete($files);
        return $count;
    }
}
