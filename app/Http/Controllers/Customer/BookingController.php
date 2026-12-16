<?php

namespace App\Http\Controllers\Customer;

use App\Exceptions\RoomUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\RoomType;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\PricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Checkout & pembuatan booking (route #13–#14).
 * Variabel view mengikuti docs/KONTRAK-DATA.md §5.
 */
class BookingController extends Controller
{
    /**
     * GET /booking/checkout — membaca pilihan dari session
     * (`selected_room_type`, tanggal, jumlah tamu) yang diisi halaman detail.
     */
    public function checkout(Request $request, PricingService $pricing, AvailabilityService $availability): View|RedirectResponse
    {
        $roomTypeId = $request->session()->get('selected_room_type') ?? $request->integer('room_type_id');
        $checkIn = $request->session()->get('check_in_date') ?? $request->input('check_in_date');
        $checkOut = $request->session()->get('check_out_date') ?? $request->input('check_out_date');
        $rooms = max(1, (int) ($request->session()->get('rooms') ?? $request->input('rooms', 1)));
        $adults = max(1, (int) ($request->session()->get('adults') ?? $request->input('adults', 1)));
        $children = max(0, (int) ($request->session()->get('children') ?? $request->input('children', 0)));
        $scheme = (string) ($request->session()->get('payment_scheme') ?? Booking::SCHEME_FULL);

        if ($roomTypeId === null || $checkIn === null || $checkOut === null) {
            return redirect()
                ->route('rooms.index')
                ->with('error', 'Pilih tipe kamar dan tanggal menginap terlebih dahulu.');
        }

        $roomType = RoomType::with(['amenities', 'images', 'seasonalPrices'])->findOrFail($roomTypeId);

        abort_unless($roomType->is_active, 404);

        // Jangan biarkan checkout berjalan untuk tanggal/kapasitas yang mustahil
        // atau saat kuota sudah habis (kamar penuh tidak bisa dipesan).
        if (! $availability->isDateRangeValid($checkIn, $checkOut)) {
            return redirect()
                ->route('rooms.show', ['roomType' => $roomType->slug])
                ->with('error', 'Tanggal menginap tidak valid. Pilih tanggal check-in dan check-out yang benar.');
        }

        $allRoomsStatus = $availability->getRoomsWithAvailabilityStatus($roomType->id, $checkIn, $checkOut);
        $availableRooms = $allRoomsStatus->where('is_selectable', true)->values();

        $availableUnits = min(
            $availableRooms->count(),
            $availability->checkAvailability($roomType->id, $checkIn, $checkOut)
        );

        if ($availableUnits < $rooms) {
            return redirect()
                ->route('rooms.show', ['roomType' => $roomType->slug] + [
                    'check_in_date' => $checkIn,
                    'check_out_date' => $checkOut,
                    'rooms' => $rooms,
                ])
                ->with('error', $availableUnits === 0
                    ? 'Kamar untuk tanggal tersebut sudah habis. Silakan pilih tanggal lain.'
                    : 'Kamar untuk tanggal tersebut hanya tersisa '.$availableUnits.' unit. Kurangi jumlah kamar.');
        }

        $priceBreakdown = $pricing->calculateBookingTotal(
            roomType: $roomType,
            checkIn: $checkIn,
            checkOut: $checkOut,
            rooms: $rooms,
            paymentScheme: $scheme,
            adults: $adults,
        );

        // Draft (belum tersimpan) agar view bisa menampilkan ringkasan awal.
        $booking = new Booking([
            'user_id' => $request->user()->id,
            'customer_name' => $request->user()->name,
            'customer_email' => $request->user()->email,
            'customer_phone' => $request->user()->phone,
            'check_in_date' => $checkIn,
            'check_out_date' => $checkOut,
            'total_nights' => count($priceBreakdown->nights),
            'adults' => $adults,
            'children' => $children,
            'payment_scheme' => $scheme,
        ]);

        $requestedRoomIds = array_values(array_unique(array_filter(array_map(
            'intval',
            (array) old('room_ids', $request->input('room_ids', []))
        ))));
        $validRoomIds = $availableRooms->pluck('id')->all();
        $selectedRoomIds = array_values(array_intersect($requestedRoomIds, $validRoomIds));

        if (count($selectedRoomIds) < $rooms) {
            foreach ($validRoomIds as $candidateId) {
                if (! in_array($candidateId, $selectedRoomIds, true)) {
                    $selectedRoomIds[] = $candidateId;
                }
                if (count($selectedRoomIds) >= $rooms) {
                    break;
                }
            }
        }
        $selectedRoomIds = array_slice($selectedRoomIds, 0, $rooms);

        return view('landing.booking.checkout', [
            'booking' => $booking,
            'roomType' => $roomType,
            'priceBreakdown' => $priceBreakdown,
            'availableUnits' => $availableUnits,
            'availableRooms' => $allRoomsStatus,
            'selectedRoomIds' => $selectedRoomIds,
            'addons' => Addon::where('is_active', true)->orderBy('name')->get(),
            'filters' => [
                'check_in_date' => $checkIn,
                'check_out_date' => $checkOut,
                'rooms' => $rooms,
                'adults' => $adults,
                'children' => $children,
            ],
        ]);
    }

    /**
     * POST /booking — membuat booking lalu diarahkan ke halaman pembayaran.
     */
    public function store(StoreBookingRequest $request, BookingService $bookings): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();

        // Tanpa centang "pesan untuk orang lain", data pemesan = profil akun.
        if (! ($data['book_for_other'] ?? false)) {
            $data['customer_name'] = $user->name;
            $data['customer_email'] = $user->email;
            $data['customer_phone'] = $user->phone ?: ($data['customer_phone'] ?? '');
        }

        try {
            $booking = $bookings->createBooking($data, $user->id);
        } catch (RoomUnavailableException $e) {
            // Race condition: kamar terambil request lain (PRD-Frontend §4.4 state).
            return back()->withInput()->with('error', 'Kamar baru saja dipesan, silakan pilih ulang.');
        } catch (InvalidArgumentException $e) {
            // Voucher/add-on/kamar tidak valid.
            $field = str_contains(strtolower($e->getMessage()), 'voucher') ? 'voucher_code' : 'room_ids';

            return back()
                ->withInput()
                ->with('error', $e->getMessage())
                ->withErrors([$field => $e->getMessage()]);
        }

        // Bersihkan pilihan session setelah booking tersimpan.
        $request->session()->forget([
            'selected_room_type', 'check_in_date', 'check_out_date',
            'rooms', 'adults', 'children', 'payment_scheme',
        ]);

        return redirect()
            ->route('payment.show', $booking->booking_code)
            ->with('success', 'Pesanan berhasil dibuat. Selesaikan pembayaran sebelum batas waktu.');
    }
}
