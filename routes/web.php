<?php

use App\Enums\Language;
use App\Http\Controllers\AltchaChallengeController;
use App\Http\Controllers\ContactFormController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SeoController;
use App\Http\Middleware\EnsureContactFormEnabled;
use App\Http\Middleware\NoIndex;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Route;
use Spatie\Honeypot\ProtectAgainstSpam;

$defaultLanguage = Config::get('app.locale');

Route::get('/', fn () => Redirect::route('resume.home', ['language' => $defaultLanguage]));
Route::get('/download', fn () => Redirect::route('resume.download', ['language' => $defaultLanguage], 301));
Route::get('/preview', fn () => Redirect::route('resume.preview', ['language' => $defaultLanguage], 301));

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots']);

Route::prefix('{language}')
    ->whereIn('language', Language::cases())
    ->middleware(SetLocale::class)
    ->group(function () {
        Route::get('/', [HomeController::class, 'home'])->name('resume.home');
        Route::get('/download', [HomeController::class, 'download'])->name('resume.download')
            ->middleware(['throttle:20,1', NoIndex::class]);
        Route::get('/preview', [HomeController::class, 'preview'])->name('resume.preview')->middleware(NoIndex::class);
        Route::post('/contact', [ContactFormController::class, 'store'])->name('contact.store')
            ->middleware([EnsureContactFormEnabled::class, 'throttle:5,1', ProtectAgainstSpam::class]);
    });

Route::get('/contact/challenge', AltchaChallengeController::class)->name('contact.challenge')
    ->middleware([EnsureContactFormEnabled::class, 'throttle:20,1', NoIndex::class]);
