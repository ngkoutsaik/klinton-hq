<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class AltchaChallengeControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('contact.enabled', true);
    }

    public function test_it_returns_a_signed_challenge_that_expires_in_ten_minutes(): void
    {
        $this->travelTo('2026-01-01 00:00:00');

        $response = $this->get(URL::route('contact.challenge'));

        $response->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('parameters.algorithm', 'PBKDF2/SHA-256')
            ->assertJsonPath('parameters.cost', 5000)
            ->assertJsonPath('parameters.expiresAt', 1767226200)
            ->assertJsonStructure(['parameters' => ['nonce', 'salt', 'keyPrefix'], 'signature']);
    }

    public function test_it_returns_404_when_the_contact_form_is_disabled(): void
    {
        Config::set('contact.enabled', false);

        $response = $this->get(URL::route('contact.challenge'));

        $response->assertNotFound();
    }

    #[TestWith([null])]
    #[TestWith([''])]
    public function test_it_reports_a_missing_hmac_key(?string $hmacKey): void
    {
        Exceptions::fake();
        Config::set('contact.altcha_hmac_key', $hmacKey);

        $response = $this->get(URL::route('contact.challenge'));

        $response->assertServerError();
        Exceptions::assertReported(
            fn (RuntimeException $exception): bool => $exception->getMessage() === 'ALTCHA_HMAC_KEY must be set to use the contact form.',
        );
    }
}
