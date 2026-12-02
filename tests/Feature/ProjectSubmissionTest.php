<?php

namespace Tests\Feature;

use App\Models\ProjectSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_idea_can_be_saved_in_steps_returned_and_published_without_files(): void
    {
        $owner = $this->user('owner', 1);
        $expert = $this->user('expert', 2);
        $base = '/fa/submit-game';
        $this->actingAs($owner)->post($base)->assertRedirect();
        $project = ProjectSubmission::sole();
        $draft = "$base/{$project->id}";
        $review = "/fa/dashboard/project-review/{$project->id}";
        $this->get("$draft/1")->assertOk();
        $this->post("$draft/5")->assertSessionHasErrors(['kind', 'title_fa', 'amount']);
        $this->post("$draft/1", ['kind' => 'idea', 'applicant' => 'person', 'display_name' => 'Example',
            'contact_name' => 'Owner', 'contact_email' => $owner->email, 'contact_phone' => $owner->phone, 'rights' => 'Creator'])->assertSessionHasNoErrors();
        $this->post("$draft/2", ['title_fa' => 'Test idea', 'genre' => 'Puzzle', 'summary' => 'Summary',
            'platforms' => ['web'], 'release_status' => 'concept', 'audience' => 'Adults', 'gameplay' => 'Solve puzzles',
            'differentiator' => 'Original puzzles'])->assertSessionHasNoErrors();
        $this->post("$draft/4", ['amount' => 500000, 'funds' => 'Development', 'milestones' => 'First prototype'])->assertSessionHasNoErrors();
        $this->actingAs($expert)->get($review)->assertNotFound();
        $this->actingAs($owner)->post("$draft/5")->assertSessionHasNoErrors();
        $this->assertSame('submitted', $project->fresh()->status);
        $this->post("$draft/2", ['summary' => 'No longer editable'])->assertForbidden();
        $this->actingAs($expert)->get($review)->assertOk();
        $this->post($review, ['decision' => 'changes_requested', 'note' => 'Explain the milestone'])->assertRedirect();
        $this->actingAs($owner)->get("$draft/5")->assertSee('Explain the milestone');
        $this->post("$draft/5")->assertSessionHasNoErrors();
        $this->actingAs($expert)->post($review, ['decision' => 'published'])->assertRedirect();
        $game = $project->fresh()->game;
        $this->assertSame('open', $game->investmentOpportunity->status);
        $investor = $this->user('investor', 3);
        $this->actingAs($investor)->get("/fa/games/{$game->slug}")->assertOk()->assertDontSee($owner->email);
        $this->get("/fa/games/{$game->slug}/order/investment_intro")->assertOk();
    }

    public function test_installers_stay_private_and_other_owners_cannot_open_drafts(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('project-submissions/test.zip', 'private');
        $owner = $this->user('owner', 4);
        $project = ProjectSubmission::create(['user_id' => $owner->id, 'status' => 'draft', 'data' => [],
            'files' => ['installer' => ['path' => 'project-submissions/test.zip', 'name' => 'test.zip', 'mime' => 'application/zip']]]);
        $id = $project->id;
        $this->get("/project-media/$id/installer")->assertNotFound();
        $this->actingAs($this->user('owner', 5))->get("/fa/submit-game/$id/1")->assertForbidden();
        $this->get("/fa/project-files/$id/installer")->assertForbidden();
        $this->actingAs($owner)->get("/fa/project-files/$id/installer")->assertDownload('test.zip');
    }

    private function user(string $role, int $suffix): User
    {
        return User::create(['name' => ucfirst($role), 'email' => "project$suffix@example.com",
            'phone' => "0900000000$suffix", 'password' => 'password', 'role' => $role, 'is_active' => true]);
    }
}
