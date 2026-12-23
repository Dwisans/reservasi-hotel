@props(['status' => 'pending_payment'])

@php
    $isPanel = request()->is('dashboard', 'admin*', 'receptionist*', 'housekeeping*');

    // Panel staff memakai badge-soft-* bawaan Jampack; Landing tetap solid Bootstrap.
    $map = $isPanel ? [
        'pending_payment' => ['Menunggu Pembayaran', 'badge-soft-warning'],
        'waiting_verification' => ['Menunggu Verifikasi', 'badge-soft-indigo'],
        'confirmed' => ['Terkonfirmasi', 'badge-soft-success'],
        'checked_in' => ['Sedang Menginap', 'badge-soft-violet'],
        'checked_out' => ['Selesai', 'badge-soft-secondary'],
        'cancellation_requested' => ['Menunggu Pembatalan', 'badge-soft-warning'],
        'cancelled' => ['Dibatalkan', 'badge-soft-danger'],
        'expired' => ['Kedaluwarsa', 'badge-soft-dark'],
        'no_show' => ['Tidak Hadir (No-Show)', 'badge-soft-dark'],
        'approved' => ['Disetujui', 'badge-soft-success'],

        // Status kamar fisik.
        'available' => ['Tersedia', 'badge-soft-success'],
        'occupied' => ['Terisi', 'badge-soft-primary'],
        'dirty' => ['Kotor', 'badge-soft-warning'],
        'cleaning' => ['Dibersihkan', 'badge-soft-indigo'],
        'maintenance' => ['Perbaikan', 'badge-soft-danger'],

        // Status pembayaran & refund.
        'unpaid' => ['Belum Dibayar', 'badge-soft-secondary'],
        'dp_paid' => ['DP Terbayar', 'badge-soft-indigo'],
        'paid' => ['Lunas', 'badge-soft-success'],
        'refunded' => ['Dana Dikembalikan', 'badge-soft-dark'],
        'refund_pending' => ['Menunggu Refund', 'badge-soft-indigo'],
        'refund_available' => ['Bisa Ajukan Refund', 'badge-soft-warning'],
        'rejected' => ['Ditolak', 'badge-soft-danger'],
        'pending' => ['Menunggu', 'badge-soft-warning'],
        'success' => ['Berhasil', 'badge-soft-success'],
        'failed' => ['Gagal', 'badge-soft-danger'],
    ] : [
        'pending_payment' => ['Menunggu Pembayaran', 'bg-warning text-dark'],
        'waiting_verification' => ['Menunggu Verifikasi', 'bg-info text-dark'],
        'confirmed' => ['Terkonfirmasi', 'bg-success'],
        'checked_in' => ['Sedang Menginap', 'text-white'],
        'checked_out' => ['Selesai', 'bg-secondary'],
        'cancellation_requested' => ['Menunggu Pembatalan', 'bg-warning text-dark'],
        'cancelled' => ['Dibatalkan', 'bg-danger'],
        'expired' => ['Kedaluwarsa', 'bg-dark'],
        'no_show' => ['Tidak Hadir (No-Show)', 'bg-dark'],
        'approved' => ['Disetujui', 'bg-success'],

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
        'refunded' => ['Dana Dikembalikan', 'bg-dark'],
        'refund_pending' => ['Menunggu Refund', 'bg-info text-dark'],
        'refund_available' => ['Bisa Ajukan Refund', 'bg-warning text-dark'],
        'rejected' => ['Ditolak', 'bg-danger'],
        'pending' => ['Menunggu', 'bg-warning text-dark'],
        'success' => ['Berhasil', 'bg-success'],
        'failed' => ['Gagal', 'bg-danger'],
    ];

    [$label, $class] = $map[$status] ?? [$status, $isPanel ? 'badge-soft-secondary' : 'bg-secondary'];
    // checked_in di Landing memakai ungu solid (di panel pakai badge-soft-violet).
    $style = (! $isPanel && $status === 'checked_in') ? 'background-color:#6f42c1;' : null;
@endphp

<span {{ $attributes->merge(array_filter(['class' => 'badge '.$class, 'style' => $style])) }}>{{ $label }}</span>
