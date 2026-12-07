<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Validasi voucher untuk form promo checkout (route #52).
 * Response mengikuti docs/KONTRAK-DATA.md §9.2 — selalu 200 OK.
 */
class VoucherController extends Controller
{
    public function validate(Request $request, PricingService $pricing): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ]);

        $voucher = Voucher::where('code', strtoupper(trim($data['code'])))->first();

        if ($voucher === null) {
            return response()->json([
                'valid' => false,
                'discount' => 0,
                'message' => 'Kode voucher tidak ditemukan.',
            ]);
        }

        try {
            $discount = $pricing->applyVoucher($voucher, (float) $data['subtotal']);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'valid' => false,
                'discount' => 0,
                'message' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'valid' => true,
            'type' => $voucher->type,
            'value' => (float) $voucher->value,
            'discount' => $discount,
            'message' => 'Voucher berhasil diterapkan',
        ]);
    }
}
