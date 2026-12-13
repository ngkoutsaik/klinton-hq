<?php

namespace Tests\Feature;

use App\Models\Resume;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ResumePolicyTest extends TestCase
{
    public function test_an_admin_can_view_the_preview(): void
    {
        $admin = User::factory()->admin()->make();

        $this->assertTrue(Gate::forUser($admin)->allows('viewPreview', Resume::class));
    }

    public function test_a_user_who_is_not_an_admin_cannot_view_the_preview(): void
    {
        $user = User::factory()->make();

        $this->assertFalse(Gate::forUser($user)->allows('viewPreview', Resume::class));
    }
}
