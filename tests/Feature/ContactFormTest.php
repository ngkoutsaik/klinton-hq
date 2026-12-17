<?php

namespace Tests\Feature;

use App\Jobs\SendContactFormEmail;
use App\Models\ContactForm;
use App\Models\Resume;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    private const string ADMIN_EMAIL = 'test@example.com';

    private const string CONTACT_EMAIL = 'hello@example.com';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        Queue::fake();
        Config::set('admin.email', self::ADMIN_EMAIL);
        Config::set('contact.enabled', true);
        Config::set('contact.email', self::CONTACT_EMAIL);
        Config::set('honeypot.enabled', false);
    }

    public function test_it_shows_the_form_on_the_homepage_when_enabled(): void
    {
        $this->createOwnersResume();

        $this->get('/en')
            ->assertOk()
            ->assertSee('action="http://localhost/en/contact"', escape: false)
            ->assertSee('name="_token"', escape: false)
            ->assertSee('popovertarget="privacy-notice"', escape: false)
            ->assertSee('href="#contact"', escape: false)
            ->assertDontSee('mailto:', escape: false)
            ->assertSee('<altcha-widget challenge="'.URL::route('contact.challenge').'">', escape: false);
    }

    public function test_it_links_the_contact_button_to_the_email_when_the_form_is_disabled(): void
    {
        Config::set('contact.enabled', false);
        $this->createOwnersResume();

        $this->get('/en')
            ->assertOk()
            ->assertDontSee('id="contact"', escape: false)
            ->assertDontSee('href="#contact"', escape: false)
            ->assertSee('href="mailto:'.self::CONTACT_EMAIL.'"', escape: false);
    }

    public function test_it_hides_the_contact_button_when_the_form_is_disabled_and_there_is_no_email(): void
    {
        Config::set('contact.enabled', false);
        Config::set('contact.email', null);
        $this->createOwnersResume();

        $this->get('/en')
            ->assertOk()
            ->assertDontSee('href="#contact"', escape: false)
            ->assertDontSee('mailto:', escape: false);
    }

    public function test_it_leaves_the_form_out_of_the_pdf(): void
    {
        $resume = $this->createOwnersResume();
        // Outside a request SetLocale never runs, so the view's route() calls need the language filled in.
        URL::defaults(['language' => 'en']);

        $html = View::make('home', ['resume' => $resume, 'isPdf' => true])->render();

        $this->assertStringNotContainsString('id="contact"', $html);
        $this->assertStringNotContainsString('href="#contact"', $html);
        $this->assertStringNotContainsString('mailto:', $html);
    }

    public function test_a_valid_submission_stores_an_unsent_contact_form(): void
    {
        $response = $this->post('/en/contact', [
            'email' => 'visitor@example.com',
            'subject' => 'Hello',
            'message' => 'I would like to talk.',
            'privacy_consent' => '1',
            'altcha' => $this->solvedAltchaPayload(),
        ]);

        $response->assertRedirect('/en#contact')
            ->assertSessionHas('contact_status', 'Thanks, your message has been received.');

        $this->assertDatabaseHas(ContactForm::class, [
            'email' => 'visitor@example.com',
            'subject' => 'Hello',
            'message' => 'I would like to talk.',
            'sent' => false,
        ]);
    }

    public function test_a_valid_submission_dispatches_the_send_job(): void
    {
        $this->post('/en/contact', [
            'email' => 'visitor@example.com',
            'subject' => 'Hello',
            'message' => 'I would like to talk.',
            'privacy_consent' => '1',
            'altcha' => $this->solvedAltchaPayload(),
        ]);

        $contactForm = ContactForm::sole();
        Queue::assertPushed(
            SendContactFormEmail::class,
            fn (SendContactFormEmail $job): bool => $job->contactFormId === $contactForm->id,
        );
    }

    public function test_it_ignores_a_submitted_sent_flag(): void
    {
        $this->post('/en/contact', [
            'email' => 'visitor@example.com',
            'subject' => 'Hello',
            'message' => 'I would like to talk.',
            'privacy_consent' => '1',
            'altcha' => $this->solvedAltchaPayload(),
            'sent' => '1',
        ]);

        $this->assertDatabaseHas(ContactForm::class, ['sent' => false]);
    }

    public function test_it_rejects_an_empty_submission(): void
    {
        $response = $this->post('/en/contact');

        $response->assertSessionHasErrors([
            'email' => 'The email field is required.',
            'subject' => 'The subject field is required.',
            'message' => 'The message field is required.',
            'privacy_consent' => 'Please agree to the privacy notice.',
            'altcha' => 'The altcha field is required.',
        ]);
        $this->assertDatabaseEmpty(ContactForm::class);
    }

    /**
     * @return array<string, array{array<string, string>, string, string}>
     */
    public static function invalidSubmissions(): array
    {
        return [
            'invalid email' => [['email' => 'not-an-email'], 'email', 'The email field must be a valid email address.'],
            'subject too long' => [['subject' => str_repeat('a', 256)], 'subject', 'The subject field must not be greater than 255 characters.'],
            'message too long' => [['message' => str_repeat('a', 5001)], 'message', 'The message field must not be greater than 5000 characters.'],
            'consent not given' => [['privacy_consent' => '0'], 'privacy_consent', 'Please agree to the privacy notice.'],
            'altcha not solved' => [['altcha' => 'not-a-solution'], 'altcha', 'Verification failed, please try again.'],
        ];
    }

    /**
     * @param  array<string, string>  $override
     */
    #[DataProvider('invalidSubmissions')]
    public function test_it_rejects_an_invalid_submission(array $override, string $field, string $message): void
    {
        $response = $this->post('/en/contact', [
            'email' => 'visitor@example.com',
            'subject' => 'Hello',
            'message' => 'I would like to talk.',
            'privacy_consent' => '1',
            'altcha' => $this->solvedAltchaPayload(),
            ...$override,
        ]);

        $response->assertSessionHasErrors([$field => $message]);
        $this->assertDatabaseEmpty(ContactForm::class);
    }

    public function test_it_escapes_rejected_input_when_showing_the_form_again(): void
    {
        $this->createOwnersResume();

        $response = $this->from('/en')->followingRedirects()->post('/en/contact', [
            'subject' => '<script>alert(1)</script>',
        ]);

        $response->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', escape: false)
            ->assertDontSee('<script>alert(1)</script>', escape: false);
    }

    public function test_a_valid_submission_returns_to_the_form_in_the_visitors_language(): void
    {
        $response = $this->post('/sl/contact', [
            'email' => 'visitor@example.com',
            'subject' => 'Pozdrav',
            'message' => 'Rad bi se pogovoril.',
            'privacy_consent' => '1',
            'altcha' => $this->solvedAltchaPayload(),
        ]);

        $response->assertRedirect('/sl#contact')
            ->assertSessionHas('contact_status', 'Thanks, your message has been received.');
    }

    public function test_a_rejected_submission_returns_to_the_form_in_the_visitors_language(): void
    {
        $response = $this->post('/sl/contact');

        $response->assertRedirect('/sl#contact')
            ->assertSessionHasErrors('email');
    }

    public function test_spam_gets_the_success_response_in_the_visitors_language_and_stores_nothing(): void
    {
        // Without honeypot fields the submission counts as spam.
        Config::set('honeypot.enabled', true);

        $response = $this->post('/sl/contact', [
            'email' => 'visitor@example.com',
            'subject' => 'Pozdrav',
            'message' => 'Rad bi se pogovoril.',
            'privacy_consent' => '1',
            'altcha' => $this->solvedAltchaPayload(),
        ]);

        $response->assertRedirect('/sl#contact')
            ->assertSessionHas('contact_status', 'Thanks, your message has been received.');
        $this->assertDatabaseEmpty(ContactForm::class);
        Queue::assertNothingPushed();
    }

    public function test_it_returns_404_and_stores_nothing_when_disabled(): void
    {
        Config::set('contact.enabled', false);
        // Without honeypot fields this would be treated as spam, so it proves the 404 comes first.
        Config::set('honeypot.enabled', true);

        $response = $this->post('/en/contact', [
            'email' => 'visitor@example.com',
            'subject' => 'Hello',
            'message' => 'I would like to talk.',
            'privacy_consent' => '1',
            'altcha' => $this->solvedAltchaPayload(),
        ]);

        $response->assertNotFound();
        $this->assertDatabaseEmpty(ContactForm::class);
    }

    private function createOwnersResume(): Resume
    {
        $owner = User::factory()->create(['email' => self::ADMIN_EMAIL]);

        return Resume::factory()->published()->for($owner)->create();
    }
}
