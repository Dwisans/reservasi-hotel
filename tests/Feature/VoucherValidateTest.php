<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Kontrak POST /api/vouchers/validate (docs/KONTRAK-DATA.md §9.2). */
class VoucherValidateTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Voucher $voucher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => User::ROLE_GUEST]);

        $this->voucher = Voucher::create([
            'code' => 'NATARU25', 'type' => Voucher::TYPE_PERCENT, 'value' => 25,
            'min_spend' => 0, 'max_discount' => null,
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
            'quota' => 10, 'used_count' => 0, 'is_active' => true,
        ]);
    }

    public function test_voucher_valid_mengembalikan_diskon(): void
    {
        $this->actingAs($this->user)
            ->postJson('/api/vouchers/validate', ['code' => 'nataru25', 'subtotal' => 1700000])
            ->assertOk()
            ->assertJson([
                'valid' => true,
                'type' => 'percent',
                'value' => 25.0,
                'discount' => 425000.0,
                'message' => 'Voucher berhasil diterapkan',
            ]);
    }

    public function test_voucher_kadaluarsa_mengembalikan_valid_false(): void
    {
        $this->voucher->update(['end_date' => '2026-01-02']);

        $this->actingAs($this->user)
            ->postJson('/api/vouchers/validate', ['code' => 'NATARU25', 'subtotal' => 1700000])
            ->assertOk()
            ->assertJson([
                'valid' => false,
                'discount' => 0,
                'message' => 'Kode voucher sudah kadaluarsa.',
            ]);
    }

    public function test_tamu_harus_login(): void
    {
        $this->postJson('/api/vouchers/validate', ['code' => 'NATARU25', 'subtotal' => 1700000])
            ->assertStatus(401);
    }
}
