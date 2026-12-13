<?php

namespace Tests\Feature;

use AltchaOrg\Altcha\Payload;
use AltchaOrg\Altcha\Solution;
use App\Rules\ValidAltcha;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ValidAltchaTest extends TestCase
{
    private const string MESSAGE = 'Verification failed, please try again.';

    public function test_it_accepts_a_solved_challenge(): void
    {
        $validator = $this->validate($this->solvedAltchaPayload());

        $this->assertTrue($validator->passes());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function malformedPayloads(): array
    {
        return [
            'not base64' => ['not base64!'],
            'base64 but not json' => [base64_encode('not json')],
            'json without a solution' => [base64_encode('{"challenge":{"parameters":{}}}')],
        ];
    }

    #[DataProvider('malformedPayloads')]
    public function test_it_rejects_a_malformed_payload(string $payload): void
    {
        $validator = $this->validate($payload);

        $this->assertSame(['altcha' => [self::MESSAGE]], $validator->errors()->toArray());
    }

    public function test_it_rejects_a_challenge_signed_with_another_key(): void
    {
        $validator = $this->validate($this->solvedAltchaPayload(hmacKey: 'another-key'));

        $this->assertSame(['altcha' => [self::MESSAGE]], $validator->errors()->toArray());
    }

    public function test_it_rejects_a_wrong_solution(): void
    {
        $solved = Payload::fromBase64($this->solvedAltchaPayload());
        $wrongSolution = new Payload($solved->challenge, new Solution(
            counter: $solved->solution->counter,
            derivedKey: str_repeat('0', strlen($solved->solution->derivedKey)),
        ));

        $validator = $this->validate($wrongSolution->toBase64());

        $this->assertSame(['altcha' => [self::MESSAGE]], $validator->errors()->toArray());
    }

    public function test_it_rejects_an_expired_challenge(): void
    {
        $payload = $this->solvedAltchaPayload(expiresAt: Date::now()->subSecond());

        $validator = $this->validate($payload);

        $this->assertSame(['altcha' => [self::MESSAGE]], $validator->errors()->toArray());
    }

    public function test_it_rejects_a_challenge_that_was_already_used(): void
    {
        $payload = $this->solvedAltchaPayload();
        $this->validate($payload)->passes();

        $validator = $this->validate($payload);

        $this->assertSame(['altcha' => [self::MESSAGE]], $validator->errors()->toArray());
    }

    private function validate(string $payload): ValidatorContract
    {
        return Validator::make(['altcha' => $payload], ['altcha' => [App::make(ValidAltcha::class)]]);
    }
}
