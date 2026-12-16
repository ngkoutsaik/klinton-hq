<?php

namespace App\Http\Controllers;

use App\Models\Resume;
use Exception;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function __construct(#[Config('admin.email')] protected ?string $adminEmail) {}

    /**
     * List the homepage of each published language for search engines.
     */
    public function sitemap(): Response
    {
        if (blank($this->adminEmail)) {
            throw new Exception('Admin email is not set');
        }

        $resumes = Resume::publishedFor($this->adminEmail)->orderBy('locale')->get();

        abort_if($resumes->isEmpty(), 404);

        return response()
            ->view('sitemap', ['resumes' => $resumes])
            ->header('Content-Type', 'application/xml');
    }

    /**
     * Allow all crawlers and point them to the sitemap.
     */
    public function robots(): Response
    {
        return response("User-agent: *\nDisallow:\n\nSitemap: ".route('sitemap')."\n")
            ->header('Content-Type', 'text/plain');
    }
}
