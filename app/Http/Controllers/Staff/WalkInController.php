<?php

namespace App\Http\Controllers\Staff;

use App\Exceptions\RoomUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\WalkInBookingRequest;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Room;
use App\Models\RoomType;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Walk-in booking oleh resepsionis (route #31–#32, PRD-Frontend.md §5.3).
 * Tamu tanpa akun langsung menempati kamar fisik.
 */
class WalkInController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function create(Request $request): View
    {
        $today = Carbon::today()->toDateString();
        $defaultOut = Carbon::tomorrow()->toDateString();
        $requestedOut = (string) $request->input('check_out_date', $defaultOut);

        return view('admin.receptionist.walk-in', [
            'roomTypes' => RoomType::where('is_active', true)->orderBy('name')->get(),
            'rooms' => Room::with('roomType')
                ->where('status', Room::STATUS_AVAILABLE)
                ->orderBy('floor')
                ->orderBy('room_number')
                ->get(),
            'addons' => Addon::where('is_active', true)->orderBy('name')->get(),
            'prefill' => [
                'check_in_date' => $today,
                'check_out_date' => $requestedOut > $today ? $requestedOut : $defaultOut,
                'room_id' => $request->input('room_id'),
                'room_type_id' => $request->input('room_type_id'),
            ],
        ]);
    }

    public function store(WalkInBookingRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['rooms'] = 1;

        try {
            $booking = DB::transaction(function () use ($data) {
                $booking = $this->bookings->createWalkInBooking($data);

                // Walk-in membayar di meja; catat sebagai pembayaran manual sukses.
                $amount = (float) ($booking->payment_scheme === Booking::SCHEME_DP
                    ? $booking->dp_amount
                    : $booking->total_amount);

                if ($amount > 0) {
                    $booking->payments()->create([
                        'payment_type' => Payment::TYPE_MANUAL,
                        'payment_method' => $data['payment_method'],
                        'amount' => $amount,
                        'status' => Payment::STATUS_SUCCESS,
                        'verified_by' => Auth::id(),
                        'verified_at' => now(),
                        'notes' => 'Pembayaran walk-in di resepsionis.',
                    ]);

                    $booking->update([
                        'payment_status' => $booking->payment_scheme === Booking::SCHEME_DP
                            ? Booking::PAYMENT_DP_PAID
                            : Booking::PAYMENT_PAID,
                    ]);
                }

                return $booking;
            });
        } catch (RoomUnavailableException|InvalidArgumentException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('staff.front-desk.index')
            ->with('success', 'Walk-in '.$booking->booking_code.' berhasil dibuat dan langsung check-in.');
    }
}
