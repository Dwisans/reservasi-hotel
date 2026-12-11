<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Kirim pesan WhatsApp lewat gateway (Fonnte/Wablas). Bila gateway belum
 * dikonfigurasi, pesan hanya dicatat ke log agar alur tetap berjalan.
 */
class SendWhatsAppNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [30, 120];

    public function __construct(public string $phone, public string $message) {}

    public function handle(): void
    {
        if (blank($this->phone)) {
            return;
        }

        $url = (string) config('booking.wa_gateway_url');
        $token = (string) config('booking.wa_gateway_token');

        if ($url === '') {
            Log::info('WhatsApp (dry-run) ke '.$this->phone.': '.$this->message);

            return;
        }

        Http::withToken($token)
            ->asJson()
            ->post($url, [
                'target' => $this->phone,
                'message' => $this->message,
            ])
            ->throw();
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Gagal mengirim WhatsApp ke '.$this->phone.': '.$exception->getMessage());
    }
}
