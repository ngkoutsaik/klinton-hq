<?php

namespace Tests\Feature;

use App\Enums\Language;
use App\Enums\SkillType;
use App\Models\Resume;
use App\Models\ResumeEntry;
use App\Models\Skill;
use App\Models\User;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    private const string ADMIN_EMAIL = 'test@example.com';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        config(['admin.email' => self::ADMIN_EMAIL]);
    }

    public function test_it_shows_the_owners_published_resume(): void
    {
        $owner = User::factory()->create([
            'email' => self::ADMIN_EMAIL,
            'first_name' => 'Jane',
            'last_name' => 'Doe',
        ]);
        Resume::factory()->published()->for($owner)->create([
            'intro' => '<p>Backend developer who likes tidy code.</p>',
        ]);

        $response = $this->get('/en');

        $response->assertOk();
        $response->assertViewIs('home');
        $response->assertSeeText('Jane Doe');
        $response->assertSee('<p>Backend developer who likes tidy code.</p>', escape: false);
    }

    public function test_it_shows_the_english_resume_when_a_slovenian_one_is_also_published(): void
    {
        $owner = User::factory()->create(['email' => self::ADMIN_EMAIL]);
        Resume::factory()->published()->for($owner)->create([
            'locale' => Language::SL,
            'intro' => '<p>Razvijalec zalednih sistemov.</p>',
        ]);
        Resume::factory()->published()->for($owner)->create([
            'locale' => Language::EN,
            'intro' => '<p>Backend developer.</p>',
        ]);

        $response = $this->get('/en');

        $response->assertOk();
        $response->assertSee('<p>Backend developer.</p>', escape: false);
        $response->assertDontSee('Razvijalec zalednih sistemov.');
    }

    public function test_it_shows_the_resume_in_the_language_from_the_url(): void
    {
        $owner = User::factory()->create(['email' => self::ADMIN_EMAIL]);
        Resume::factory()->published()->for($owner)->create([
            'locale' => Language::EN,
            'intro' => '<p>Backend developer.</p>',
        ]);
        Resume::factory()->published()->for($owner)->create([
            'locale' => Language::SL,
            'intro' => '<p>Razvijalec zalednih sistemov.</p>',
        ]);

        $response = $this->get('/sl');

        $response->assertOk();
        $response->assertSee('<p>Razvijalec zalednih sistemov.</p>', escape: false);
        $response->assertDontSee('Backend developer.');
    }

    public function test_the_root_redirects_to_the_default_language(): void
    {
        $this->get('/')->assertFound()->assertRedirect('/en');
    }

    public function test_it_returns_404_with_a_homepage_link_when_the_resume_is_not_translated_into_that_language(): void
    {
        $owner = User::factory()->create(['email' => self::ADMIN_EMAIL]);
        Resume::factory()->published()->for($owner)->create(['locale' => Language::EN]);

        $response = $this->get('/sl');

        $response->assertNotFound();
        $response->assertSee('<a href="http://localhost" class="button">', escape: false);
    }

    public function test_it_links_every_published_language_as_an_alternate(): void
    {
        $owner = User::factory()->create(['email' => self::ADMIN_EMAIL]);
        Resume::factory()->published()->for($owner)->create(['locale' => Language::EN]);
        Resume::factory()->published()->for($owner)->create(['locale' => Language::SL]);

        $response = $this->get('/sl');

        $response->assertOk();
        $response->assertSee('<link rel="canonical" href="http://localhost/sl">', escape: false);
        $response->assertSeeInOrder([
            '<link rel="alternate" hreflang="en" href="http://localhost/en">',
            '<link rel="alternate" hreflang="sl" href="http://localhost/sl">',
            '<link rel="alternate" hreflang="x-default" href="http://localhost">',
        ], escape: false);
    }

    public function test_it_leaves_an_unpublished_language_out_of_the_alternates(): void
    {
        $owner = User::factory()->create(['email' => self::ADMIN_EMAIL]);
        Resume::factory()->published()->for($owner)->create(['locale' => Language::EN]);
        Resume::factory()->for($owner)->create(['locale' => Language::SL]);

        $response = $this->get('/en');

        $response->assertOk();
        $response->assertDontSee('hreflang="sl"', escape: false);
    }

    public function test_it_shows_work_experience_and_education_in_their_own_sections(): void
    {
        $resume = $this->createOwnersResume();
        ResumeEntry::factory()->recycle($resume)->create([
            'title' => 'Backend Developer',
            'organization' => 'Acme',
        ]);
        ResumeEntry::factory()->recycle($resume)->education()->create([
            'title' => 'BSc Computer Science',
            'organization' => 'University of Ljubljana',
        ]);

        $this->get('/en')->assertOk()->assertSeeTextInOrder([
            'Work Experience',
            'Acme – Backend Developer',
            'Education',
            'University of Ljubljana – BSc Computer Science',
        ]);
    }

    public function test_it_hides_the_education_section_when_there_is_no_education(): void
    {
        $resume = $this->createOwnersResume();
        ResumeEntry::factory()->recycle($resume)->create();

        $this->get('/en')->assertOk()->assertDontSee('>Education</h2>', escape: false);
    }

    public function test_it_groups_active_skills_by_type_in_their_own_sections(): void
    {
        $resume = $this->createOwnersResume();
        $resume->skills()->attach(Skill::factory()->create(['name' => 'Greek', 'type' => SkillType::SPOKEN_LANGUAGE]), ['order' => 0]);
        $resume->skills()->attach(Skill::factory()->create(['name' => 'Laravel', 'type' => SkillType::LANGUAGE_FRAMEWORK]), ['order' => 2]);
        $resume->skills()->attach(Skill::factory()->create(['name' => 'PHP', 'type' => SkillType::LANGUAGE_FRAMEWORK]), ['order' => 1]);
        $resume->skills()->attach(Skill::factory()->create(['name' => 'Cobol', 'type' => SkillType::LANGUAGE_FRAMEWORK]), ['is_active' => false]);

        $this->get('/en')->assertOk()
            ->assertSeeTextInOrder(['Skills', 'Languages & Frameworks', 'PHP', 'Laravel', 'Spoken Languages', 'Greek'])
            ->assertDontSeeText('Cobol');
    }

    public function test_it_hides_a_skill_section_when_it_has_no_active_skills(): void
    {
        $resume = $this->createOwnersResume();
        $resume->skills()->attach(Skill::factory()->create(['type' => SkillType::LANGUAGE_FRAMEWORK]));

        $this->get('/en')->assertOk()->assertDontSeeText('Spoken Languages');
    }

    public function test_it_shows_an_education_entry_without_a_description(): void
    {
        $resume = $this->createOwnersResume();
        ResumeEntry::factory()->recycle($resume)->education()->create([
            'organization' => 'University of Ljubljana',
            'description' => null,
        ]);

        $this->get('/en')->assertOk()->assertSeeText('University of Ljubljana');
    }

    public function test_it_uses_the_current_job_and_not_ongoing_education_as_the_employer(): void
    {
        $resume = $this->createOwnersResume();
        ResumeEntry::factory()->recycle($resume)->create([
            'organization' => 'Acme',
            'end_year' => null,
            'in_progress' => true,
        ]);
        ResumeEntry::factory()->recycle($resume)->education()->create([
            'organization' => 'University of Ljubljana',
            'end_year' => null,
            'in_progress' => true,
            'order' => 0,
        ]);

        $this->get('/en')
            ->assertOk()
            ->assertSee('"worksFor":{"@type":"Organization","name":"Acme"}', escape: false);
    }

    public function test_it_does_not_list_an_employer_when_only_education_is_ongoing(): void
    {
        $resume = $this->createOwnersResume();
        ResumeEntry::factory()->recycle($resume)->education()->create([
            'end_year' => null,
            'in_progress' => true,
        ]);

        $this->get('/en')->assertOk()->assertDontSee('"worksFor"', escape: false);
    }

    public function test_it_does_not_show_an_unpublished_resume(): void
    {
        $owner = User::factory()->create(['email' => self::ADMIN_EMAIL]);
        Resume::factory()->for($owner)->create();

        $this->get('/en')->assertOk()->assertViewIs('coming-soon');
    }

    public function test_it_does_not_show_another_users_resume(): void
    {
        User::factory()->create(['email' => self::ADMIN_EMAIL]);
        Resume::factory()->published()->create();

        $this->get('/en')->assertOk()->assertViewIs('coming-soon');
    }

    public function test_it_shows_coming_soon_when_there_is_no_resume(): void
    {
        $this->get('/en')->assertOk()->assertViewIs('coming-soon');
    }

    public function test_it_fails_when_the_admin_email_is_empty(): void
    {
        config(['admin.email' => '']);

        $this->withoutExceptionHandling();
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Admin email is not set');

        $this->get('/en');
    }

    private function createOwnersResume(): Resume
    {
        $owner = User::factory()->create(['email' => self::ADMIN_EMAIL]);

        return Resume::factory()->published()->for($owner)->create();
    }

    public function test_it_shows_the_month_only_for_dates_that_have_one(): void
    {
        $resume = $this->createOwnersResume();
        ResumeEntry::factory()->recycle($resume)->create([
            'start_year' => 2015,
            'start_month' => null,
            'end_year' => 2018,
            'end_month' => 3,
            'in_progress' => false,
        ]);

        $this->get('/en')
            ->assertOk()
            ->assertSee('<time datetime="2015">2015</time>', escape: false)
            ->assertSee('<time datetime="2018-03">03/2018</time>', escape: false);
    }
}
