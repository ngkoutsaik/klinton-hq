<?php

namespace Tests\Feature;

use App\Models\Resume;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class PreviewPageTest extends TestCase
{
    use RefreshDatabase;

    private const string ADMIN_EMAIL = 'test@example.com';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        Config::set('admin.email', self::ADMIN_EMAIL);
    }

    public function test_the_old_url_redirects_permanently_to_the_default_language(): void
    {
        $this->get('/preview')->assertMovedPermanently()->assertRedirect('/en/preview');
    }

    public function test_it_forbids_a_guest(): void
    {
        $this->get('/en/preview')->assertForbidden();
    }

    public function test_it_forbids_a_user_who_is_not_an_admin(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/en/preview')
            ->assertForbidden();
    }

    public function test_it_shows_the_preview_to_the_admin(): void
    {
        $admin = User::factory()->admin()->create(['email' => self::ADMIN_EMAIL]);
        Resume::factory()->published()->for($admin)->create();

        $this->actingAs($admin)
            ->get('/en/preview')
            ->assertOk()
            ->assertViewIs('preview')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_it_links_contact_to_the_email_when_the_form_is_disabled(): void
    {
        Config::set('contact.enabled', false);
        Config::set('contact.email', 'hello@example.com');
        $admin = User::factory()->admin()->create(['email' => self::ADMIN_EMAIL]);
        Resume::factory()->published()->for($admin)->create();

        $this->actingAs($admin)
            ->get('/en/preview')
            ->assertOk()
            ->assertDontSee('href="#contact"', escape: false)
            ->assertSee('href="mailto:hello@example.com"', escape: false);
    }

    public function test_it_shows_coming_soon_to_the_admin_when_there_is_no_published_resume(): void
    {
        $this->actingAs(User::factory()->admin()->create(['email' => self::ADMIN_EMAIL]))
            ->get('/en/preview')
            ->assertOk()
            ->assertViewIs('coming-soon');
    }
}
