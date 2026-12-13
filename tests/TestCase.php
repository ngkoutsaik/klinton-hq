<?php

namespace Tests;

use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\CreateChallengeOptions;
use AltchaOrg\Altcha\Payload;
use AltchaOrg\Altcha\SolveChallengeOptions;
use DateTimeInterface;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;

abstract class TestCase extends BaseTestCase
{
    /**
     * Solves a cheap challenge so tests don't pay for the real proof-of-work cost.
     */
    protected function solvedAltchaPayload(?string $hmacKey = null, ?DateTimeInterface $expiresAt = null): string
    {
        $altcha = new Altcha(hmacSignatureSecret: $hmacKey ?? Config::string('contact.altcha_hmac_key'));

        $challenge = $altcha->createChallenge(new CreateChallengeOptions(
            algorithm: new Pbkdf2,
            cost: 1,
            counter: 1,
            expiresAt: $expiresAt ?? Date::now()->addMinutes(10),
        ));
        $solution = $altcha->solveChallenge(new SolveChallengeOptions(challenge: $challenge, algorithm: new Pbkdf2));
        $this->assertNotNull($solution);

        return (new Payload($challenge, $solution))->toBase64();
    }
}
