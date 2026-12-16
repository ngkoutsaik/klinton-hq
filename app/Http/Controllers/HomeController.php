<?php

namespace App\Http\Controllers;

use App\Enums\Language;
use App\Models\Resume;
use Exception;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

class HomeController extends Controller
{
    public function __construct(#[Config('admin.email')] protected ?string $adminEmail)
    {
        if (blank($this->adminEmail)) {
            throw new Exception('Admin email is not set');
        }
    }

    /**
     * Show the published resume in this language. If no language is published,
     * show coming soon; if only this one is missing, 404.
     */
    public function home(Language $language): View
    {
        $resume = $this->getResume($language);

        if ($resume === null) {
            abort_if(Resume::publishedFor($this->adminEmail)->exists(), 404);

            return view('coming-soon');
        }

        return view('home', [
            'resume' => $resume,
            'isPdf' => false,
            'alternateLanguages' => Resume::publishedFor($this->adminEmail)->orderBy('locale')->pluck('locale'),
        ]);
    }

    /**
     * Download the admin's published resume as a PDF.
     */
    public function download(Language $language): PdfBuilder
    {
        $resume = $this->getResume($language);

        abort_if($resume === null, 404);
        $user = $resume->user;
        $fileName = Str::slug(trim("{$user->first_name} {$user->last_name}") ?: $user->name, '_').'.pdf';

        return Pdf::view('home', ['resume' => $resume, 'isPdf' => true])
            ->format('a4')
            ->cache()
            ->download($fileName);
    }

    public function preview(Language $language): View
    {
        Gate::authorize('viewPreview', Resume::class);

        $resume = $this->getResume($language);

        if ($resume === null) {
            return view('coming-soon');
        }

        return view('preview', ['resume' => $resume]);
    }

    private function getResume(Language $language): ?Resume
    {
        return Resume::publishedFor($this->adminEmail)->with(
            'user',
            'activeExtraInfo',
            'activeSkills',
            'links',
            'workExperiences',
            'education'
        )->where('locale', $language)
            ->first();
    }
}
