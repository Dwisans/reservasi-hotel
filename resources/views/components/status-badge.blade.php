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

        // Status kamar fisik (PRD-Frontend §6, KONTRAK-DATA §6.3).
        'available' => ['Tersedia', 'bg-success'],
        'occupied' => ['Terisi', 'bg-primary'],
        'dirty' => ['Kotor', 'bg-warning text-dark'],
        'cleaning' => ['Dibersihkan', 'bg-info text-dark'],
        'maintenance' => ['Perbaikan', 'bg-danger'],

        // Status pembayaran (KONTRAK-DATA §6.2, §6.4).
        'unpaid' => ['Belum Dibayar', 'bg-secondary'],
        'dp_paid' => ['DP Terbayar', 'bg-info text-dark'],
        'paid' => ['Lunas', 'bg-success'],
        'refunded' => ['Dikembalikan', 'bg-dark'],
        'rejected' => ['Ditolak', 'bg-danger'],
        'pending' => ['Menunggu', 'bg-warning text-dark'],
        'success' => ['Berhasil', 'bg-success'],
        'failed' => ['Gagal', 'bg-danger'],
    ];

    [$label, $class] = $map[$status] ?? [$status, 'bg-secondary'];
    // checked_in memakai ungu (tidak ada utility Bootstrap baku untuk ungu).
    $style = $status === 'checked_in' ? 'background-color:#6f42c1;' : null;
@endphp

<span {{ $attributes->merge(array_filter(['class' => 'badge '.$class, 'style' => $style])) }}>{{ $label }}</span>
