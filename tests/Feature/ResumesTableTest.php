<?php

namespace Tests\Feature;

use App\Enums\Language;
use App\Filament\Resources\Resumes\Pages\ListResumes;
use App\Models\Resume;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ResumesTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_language_filter_shows_only_resumes_in_that_language(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $english = Resume::factory()->create(['locale' => Language::EN]);
        $slovenian = Resume::factory()->create(['locale' => Language::SL]);

        Livewire::test(ListResumes::class)
            ->filterTable('locale', Language::SL->value)
            ->assertCanSeeTableRecords([$slovenian])
            ->assertCanNotSeeTableRecords([$english]);
    }
}
