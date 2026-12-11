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

    // WhatsApp gateway (PRD.md §1, §2.4). Kosong = hanya dicatat ke log.
    'wa_gateway_url' => env('WA_GATEWAY_URL'),
    'wa_gateway_token' => env('WA_GATEWAY_TOKEN'),
];
