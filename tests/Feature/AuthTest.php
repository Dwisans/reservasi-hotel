<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Alur autentikasi tamu (route #4–#12, docs/TUGAS.md Fase 1/Fase 4).
 * Tidak merender view karena file `auth/*` dimiliki branch frontend.
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_bisa_registrasi_lalu_langsung_login(): void
    {
        $response = $this->post('/register', [
            'name' => 'Siti Rahma',
            'email' => 'siti@test.id',
            'phone' => '081298765432',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('my.bookings.index'));
        $this->assertAuthenticated();

        $user = User::where('email', 'siti@test.id')->firstOrFail();
        $this->assertSame(User::ROLE_GUEST, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_registrasi_email_duplikat_ditolak(): void
    {
        User::factory()->create(['email' => 'ada@test.id']);

        $this->from('/register')->post('/register', [
            'name' => 'Siti',
            'email' => 'ada@test.id',
            'phone' => '0812',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/register')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_berhasil_diarahkan_ke_dasbor_tamu(): void
    {
        $user = User::factory()->create([
            'email' => 'tamu@test.id',
            'password' => 'rahasia123',
        ]);

        $this->post('/login', [
            'email' => 'tamu@test.id',
            'password' => 'rahasia123',
        ])->assertRedirect(route('my.bookings.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_mengikuti_intended_url_dari_checkout(): void
    {
        $user = User::factory()->create([
            'email' => 'tamu@test.id',
            'password' => 'rahasia123',
        ]);

        // Simulasi middleware auth yang menyimpan URL tujuan.
        $this->withSession(['url.intended' => route('booking.checkout')])
            ->post('/login', [
                'email' => 'tamu@test.id',
                'password' => 'rahasia123',
            ])
            ->assertRedirect(route('booking.checkout'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_password_salah_ditolak(): void
    {
        User::factory()->create([
            'email' => 'tamu@test.id',
            'password' => 'rahasia123',
        ]);

        $this->from('/login')->post('/login', [
            'email' => 'tamu@test.id',
            'password' => 'salah-total',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        User::factory()->create([
            'email' => 'nonaktif@test.id',
            'password' => 'rahasia123',
            'is_active' => false,
        ]);

        $this->from('/login')->post('/login', [
            'email' => 'nonaktif@test.id',
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_dibatasi_setelah_lima_percobaan_gagal(): void
    {
        User::factory()->create([
            'email' => 'tamu@test.id',
            'password' => 'rahasia123',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'tamu@test.id',
                'password' => 'salah',
            ]);
        }

        $this->post('/login', [
            'email' => 'tamu@test.id',
            'password' => 'salah',
        ])->assertSessionHasErrors('email');

        // Walau password benar, limiter masih menahan percobaan berikutnya.
        $this->post('/login', [
            'email' => 'tamu@test.id',
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout_menghapus_sesi(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_lupa_password_mengirim_tautan_reset(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'lupa@test.id']);

        $this->post('/forgot-password', ['email' => 'lupa@test.id'])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_dengan_token_valid(): void
    {
        $user = User::factory()->create([
            'email' => 'reset@test.id',
            'password' => 'lama12345',
        ]);

        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'reset@test.id',
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('baru12345', $user->refresh()->password));
    }

    public function test_reset_password_token_palsu_ditolak(): void
    {
        $user = User::factory()->create(['email' => 'reset@test.id']);

        $this->from('/reset-password/palsu')->post('/reset-password', [
            'token' => 'palsu',
            'email' => 'reset@test.id',
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    public function test_tamu_diarahkan_kembali_ke_halaman_terakhir_setelah_login(): void
    {
        $user = User::factory()->create([
            'email' => 'tamu-kembali@test.id',
            'password' => 'rahasia123',
            'role' => User::ROLE_GUEST,
        ]);

        $lastPage = url('/rooms?rooms=2');

        $this->withHeaders(['Referer' => $lastPage])
            ->get('/login')
            ->assertOk();

        $this->post('/login', [
            'email' => 'tamu-kembali@test.id',
            'password' => 'rahasia123',
        ])->assertRedirect($lastPage);

        $this->assertAuthenticatedAs($user);
    }

    public function test_staf_tidak_melihat_menu_reservasi_saya_di_navbar(): void
    {
        foreach ([User::ROLE_ADMIN, User::ROLE_RECEPTIONIST, User::ROLE_HOUSEKEEPING] as $role) {
            $staff = User::factory()->create(['role' => $role]);

            $this->actingAs($staff)
                ->get('/')
                ->assertOk()
                ->assertDontSee('Reservasi Saya')
                ->assertSee('Panel Staf');
        }

        $guest = User::factory()->create(['role' => User::ROLE_GUEST]);
        $this->actingAs($guest)
            ->get('/')
            ->assertOk()
            ->assertSee('Reservasi Saya');
    }
}
