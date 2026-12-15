<?php

namespace App\Models;

use App\Enums\Language;
use App\Enums\ResumeEntryType;
use Database\Factories\ResumeFactory;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * @SuppressWarnings("PHPMD.TooManyPublicMethods")
 */
class Resume extends Model
{
    /** @use HasFactory<ResumeFactory> */
    use HasFactory;

    protected $fillable = [
        'locale',
        'title',
        'intro',
        'user_id',
        'published',
        'looking_for_role',
    ];

    protected $casts = [
        'published' => 'boolean',
        'looking_for_role' => 'boolean',
        'locale' => Language::class,
    ];

    /**
     * @return HasMany<ResumeSkill, $this>
     */
    public function resumeSkills(): HasMany
    {
        return $this->hasMany(ResumeSkill::class);
    }

    /**
     * @return BelongsToMany<Skill, $this, ResumeSkill>
     */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'resume_skills')
            ->using(ResumeSkill::class)
            ->withPivot('is_active', 'order')
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<Skill, $this, ResumeSkill>
     */
    public function activeSkills(): BelongsToMany
    {
        return $this->skills()->wherePivot('is_active', true)->orderByPivot('order');
    }

    /**
     * @return HasMany<Link, $this>
     */
    public function links(): HasMany
    {
        return $this->hasMany(Link::class);
    }

    /**
     * @return HasMany<ResumeEntry, $this>
     */
    public function resumeEntries(): HasMany
    {
        return $this->hasMany(ResumeEntry::class);
    }

    /**
     * @return HasMany<ResumeEntry, $this>
     */
    public function workExperiences(): HasMany
    {
        return $this->resumeEntries()->withAttributes(['type' => ResumeEntryType::WORK]);
    }

    /**
     * @return HasMany<ResumeEntry, $this>
     */
    public function education(): HasMany
    {
        return $this->resumeEntries()->withAttributes(['type' => ResumeEntryType::EDUCATION]);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ResumeExtraInfo, $this>
     */
    public function extraInfo(): HasMany
    {
        return $this->hasMany(ResumeExtraInfo::class);
    }

    /**
     * @return HasMany<ResumeExtraInfo, $this>
     */
    public function activeExtraInfo(): HasMany
    {
        return $this->extraInfo()->where('is_active', true);
    }

    /**
     * @param  EloquentBuilder<Resume>  $query
     */
    public function scopePublishedFor(EloquentBuilder $query, ?string $email): void
    {
        $query->where('published', true)->whereRelation('user', 'email', $email);
    }

    public function duplicateAsTranslation(Language $language): Resume
    {
        return DB::transaction(function () use ($language): Resume {
            $translation = $this->replicate(['published_locale']);
            $translation->locale = $language;
            $translation->published = false;
            $translation->save();

            foreach (['resumeEntries', 'links', 'extraInfo', 'resumeSkills'] as $relation) {
                foreach ($this->{$relation} as $child) {
                    $translation->{$relation}()->save($child->replicate());
                }
            }

            return $translation;
        });
    }
}
