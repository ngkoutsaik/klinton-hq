<?php

namespace App\Providers;

use AltchaOrg\Altcha\Altcha;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Altcha::class, function (): Altcha {
            $hmacKey = Config::get('contact.altcha_hmac_key');

            // The library treats an empty key as "no key" and then rejects every solution without saying why.
            if (! is_string($hmacKey) || blank($hmacKey)) {
                throw new RuntimeException('ALTCHA_HMAC_KEY must be set to use the contact form.');
            }

            return new Altcha(hmacSignatureSecret: $hmacKey);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
