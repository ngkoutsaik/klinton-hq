<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SetLocaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_it_renders_the_page_in_the_language_from_the_url(): void
    {
        $response = $this->get('/sl');

        $response->assertOk();
        $response->assertSee('<html lang="sl">', escape: false);
    }

    public function test_it_fills_in_the_language_for_routes_generated_during_the_request(): void
    {
        $this->get('/sl');

        $this->assertSame(URL::to('/sl/download'), URL::route('resume.download'));
    }

    public function test_it_returns_404_for_an_unknown_language(): void
    {
        $this->get('/xx')->assertNotFound();
    }
}
