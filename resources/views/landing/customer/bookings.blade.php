@extends('landing.layouts.app')

@section('content')
    @php
        $filters = [
            '' => 'Semua',
            'pending_payment' => 'Menunggu Pembayaran',
            'waiting_verification' => 'Menunggu Verifikasi',
            'confirmed' => 'Terkonfirmasi',
            'checked_in' => 'Sedang Menginap',
            'checked_out' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            'expired' => 'Kedaluwarsa',
        ];
    @endphp

    <main>
        <section class="relative pt-100 pb-50">
            <div class="gradient-edge-bottom color op-3"></div>

            <div class="container relative z-2">
                <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
                    <div>
                        <div class="subtitle s2 mb-2">Dasbor Tamu</div>
                        <h1 class="mb-0">Reservasi Saya</h1>
                    </div>
                    <a href="{{ route('rooms.index') }}" class="btn-main btn-line fx-slide">
                        <span>Pesan Kamar Baru</span>
                    </a>
                </div>

                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                {{-- Filter status (KONTRAK-DATA §6.1) --}}
                <div class="d-flex flex-wrap gap-2 mb-4">
                    @foreach ($filters as $value => $label)
                        <a href="{{ route('my.bookings.index', $value === '' ? [] : ['status' => $value]) }}"
                            class="btn-main {{ (string) $status === $value ? '' : 'btn-line' }} fx-slide py-1 px-3">
                            <span class="fs-13">{{ $label }}</span>
                        </a>
                    @endforeach
                </div>

                @if ($bookings->isEmpty())
                    <x-empty-state title="Belum ada reservasi"
                        message="Reservasi yang Anda buat akan muncul di sini.">
                        <a href="{{ route('rooms.index') }}" class="btn-main fx-slide"><span>Lihat Kamar</span></a>
                    </x-empty-state>
                @else
                    @foreach ($bookings as $booking)
                        @php($detail = $booking->details->first())
                        <div class="bg-white rounded-1 p-3 p-md-4 shadow-soft mb-3">
                            <div class="row g-3 align-items-center">
                                <div class="col-lg-5">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="fw-bold">{{ $booking->booking_code }}</span>
                                        <x-status-badge :status="$booking->status" />
                                    </div>
                                    <div class="fw-600">{{ $detail?->roomType?->name ?? 'Tipe kamar' }}</div>
                                    <div class="fs-14 text-muted">
                                        <i class="icofont-calendar me-1"></i>
                                        {{ $booking->check_in_date->translatedFormat('d M Y') }} –
                                        {{ $booking->check_out_date->translatedFormat('d M Y') }}
                                        ({{ $booking->total_nights }} malam)
                                    </div>
                                    <div class="fs-14 text-muted">
                                        {{ $booking->adults }} dewasa, {{ $booking->children }} anak
                                    </div>
                                </div>

                                <div class="col-lg-4">
                                    <div class="fs-13 text-muted">Total pesanan</div>
                                    <div class="fw-bold fs-20 id-color">
                                        Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}
                                    </div>
                                    @if ($booking->status === 'pending_payment' && $booking->expires_at !== null)
                                        <div class="fs-13 text-danger">
                                            Bayar sebelum {{ $booking->expires_at->translatedFormat('d M Y, H:i') }}
                                        </div>
                                    @endif
                                </div>

                                <div class="col-lg-3 text-lg-end">
                                    <a href="{{ route('my.bookings.show', $booking->booking_code) }}"
                                        class="btn-main fx-slide w-100 w-lg-auto"><span>Detail</span></a>
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <div class="mt-4">
                        {{ $bookings->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </section>
    </main>
@endsection
