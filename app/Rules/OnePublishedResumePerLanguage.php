<?php

namespace App\Rules;

use App\Enums\Language;
use App\Models\Resume;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Fails validation instead of letting the unique published_locale index throw.
 */
class OnePublishedResumePerLanguage implements ValidationRule
{
    public const string MESSAGE = 'Another resume in this language is already published. Unpublish it first.';

    /**
     * @param  ?Resume  $resume  The resume being saved, or null when creating one owned by the current user.
     */
    public function __construct(
        private readonly Language|string|null $locale,
        private readonly ?Resume $resume,
    ) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value) {
            return;
        }

        $isLanguageTaken = Resume::query()
            ->where('published', true)
            ->where('locale', $this->locale)
            ->where('user_id', $this->resume->user_id ?? Auth::id())
            ->when($this->resume, fn (Builder $query, Resume $resume): Builder => $query->whereKeyNot($resume->getKey()))
            ->exists();

        if ($isLanguageTaken) {
            $fail(self::MESSAGE);
        }
    }
}
