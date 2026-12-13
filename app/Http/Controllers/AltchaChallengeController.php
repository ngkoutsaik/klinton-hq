<?php

namespace App\Http\Controllers;

use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\CreateChallengeOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Response;

class AltchaChallengeController extends Controller
{
    public const int EXPIRES_IN_MINUTES = 10;

    /**
     * Handle the incoming request.
     */
    public function __invoke(Altcha $altcha): JsonResponse
    {
        $challenge = $altcha->createChallenge(new CreateChallengeOptions(
            algorithm: new Pbkdf2,
            cost: 5000,
            counter: random_int(5000, 10000),
            expiresAt: Date::now()->addMinutes(self::EXPIRES_IN_MINUTES),
        ));

        return Response::json($challenge->toArray())
            ->header('Cache-Control', 'no-store');
    }
}
