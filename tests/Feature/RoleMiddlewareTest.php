<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Memastikan middleware `role` benar-benar menolak role yang tidak berhak.
 * Gate Fase 1: "role:admin menolak tamu dengan 403" (docs/TUGAS.md §3).
 */
class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Route uji dengan notasi pipa, sama seperti docs/KONTRAK-ROUTING.md §1.
        Route::middleware(['auth', 'role:admin|receptionist'])
            ->get('/_role-check', fn () => 'ok');
    }

    public function test_receptionist_dan_admin_diizinkan(): void
    {
        foreach ([User::ROLE_ADMIN, User::ROLE_RECEPTIONIST] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get('/_role-check')
                ->assertOk();
        }
    }

    public function test_role_lain_ditolak_403(): void
    {
        foreach ([User::ROLE_GUEST, User::ROLE_HOUSEKEEPING] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get('/_role-check')
                ->assertForbidden();
        }
    }
}
