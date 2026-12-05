<?php

namespace Tests\Feature;

use App\Models\Resume;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Spatie\LaravelPdf\Facades\Pdf;
use Tests\TestCase;

class TrustedProxiesTest extends TestCase
{
    use RefreshDatabase;

    private const string OWNER_EMAIL = 'test@admin.com';

    private const int DOWNLOAD_LIMIT_PER_MINUTE = 20;

    protected function setUp(): void
    {
        parent::setUp();

        Pdf::fake();

        Config::set('admin.email', self::OWNER_EMAIL);
    }

    public function test_rate_limit_ignores_forwarded_for_header_from_an_untrusted_address(): void
    {
        $this->createPublishedResume();

        for ($i = 1; $i <= self::DOWNLOAD_LIMIT_PER_MINUTE; $i++) {
            $this->download(from: '203.0.113.10', forwardedFor: "198.51.100.{$i}")->assertOk();
        }

        $this->download(from: '203.0.113.10', forwardedFor: '198.51.100.99')->assertTooManyRequests();
    }

    public function test_rate_limit_uses_the_client_address_forwarded_by_a_trusted_proxy(): void
    {
        $this->createPublishedResume();

        for ($i = 1; $i <= self::DOWNLOAD_LIMIT_PER_MINUTE; $i++) {
            $this->download(from: '10.0.1.2', forwardedFor: '198.51.100.1')->assertOk();
        }

        $this->download(from: '10.0.1.2', forwardedFor: '198.51.100.1')->assertTooManyRequests();
        $this->download(from: '10.0.1.2', forwardedFor: '198.51.100.2')->assertOk();
    }

    private function createPublishedResume(): void
    {
        $owner = User::factory()->create(['email' => self::OWNER_EMAIL]);
        Resume::factory()->published()->for($owner)->create();
    }

    private function download(string $from, string $forwardedFor): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $from])
            ->withHeader('X-Forwarded-For', $forwardedFor)
            ->get(URL::route('resume.download'));
    }
}
