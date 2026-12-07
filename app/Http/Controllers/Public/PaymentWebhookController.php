<?php

namespace App\Http\Controllers\Public;

use App\Exceptions\InvalidWebhookSignatureException;
use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Webhook payment gateway (route #53).
 * CSRF dikecualikan di bootstrap/app.php; autentikasi lewat signature key.
 */
class PaymentWebhookController extends Controller
{
    public function handle(Request $request, PaymentService $payments): JsonResponse
    {
        try {
            $payments->handleWebhook($request->all());
        } catch (InvalidWebhookSignatureException $e) {
            return response()->json(['message' => $e->getMessage()], 401);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['status' => 'ok']);
    }
}
