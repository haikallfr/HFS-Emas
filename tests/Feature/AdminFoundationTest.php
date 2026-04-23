<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_foundation_and_phase_hubs(): void
    {
        $user = User::factory()->create([
            'role' => 'super_admin',
        ]);

        $this->actingAs($user)->get(route('admin.foundation.index'))->assertOk();
        $this->actingAs($user)->get(route('admin.operations.index'))->assertOk();
        $this->actingAs($user)->get(route('admin.closing.index'))->assertOk();
        $this->actingAs($user)->get(route('admin.reporting.index'))->assertOk();
        $this->actingAs($user)->get(route('admin.kpi.index'))->assertOk();
    }

    public function test_operator_cannot_view_foundation_and_phase_hubs(): void
    {
        $user = User::factory()->create([
            'role' => 'operator',
        ]);

        $this->actingAs($user)->get(route('admin.foundation.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.operations.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.closing.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.reporting.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.kpi.index'))->assertForbidden();
    }
}
