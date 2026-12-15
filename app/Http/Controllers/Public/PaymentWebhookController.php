<?php

namespace App\Http\Controllers\Public;

use App\Exceptions\InvalidWebhookSignatureException;
use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Webhook payment gateway (route #53).
 * CSRF dikecualikan di bootstrap/app.php; autentikasi lewat signature key.
 *
 * Catatan: Midtrans menandai URL sebagai "gagal" bila respons bukan 2xx.
 * Karena itu notifikasi dengan signature valid selalu dibalas 200 — termasuk
 * untuk order yang tidak dikenal (mis. notifikasi uji dari dashboard).
 */
class PaymentWebhookController extends Controller
{
    public function handle(Request $request, PaymentService $payments): JsonResponse
    {
        // Mendukung validasi URL dari Midtrans (GET/HEAD) dan webhook nyata (POST).
        if ($request->isMethod('get') || $request->isMethod('head')) {
            return response()->json(['status' => 'webhook endpoint active']);
        }

        Log::info('Webhook gateway diterima', [
            'order_id' => $request->input('order_id'),
            'transaction_status' => $request->input('transaction_status'),
            'status_code' => $request->input('status_code'),
        ]);

        try {
            $payments->handleWebhook($request->all());
        } catch (InvalidWebhookSignatureException $e) {
            Log::warning('Webhook signature invalid: '.$e->getMessage());

            return response()->json(['message' => 'Unauthorized'], 401);
        } catch (InvalidArgumentException $e) {
            // Signature sudah valid; data tidak dapat diproses. Balas 200 agar
            // Midtrans tidak mengulang pengiriman yang sama tanpa henti.
            Log::error('Webhook argument error: '.$e->getMessage());

            return response()->json(['status' => 'ignored', 'message' => $e->getMessage()]);
        } catch (\Throwable $e) {
            // Kegagalan tak terduga: biarkan Midtrans mencoba lagi.
            Log::error('Webhook processing error: '.$e->getMessage());

            return response()->json(['message' => 'Internal Server Error'], 500);
        }

        return response()->json(['status' => 'ok']);
    }
}
