<?php

namespace Tests\Feature;

use App\Enums\Language;
use App\Filament\Resources\Resumes\Pages\EditResume;
use App\Filament\Resources\Resumes\Pages\ListResumes;
use App\Filament\Resources\Resumes\ResumeResource;
use App\Models\Resume;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TranslateResumeActionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_it_rejects_translating_into_the_resumes_own_language(): void
    {
        $resume = Resume::factory()->create(['locale' => Language::EN]);

        Livewire::test(EditResume::class, ['record' => $resume->getRouteKey()])
            ->callAction('translate', data: ['locale' => Language::EN->value])
            ->assertHasFormErrors(['locale']);

        $this->assertDatabaseCount('resumes', 1);
    }

    public function test_it_translates_from_the_edit_page_and_opens_the_translation(): void
    {
        $resume = Resume::factory()->create(['locale' => Language::EN]);

        $component = Livewire::test(EditResume::class, ['record' => $resume->getRouteKey()])
            ->callAction('translate', data: ['locale' => Language::SL->value])
            ->assertHasNoFormErrors();

        $translation = Resume::query()->where('locale', Language::SL)->sole();
        $component->assertRedirect(ResumeResource::getUrl('edit', ['record' => $translation]));
    }

    public function test_it_translates_from_the_resumes_table(): void
    {
        $resume = Resume::factory()->create(['locale' => Language::EN]);

        Livewire::test(ListResumes::class)
            ->callAction(TestAction::make('translate')->table($resume), data: ['locale' => Language::SL->value])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('resumes', ['locale' => Language::SL->value]);
    }
}
