<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Set the app locale from {language}, and make it a URL default so route() calls don't need to pass it.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $language = $request->route()->originalParameter('language');

        App::setLocale($language);
        URL::defaults(['language' => $language]);

        return $next($request);
    }
}
