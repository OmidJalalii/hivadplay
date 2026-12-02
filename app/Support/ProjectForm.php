<?php

namespace App\Support;

class ProjectForm
{
    public const STEPS = [
        1 => ['kind', 'applicant', 'display_name', 'contact_name', 'contact_email', 'contact_phone', 'team', 'legal_name', 'registration_id', 'website', 'rights'],
        2 => ['title_fa', 'title_en', 'summary', 'genre', 'platforms', 'release_status', 'audience', 'gameplay', 'differentiator'],
        3 => ['logo', 'cover', 'screenshots', 'video', 'installer', 'design', 'play_url', 'market_url', 'trailer_url', 'private_demo'],
        4 => ['amount', 'funds', 'milestones', 'traction'],
        5 => [],
    ];

    public const OPTIONS = [
        'kind' => ['idea','game'],
        'applicant' => ['person','team','company'],
        'platforms' => ['web','android','ios','pc','console','vr','exhibition'],
        'release_status' => ['concept','prototype','early_access','released'],
    ];

    public const LONG = ['team','rights','summary','gameplay','differentiator','funds','milestones','traction'];
    public const FILES = [
        'logo' => 'file|mimes:jpg,jpeg,png,webp|max:5120',
        'cover' => 'file|mimes:jpg,jpeg,png,webp|max:5120',
        'video' => 'file|mimes:mp4,webm|max:102400',
        'installer' => 'file|extensions:apk,zip,exe,msi,dmg|mimetypes:application/octet-stream,application/zip,application/x-zip-compressed,application/vnd.android.package-archive,application/x-dosexec,application/vnd.microsoft.portable-executable,application/x-msi,application/x-ole-storage,application/x-apple-diskimage|max:204800',
        'design' => 'file|mimes:pdf|max:15360',
    ];

    public static function rules(int $step, array $data, bool $complete): array
    {
        $required = $complete ? 'required' : 'nullable';
        $team = $complete && ($data['applicant'] ?? '') === 'team' ? 'required' : 'nullable';
        $company = $complete && ($data['applicant'] ?? '') === 'company' ? 'required' : 'nullable';
        $url = 'nullable|url:http,https|max:255';
        $rules = match ($step) {
            1 => [
                'kind' => "$required|in:idea,game", 'applicant' => "$required|in:person,team,company",
                'display_name' => "$required|string|max:160", 'contact_name' => "$required|string|max:120",
                'contact_email' => "$required|email|max:190", 'contact_phone' => "$required|string|max:24",
                'team' => "$team|string|max:2500", 'legal_name' => "$company|string|max:160",
                'registration_id' => "$company|string|max:60", 'website' => $url, 'rights' => "$required|string|max:1500",
            ],
            2 => [
                'title_fa' => "$required|string|max:160", 'title_en' => 'nullable|string|max:160',
                'summary' => "$required|string|max:320", 'genre' => "$required|string|max:80",
                'platforms' => "$required|array|min:1|max:7", 'platforms.*' => 'in:web,android,ios,pc,console,vr,exhibition|distinct',
                'release_status' => "$required|in:".(($data['kind'] ?? '') === 'game' ? 'prototype,early_access,released' : 'concept,prototype'),
                'audience' => "$required|string|max:255", 'gameplay' => "$required|string|max:4000",
                'differentiator' => "$required|string|max:2000",
            ],
            3 => ['play_url' => $url, 'market_url' => $url, 'trailer_url' => $url, 'private_demo' => $url],
            4 => ['amount' => "$required|integer|min:1|max:999999999999999", 'funds' => "$required|string|max:3000",
                'milestones' => "$required|string|max:3000", 'traction' => 'nullable|string|max:2000'],
            default => [],
        };
        return $rules;
    }
}
