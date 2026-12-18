<?php

namespace App\Services;

use App\Models\GameProject;

final class TeamPilot
{
    public const GAME = 'teh-jadeh-team-pilot';
    public const MEMBERS = 5;

    public static function enabled(): bool
    {
        return app()->environment(['local', 'testing', 'staging'])
            && config('hivad.demo_mode') && config('hivad.team_pilot')
            && (!app()->environment('staging') || config('hivad.otp_driver') === 'webhook');
    }

    public static function quorum(GameProject $project): int
    {
        return self::enabled() && $project->code === self::GAME ? self::MEMBERS : 7;
    }
}
