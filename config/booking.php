<?php

/**
 * Konfigurasi aturan bisnis yang bisa diubah tanpa deploy (D-02).
 * Semua nilai bersumber dari .env; angka di sini hanya default lokal.
 * Sumber: docs/00-PANDUAN.md D-02, PRD-Backend.md §2.3-2.4, §6.3.
 */
return [
    // PB1 10% bila SERVICE_CHARGE_RATE 0.
    'tax_rate' => (float) env('TAX_RATE', 10),
    'service_charge_rate' => (float) env('SERVICE_CHARGE_RATE', 0),

    // Batas waktu bayar booking pending_payment (PRD.md §2.3.4).
    'payment_expiry_hours' => (int) env('BOOKING_PAYMENT_EXPIRY_HOURS', 2),

    // Reschedule paling lambat H-3 (PRD.md §2.3.5).
    'reschedule_min_hours' => (int) env('RESCHEDULE_MIN_HOURS', 72),

    // Payment gateway (PRD-Backend §6.1, §6.3). Kosong = gateway dinonaktifkan.
    'gateway' => env('PAYMENT_GATEWAY', 'midtrans'),
    'midtrans_server_key' => env('MIDTRANS_SERVER_KEY'),
    'midtrans_client_key' => env('MIDTRANS_CLIENT_KEY'),
    'midtrans_is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),

    // Key yang dipakai Midtrans untuk menandatangani notifikasi webhook.
    // Normalnya sama dengan server key. Isi MIDTRANS_SIGNATURE_KEY hanya bila
    // key penandatangan berbeda dari key pembuat transaksi (mis. key dirotasi);
    // beberapa key dipisah koma. Server key selalu ikut diuji.
    'midtrans_signature_keys' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('MIDTRANS_SIGNATURE_KEY', ''))
    ))),

    // URL publik endpoint webhook. Bila diisi, URL ini dikirim sebagai header
    // `X-Override-Notification` pada setiap transaksi Snap sehingga notifikasi
    // tidak bergantung pada setelan dashboard (mis. saat memakai ngrok).
    'midtrans_notification_url' => env('MIDTRANS_NOTIFICATION_URL'),

    // WhatsApp gateway (PRD.md §1, §2.4). Kosong = hanya dicatat ke log.
    'wa_gateway_url' => env('WA_GATEWAY_URL'),
    'wa_gateway_token' => env('WA_GATEWAY_TOKEN'),
];
