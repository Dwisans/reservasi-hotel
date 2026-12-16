<?php

namespace Tests\Feature;

use App\Models\Addon;
use App\Models\Amenity;
use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\RoomTypeImage;
use App\Models\SeasonalPrice;
use App\Models\User;
use App\Models\Voucher;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Fase 6: CRUD admin, validasi unik/beririsan, dan ekspor laporan.
 * Test ini merender view, jadi dijalankan setelah branch frontend digabung.
 */
class AdminOperationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $receptionist;

    private RoomType $roomType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->receptionist = User::factory()->create(['role' => User::ROLE_RECEPTIONIST]);

        $this->roomType = RoomType::create([
            'name' => 'Deluxe', 'slug' => 'deluxe',
            'base_price' => 300000, 'weekend_price' => 400000,
            'capacity' => 2, 'size' => 24, 'bed_type' => 'Queen', 'is_active' => true,
        ]);

        Room::create([
            'room_type_id' => $this->roomType->id,
            'room_number' => '101', 'floor' => 1, 'status' => Room::STATUS_AVAILABLE,
        ]);
    }

    public function test_hanya_admin_bisa_membuka_halaman_admin(): void
    {
        $routes = [
            'admin.room-types.index',
            'admin.rooms.index',
            'admin.amenities.index',
            'admin.addons.index',
            'admin.users.index',
            'admin.pricing.index',
            'admin.pricing.seasons.index',
            'admin.vouchers.index',
            'admin.reports.index',
        ];

        foreach ($routes as $route) {
            $this->actingAs($this->admin)->get(route($route))->assertOk();
            $this->actingAs($this->receptionist)->get(route($route))->assertForbidden();
        }
    }

    public function test_halaman_form_admin_bisa_dirender(): void
    {
        $amenity = Amenity::create(['name' => 'WiFi', 'icon' => 'bi bi-wifi']);
        $addon = Addon::create([
            'name' => 'Breakfast', 'price' => 75000,
            'unit_type' => Addon::UNIT_PER_PERSON, 'is_active' => true,
        ]);
        $season = SeasonalPrice::create([
            'room_type_id' => $this->roomType->id,
            'name' => 'Nataru', 'start_date' => '2026-12-20', 'end_date' => '2026-12-31',
            'price' => 900000, 'priority' => 1,
        ]);
        $voucher = Voucher::create([
            'code' => 'FORM10', 'type' => Voucher::TYPE_PERCENT, 'value' => 10,
            'min_spend' => 0, 'start_date' => '2026-12-01', 'end_date' => '2026-12-31',
            'is_active' => true,
        ]);
        $room = Room::where('room_number', '101')->firstOrFail();

        $routes = [
            ['admin.room-types.create', []],
            ['admin.room-types.edit', [$this->roomType]],
            ['admin.rooms.create', []],
            ['admin.rooms.edit', [$room]],
            ['admin.amenities.create', []],
            ['admin.amenities.edit', [$amenity]],
            ['admin.addons.create', []],
            ['admin.addons.edit', [$addon]],
            ['admin.users.create', []],
            ['admin.users.edit', [$this->receptionist]],
            ['admin.pricing.seasons.create', []],
            ['admin.pricing.seasons.edit', [$season]],
            ['admin.vouchers.create', []],
            ['admin.vouchers.edit', [$voucher]],
        ];

        foreach ($routes as [$name, $parameters]) {
            $this->actingAs($this->admin)->get(route($name, $parameters))->assertOk();
        }
    }

    public function test_daftar_pengguna_menampilkan_tombol_tambah(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Tambah Pengguna');
    }

    public function test_edit_tipe_kamar_menampilkan_unit_dan_aksi_edit_unit(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.room-types.edit', $this->roomType))
            ->assertOk()
            ->assertSee('Unit Kamar')
            ->assertSee('101')
            ->assertSee('Edit Unit');
    }

    public function test_admin_membuat_tipe_kamar_dan_menolak_slug_duplikat(): void
    {
        $payload = [
            'name' => 'Family Room',
            'slug' => 'family-room',
            'description' => 'Kamar keluarga',
            'base_price' => 750000,
            'weekend_price' => 850000,
            'capacity' => 4,
            'size' => 40,
            'bed_type' => 'King',
            'is_active' => 1,
        ];

        $this->actingAs($this->admin)
            ->post(route('admin.room-types.store'), $payload)
            ->assertRedirect(route('admin.room-types.index'));

        $this->assertDatabaseHas('room_types', ['slug' => 'family-room']);

        $this->actingAs($this->admin)
            ->post(route('admin.room-types.store'), $payload)
            ->assertSessionHasErrors('slug');

        $this->assertSame(2, RoomType::count());
    }

    public function test_admin_bisa_unggah_multi_foto_jadikan_utama_dan_hapus_foto_kamar(): void
    {
        Storage::fake('public');

        $payload = [
            'name' => $this->roomType->name,
            'slug' => $this->roomType->slug,
            'base_price' => 450000,
            'weekend_price' => 550000,
            'capacity' => 2,
            'size' => 25,
            'bed_type' => 'King',
            'is_active' => 1,
            'images' => [
                UploadedFile::fake()->image('kamar-a.jpg', 400, 300),
                UploadedFile::fake()->image('kamar-b.jpg', 400, 300),
            ],
        ];

        $this->actingAs($this->admin)
            ->put(route('admin.room-types.update', $this->roomType), $payload)
            ->assertRedirect(route('admin.room-types.index'));

        $images = RoomTypeImage::where('room_type_id', $this->roomType->id)->orderBy('sort_order')->get();
        $this->assertCount(2, $images);
        $this->assertTrue($images[0]->is_primary);
        $this->assertFalse($images[1]->is_primary);
        Storage::disk('public')->assertExists($images[0]->image_path);
        Storage::disk('public')->assertExists($images[1]->image_path);

        // Jadikan foto kedua sebagai foto utama.
        $this->actingAs($this->admin)
            ->patch(route('admin.room-types.images.primary', [$this->roomType, $images[1]]))
            ->assertRedirect();

        $this->assertFalse($images[0]->fresh()->is_primary);
        $this->assertTrue($images[1]->fresh()->is_primary);

        // Hapus foto utama -> foto tersisa otomatis dipromosikan menjadi utama.
        $this->actingAs($this->admin)
            ->delete(route('admin.room-types.images.destroy', [$this->roomType, $images[1]]))
            ->assertRedirect();

        Storage::disk('public')->assertMissing($images[1]->image_path);
        $this->assertCount(1, $this->roomType->images()->get());
        $this->assertTrue($images[0]->fresh()->is_primary);
    }

    public function test_nomor_kamar_harus_unik(): void
    {
        $payload = [
            'room_type_id' => $this->roomType->id,
            'room_number' => '101',
            'floor' => 1,
            'status' => Room::STATUS_AVAILABLE,
        ];

        $this->actingAs($this->admin)
            ->post(route('admin.rooms.store'), $payload)
            ->assertSessionHasErrors('room_number');

        $payload['room_number'] = '102';

        $this->actingAs($this->admin)
            ->post(route('admin.rooms.store'), $payload)
            ->assertRedirect(route('admin.rooms.index'));

        $this->assertDatabaseHas('rooms', ['room_number' => '102']);
    }

    public function test_admin_memperbarui_tarif_banyak_tipe_sekaligus(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.pricing.update'), [
                'prices' => [
                    $this->roomType->id => ['base_price' => 325000, 'weekend_price' => 425000],
                ],
            ])
            ->assertRedirect(route('admin.pricing.index'));

        $this->roomType->refresh();
        $this->assertSame(325000.0, (float) $this->roomType->base_price);
        $this->assertSame(425000.0, (float) $this->roomType->weekend_price);
    }

    public function test_periode_high_season_beririsan_ditolak(): void
    {
        SeasonalPrice::create([
            'room_type_id' => $this->roomType->id,
            'name' => 'Nataru',
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-31',
            'price' => 900000,
            'priority' => 1,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.pricing.seasons.store'), [
                'room_type_id' => $this->roomType->id,
                'name' => 'Tumpang tindih',
                'start_date' => '2026-12-25',
                'end_date' => '2027-01-02',
                'price' => 950000,
                'priority' => 2,
            ])
            ->assertSessionHasErrors('start_date');

        $this->assertSame(1, SeasonalPrice::count());
    }

    public function test_admin_membuat_voucher_dan_menolak_kode_duplikat(): void
    {
        $payload = [
            'code' => 'promo50',
            'type' => Voucher::TYPE_PERCENT,
            'value' => 50,
            'min_spend' => 500000,
            'max_discount' => 250000,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'quota' => 10,
            'is_active' => 1,
        ];

        $this->actingAs($this->admin)->post(route('admin.vouchers.store'), $payload)->assertRedirect();
        $this->assertDatabaseHas('vouchers', ['code' => 'PROMO50']);

        $this->actingAs($this->admin)
            ->post(route('admin.vouchers.store'), $payload)
            ->assertSessionHasErrors('code');
    }

    public function test_admin_tidak_bisa_menghapus_akun_sendiri(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->admin))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_laporan_menampilkan_angka_dan_bisa_diekspor(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_GUEST]);
        $checkIn = Carbon::today();
        $checkOut = $checkIn->copy()->addDay();

        $booking = app(BookingService::class)->createBooking([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => $checkIn->toDateString(),
            'check_out_date' => $checkOut->toDateString(),
            'rooms' => 1,
            'adults' => 2,
            'children' => 0,
            'customer_name' => 'Tamu Ekspor',
            'customer_email' => 'ekspor@test.id',
            'customer_phone' => '081200000002',
        ], $user->id);
        $booking->update(['status' => Booking::STATUS_CONFIRMED, 'payment_status' => Booking::PAYMENT_PAID]);

        $filters = ['from' => $checkIn->toDateString(), 'to' => $checkOut->toDateString()];

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', $filters))
            ->assertOk()
            ->assertSee('Laporan')
            ->assertViewHas('summary', fn (array $summary) => $summary['bookings'] === 1
                && $summary['revenue'] === (float) $booking->total_amount);

        $excel = $this->actingAs($this->admin)->get(route('admin.reports.export.excel', $filters));
        $excel->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $excel->headers->get('content-disposition'));

        $pdf = $this->actingAs($this->admin)->get(route('admin.reports.export.pdf', $filters));
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
    }

    public function test_amenity_dan_addon_bisa_dikelola(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.amenities.store'), ['name' => 'Bathtub', 'icon' => 'bi bi-bath'])
            ->assertRedirect(route('admin.amenities.index'));

        $this->actingAs($this->admin)
            ->post(route('admin.addons.store'), [
                'name' => 'Breakfast',
                'price' => 75000,
                'unit_type' => Addon::UNIT_PER_PERSON,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.addons.index'));

        $this->assertDatabaseHas('amenities', ['name' => 'Bathtub']);
        $this->assertDatabaseHas('addons', ['name' => 'Breakfast', 'unit_type' => Addon::UNIT_PER_PERSON]);
        $this->assertGreaterThan(0, Amenity::count());
    }
}
