<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;

/**
 * Endpoint JSON ketersediaan untuk widget pencarian.
 * Kontrak request/response: docs/KONTRAK-DATA.md §9.1.
 */
class AvailabilityController extends Controller
{
    public function check(Request $request, AvailabilityService $availability)
    {
        $data = $request->validate([
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'check_in_date' => ['required', 'date_format:Y-m-d'],
            'check_out_date' => ['required', 'date_format:Y-m-d', 'after:check_in_date'],
        ]);

        $available = $availability->checkAvailability(
            $data['room_type_id'],
            $data['check_in_date'],
            $data['check_out_date']
        );

        return response()->json([
            // Query string selalu masuk sebagai string; kontrak §9.1 memakai integer.
            'room_type_id' => (int) $data['room_type_id'],
            'available' => $available,
            'is_available' => $available > 0,
        ]);
    }
}
