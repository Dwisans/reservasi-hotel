@props(['status' => 'pending_payment'])

@php
    // Warna mengikuti PRD-Frontend §6 (KONTRAK-DATA §6.1).
    $map = [
        'pending_payment' => ['Menunggu Pembayaran', 'bg-warning text-dark'],
        'waiting_verification' => ['Menunggu Verifikasi', 'bg-info text-dark'],
        'confirmed' => ['Terkonfirmasi', 'bg-success'],
        'checked_in' => ['Sedang Menginap', 'text-white'],
        'checked_out' => ['Selesai', 'bg-secondary'],
        'cancelled' => ['Dibatalkan', 'bg-danger'],
        'expired' => ['Kedaluwarsa', 'bg-dark'],
    ];

    [$label, $class] = $map[$status] ?? [$status, 'bg-secondary'];
    // checked_in memakai ungu (tidak ada utility Bootstrap baku untuk ungu).
    $style = $status === 'checked_in' ? 'background-color:#6f42c1;' : null;
@endphp

<span {{ $attributes->merge(array_filter(['class' => 'badge '.$class, 'style' => $style])) }}>{{ $label }}</span>
