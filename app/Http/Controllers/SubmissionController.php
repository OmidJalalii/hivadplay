<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\ProjectSubmission;
use App\Models\Studio;
use App\Support\ProjectForm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class SubmissionController extends Controller
{
    public function create(Request $request)
    {
        abort_unless($request->user()->is_active, 403);
        $projects = ProjectSubmission::where('user_id', $request->user()->id)->latest()->paginate(15);
        return view('submissions.index', ['projects' => $projects, 'staff' => false]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user->is_active, 403);
        $project = ProjectSubmission::create([
            'user_id' => $user->id, 'status' => 'draft', 'files' => [],
            'data' => ['contact_name' => $user->name, 'contact_email' => $user->email, 'contact_phone' => $user->phone],
        ]);
        return redirect()->route('submissions.step', ['locale' => app()->getLocale(), 'project' => $project, 'step' => 1]);
    }

    public function step(Request $request, string $locale, ProjectSubmission $project, string $step)
    {
        $this->owner($request, $project);
        $step = (int) $step;
        $locked = ! in_array($project->status, ['draft', 'changes_requested'], true);
        return view('submissions.step', compact('project', 'step', 'locked'));
    }

    public function save(Request $request, string $locale, ProjectSubmission $project, string $step)
    {
        $this->owner($request, $project);
        $step = (int) $step;
        $next = DB::transaction(function () use ($request, $project, $step) {
            $project = ProjectSubmission::lockForUpdate()->findOrFail($project->id);
            abort_unless(in_array($project->status, ['draft','changes_requested'], true), 403);
            $data = $project->data;
            $files = $project->files;
            if ($step === 5) {
                $errors = [];
                foreach (range(1, 4) as $number) {
                    $validator = Validator::make($data, ProjectForm::rules($number, $data, true), [], __('submission.fields'));
                    if ($validator->fails()) $errors += $validator->errors()->messages();
                }
                if (($data['kind'] ?? null) === 'game') {
                    foreach (['logo', 'cover', 'screenshots'] as $key) {
                        if (empty($files[$key])) $errors[$key] = [__('submission.media_required', ['field' => __('submission.fields.'.$key)])];
                    }
                    if (empty($files['installer']) && empty($files['video']) && ! array_filter(array_intersect_key($data, array_flip(['play_url','market_url','trailer_url','private_demo'])))) {
                        $errors['demo'] = [__('submission.demo_required')];
                    }
                }
                if ($errors) return back()->withErrors($errors);
                $project->update(['status' => 'submitted', 'review_note' => null]);
                return 5;
            }
            $context = $step === 1 ? ['applicant' => $request->input('applicant')] : $data;
            $rules = ProjectForm::rules($step, $context, $request->input('action') === 'next');
            if ($step === 3) $rules += ProjectForm::FILES + ['screenshots' => 'nullable|array|max:8', 'screenshots.*' => ProjectForm::FILES['cover']];
            $validated = Validator::make($request->all(), $rules, [], __('submission.fields'))->validate();
            if ($step === 2 && ! $request->has('platforms')) $validated['platforms'] = [];
            if ($step === 3) $files = $this->saveFiles($request, $project, $files);
            $project->update(['data' => array_replace($data, array_diff_key($validated, ProjectForm::FILES + ['screenshots' => true])), 'files' => $files]);
            return $request->input('action') === 'stay' ? $step : $step + 1;
        });
        if (! is_int($next)) return $next;
        return redirect()->route('submissions.step', compact('locale','project') + ['step' => $next])
            ->with('success', __('submission.'.($step === 5 ? 'submitted' : 'saved')));
    }

    public function queue(Request $request)
    {
        $this->staff($request);
        $projects = ProjectSubmission::where('status', '!=', 'draft')->latest('updated_at')->paginate(20);
        return view('submissions.index', ['projects' => $projects, 'staff' => true]);
    }

    public function review(Request $request, string $locale, ProjectSubmission $project)
    {
        $this->staff($request);
        abort_if($project->status === 'draft', 404);
        return view('submissions.review', compact('project'));
    }

    public function decide(Request $request, string $locale, ProjectSubmission $project)
    {
        $this->staff($request);
        $decision = $request->validate(['decision' => 'required|in:changes_requested,published', 'note' => 'nullable|required_if:decision,changes_requested|string|max:2000']);
        DB::transaction(function () use ($project, $decision) {
            $project = ProjectSubmission::lockForUpdate()->findOrFail($project->id);
            abort_unless($project->status === 'submitted', 403);
            if ($decision['decision'] === 'published') {
                $data = $project->data;
                $studio = Studio::firstOrCreate(['user_id' => $project->user_id], ['name' => $data['display_name']]);
                $game = Game::create([
                    'studio_id' => $studio->id, 'slug' => (Str::slug($data['title_en'] ?? $data['title_fa']) ?: 'project').'-'.Str::lower(Str::random(10)),
                    'title_fa' => $data['title_fa'], 'title_en' => $data['title_en'] ?? null,
                    'short_description_fa' => $data['summary'], 'description_fa' => $data['gameplay']."\n\n".$data['differentiator'],
                    'genre' => $data['genre'], 'platforms' => $data['platforms'], 'release_status' => $data['release_status'],
                    'audience' => $data['audience'], 'cover_path' => isset($project->files['cover']) ? 'project-media/'.$project->id.'/cover' : null,
                    'play_url' => $data['play_url'] ?? $data['market_url'] ?? null, 'trailer_url' => $data['trailer_url'] ?? null,
                    'allows_investment' => true, 'status' => 'published', 'published_at' => now(),
                ]);
                $game->investmentOpportunity()->create([
                    'stage' => match ($data['release_status']) { 'released' => 'published_growth', 'early_access' => 'production', default => 'prototype' },
                    'amount_min' => $data['amount'], 'amount_max' => $data['amount'], 'currency' => 'IRR',
                    'use_of_funds_fa' => $data['funds'], 'collaboration_types' => [], 'status' => 'open',
                ]);
                $project->game()->associate($game);
            }
            $project->fill(['status' => $decision['decision'], 'review_note' => $decision['note'] ?? null])->save();
        });
        return back()->with('success', __('submission.saved'));
    }

    public function download(Request $request, string $locale, ProjectSubmission $project, string $key)
    {
        $user = $request->user();
        abort_unless($user->is_active && ($project->user_id === $user->id || ($user->hasRole('admin','expert') && $project->status !== 'draft')), 403);
        $file = $this->file($project, $key);
        return Storage::disk('local')->download($file['path'], $file['name'], ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function media(ProjectSubmission $project, string $key)
    {
        abort_unless(preg_match('/^(cover|logo|video|screenshots-[0-7])$/D', $key)
            && $project->status === 'published' && $project->game?->status === 'published', 404);
        $file = $this->file($project, $key);
        return response()->file(Storage::disk('local')->path($file['path']), [
            'Content-Type' => $file['mime'], 'Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function file(ProjectSubmission $project, string $key): array
    {
        abort_unless(preg_match('/^(logo|cover|video|installer|design|screenshots-[0-7])$/D', $key), 404);
        $file = data_get($project->files, str_replace('-', '.', $key));
        abort_unless(is_array($file) && Storage::disk('local')->exists($file['path']), 404);
        return $file;
    }

    private function saveFiles(Request $request, ProjectSubmission $project, array $files): array
    {
        $disk = Storage::disk('local');
        $newPaths = [];
        $oldPaths = [];
        $store = function ($upload) use ($project, &$newPaths) {
            $path = $upload->store('project-submissions/'.$project->id, 'local');
            if (! $path) throw new \RuntimeException('Project upload failed');
            $newPaths[] = $path;
            return ['path' => $path, 'name' => basename(str_replace('\\', '/', $upload->getClientOriginalName())), 'mime' => $upload->getMimeType()];
        };
        try {
            foreach (array_keys(ProjectForm::FILES) as $key) {
                if (! $request->hasFile($key) && ! $request->boolean('remove_'.$key)) continue;
                if (isset($files[$key])) $oldPaths[] = $files[$key]['path'];
                unset($files[$key]);
                if ($request->hasFile($key)) $files[$key] = $store($request->file($key));
            }
            if ($request->hasFile('screenshots') || $request->boolean('remove_screenshots')) {
                foreach ($files['screenshots'] ?? [] as $file) $oldPaths[] = $file['path'];
                $files['screenshots'] = array_map($store, array_values($request->file('screenshots', [])));
            }
        } catch (\Throwable $exception) {
            $disk->delete($newPaths);
            throw $exception;
        }
        if ($oldPaths) DB::afterCommit(fn () => $disk->delete($oldPaths));
        return $files;
    }

    private function owner(Request $request, ProjectSubmission $project): void
    {
        abort_unless($request->user()->is_active && $project->user_id === $request->user()->id, 403);
    }

    private function staff(Request $request): void
    {
        abort_unless($request->user()->is_active && $request->user()->hasRole('admin','expert'), 403);
    }
}
