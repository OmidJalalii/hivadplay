<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationAndRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_localized_login(): void
    {
        $this->get('/fa/dashboard')->assertRedirect('/fa/login');
    }

    public function test_owner_can_open_ad_placement_manager(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@test.dev', 'phone' => '09000000001', 'password' => 'password', 'role' => 'owner']);
        Studio::create(['user_id' => $owner->id, 'name' => 'Studio']);

        $this->actingAs($owner)->get('/fa/dashboard/ad-slots')->assertOk();
    }

    public function test_brand_cannot_open_ad_placement_manager(): void
    {
        $brand = User::create(['name' => 'Brand', 'email' => 'brand@test.dev', 'phone' => '09000000002', 'password' => 'password', 'role' => 'brand']);

        $this->actingAs($brand)->get('/fa/dashboard/ad-slots')->assertForbidden();
    }

    public function test_owner_cannot_edit_another_studios_placement(): void
    {
        $ownerA = User::create(['name' => 'A', 'email' => 'a@test.dev', 'phone' => '09000000003', 'password' => 'password', 'role' => 'owner']);
        $ownerB = User::create(['name' => 'B', 'email' => 'b@test.dev', 'phone' => '09000000004', 'password' => 'password', 'role' => 'owner']);
        Studio::create(['user_id' => $ownerA->id, 'name' => 'A']);
        $studioB = Studio::create(['user_id' => $ownerB->id, 'name' => 'B']);
        $game = Game::create(['studio_id' => $studioB->id, 'slug' => 'private-game', 'title_fa' => 'بازی', 'short_description_fa' => 'توضیح', 'genre' => 'Casual', 'platforms' => ['web']]);

        $this->actingAs($ownerA)->get("/fa/dashboard/games/{$game->id}/ad-slots/create")->assertForbidden();
    }

    public function test_admin_can_open_every_commercial_order_flow(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner2@test.dev', 'phone' => '09000000005', 'password' => 'password', 'role' => 'owner']);
        $studio = Studio::create(['user_id' => $owner->id, 'name' => 'Studio']);
        $game = Game::create(['studio_id' => $studio->id, 'slug' => 'published-game', 'title_fa' => 'بازی منتشرشده', 'short_description_fa' => 'توضیح', 'genre' => 'Casual', 'platforms' => ['web'], 'status' => 'published']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.dev', 'phone' => '09000000006', 'password' => 'password', 'role' => 'admin']);

        $this->actingAs($admin)->get("/fa/games/{$game->slug}/order/ad?slot=2")->assertOk();
    }
}
