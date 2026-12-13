<?php

namespace App\Rules;

use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\Payload;
use AltchaOrg\Altcha\VerifySolutionOptions;
use App\Http\Controllers\AltchaChallengeController;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Illuminate\Translation\PotentiallyTranslatedString;
use InvalidArgumentException;

class ValidAltcha implements ValidationRule
{
    public const string MESSAGE = 'Verification failed, please try again.';

    public function __construct(private readonly Altcha $altcha) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $payload = Payload::fromBase64((string) $value);
        } catch (InvalidArgumentException) {
            $fail(self::MESSAGE);

            return;
        }

        $result = $this->altcha->verifySolution(new VerifySolutionOptions(
            payload: $payload,
            algorithm: new Pbkdf2,
        ));

        if (! $result->verified) {
            $fail(self::MESSAGE);

            return;
        }

        // A solved challenge stays valid until it expires, so each one may only be used once.
        $isFirstUse = Cache::add(
            'altcha:'.$payload->challenge->signature,
            true,
            Date::now()->addMinutes(AltchaChallengeController::EXPIRES_IN_MINUTES),
        );

        if (! $isFirstUse) {
            $fail(self::MESSAGE);
        }
    }
}
