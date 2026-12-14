<?php

namespace Tests\Feature;

use App\Enums\Language;
use App\Models\Link;
use App\Models\Resume;
use App\Models\ResumeEntry;
use App\Models\ResumeExtraInfo;
use App\Models\ResumeSkill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResumeTest extends TestCase
{
    use RefreshDatabase;

    public function test_translating_a_published_resume_creates_an_unpublished_copy_in_the_target_language(): void
    {
        // fresh() loads the generated published_locale column, as a resume read from the database has it.
        $resume = Resume::factory()->published()->create(['title' => 'Backend Developer'])->fresh();

        $translation = $resume->duplicateAsTranslation(Language::SL);

        $this->assertFalse($translation->is($resume));
        $this->assertSame(Language::SL, $translation->fresh()->locale);
        $this->assertFalse($translation->fresh()->published);
        $this->assertSame('Backend Developer', $translation->fresh()->title);
        $this->assertTrue($translation->user->is($resume->user));

        $this->assertSame(Language::EN, $resume->fresh()->locale);
        $this->assertTrue($resume->fresh()->published);
    }

    public function test_translating_copies_every_child_record_and_leaves_the_originals_on_the_source(): void
    {
        $resume = Resume::factory()->create();
        $entry = ResumeEntry::factory()->recycle($resume)->create(['title' => 'Developer at Acme']);
        $link = Link::factory()->recycle($resume)->create(['url' => 'https://github.com/example']);
        $extraInfo = ResumeExtraInfo::factory()->recycle($resume)->create(['title' => 'Driving licence']);
        $resumeSkill = ResumeSkill::factory()->recycle($resume)->create();

        $translation = $resume->duplicateAsTranslation(Language::SL);

        $this->assertSame('Developer at Acme', $translation->resumeEntries->sole()->title);
        $this->assertSame('https://github.com/example', $translation->links->sole()->url);
        $this->assertSame('Driving licence', $translation->extraInfo->sole()->title);
        $this->assertSame($resumeSkill->skill_id, $translation->resumeSkills->sole()->skill_id);

        $this->assertTrue($resume->resumeEntries()->sole()->is($entry));
        $this->assertTrue($resume->links()->sole()->is($link));
        $this->assertTrue($resume->extraInfo()->sole()->is($extraInfo));
        $this->assertTrue($resume->resumeSkills()->sole()->is($resumeSkill));
    }
}
