<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicExperienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_persian_homepage_is_available(): void
    {
        $this->get('/fa')->assertOk()->assertSee('هیواد پلی');
    }

    public function test_unsupported_locale_is_not_routable(): void
    {
        $this->get('/de')->assertNotFound();
    }
}

