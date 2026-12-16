@extends('landing.layouts.app')

@section('title', 'Pesanan Diterima — The Manuk')

@section('content')
    @php
        $detail = $booking->details->first();
        $roomType = $detail?->roomType;
        $hotelFolders = ['standard-room', 'deluxe-room', 'family-room', 'suite-room'];
        $slug = in_array($roomType?->slug, $hotelFolders, true) ? $roomType->slug : 'deluxe-room';
        $thumbUrl = asset("landing/images/hotel/{$slug}/kamar-1-utama.webp");
        $isConfirmed = in_array($booking->status, ['confirmed', 'checked_in', 'checked_out'], true);
    @endphp

    <main>
        <section class="relative pt-100 pb-50">
            <div class="gradient-edge-bottom color op-3"></div>

            <div class="container relative z-2">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="bg-white rounded-1 p-4 p-md-5 shadow-soft text-center">
                            <span class="circle bg-success bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3"
                                style="width: 78px; height: 78px;">
                                <i class="icofont-check-circled fs-40 text-success"></i>
                            </span>
                            <h1 class="mb-2">{{ $isConfirmed ? 'Pembayaran Berhasil' : 'Pesanan Diterima' }}</h1>
                            <p class="text-muted mb-4">
                                Kode booking
                                <strong class="text-dark font-monospace fs-18">{{ $booking->booking_code }}</strong>
                            </p>

                            <div class="text-start border rounded-1 p-3 p-md-4 fs-14 mb-4 bg-light">
                                <div class="row g-3 align-items-center">
                                    <div class="col-sm-4">
                                        <img src="{{ $thumbUrl }}" alt="{{ $roomType?->name ?? 'Kamar' }}"
                                            class="w-100 rounded-1" style="height: 110px; object-fit: cover;">
                                    </div>
                                    <div class="col-sm-8">
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="text-muted">Tipe kamar</span>
                                            <span class="fw-bold text-dark">{{ $roomType?->name ?? '-' }}</span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="text-muted">Tanggal</span>
                                            <span class="fw-600">
                                                {{ $booking->check_in_date->translatedFormat('d M Y') }} –
                                                {{ $booking->check_out_date->translatedFormat('d M Y') }}
                                            </span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="text-muted">Tamu</span>
                                            <span class="fw-600">{{ $booking->adults }} dewasa</span>
                                        </div>
                                        <div class="d-flex justify-content-between border-top pt-2">
                                            <span class="text-muted fw-600">Total</span>
                                            <span class="fw-bold fs-18 id-color">
                                                Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <p class="fs-14 text-muted">
                                @if ($isConfirmed)
                                    Invoice resmi telah dikirim ke email
                                    <strong>{{ $booking->customer_email }}</strong> serta WhatsApp
                                    <strong>{{ $booking->customer_phone }}</strong>.
                                @else
                                    Kami akan mengirim notifikasi setelah pembayaran diverifikasi staf.
                                @endif
                            </p>

                            <div class="d-flex flex-wrap gap-2 justify-content-center mt-4">
                                @if ($isConfirmed && Route::has('my.bookings.invoice'))
                                    <a href="{{ route('my.bookings.invoice', $booking->booking_code) }}"
                                        class="btn-main fx-slide"><span>Unduh Invoice</span></a>
                                @endif

                                @if (Route::has('my.bookings.show'))
                                    <a href="{{ route('my.bookings.show', $booking->booking_code) }}"
                                        class="btn-main btn-line fx-slide"><span>Lihat Reservasi</span></a>
                                @else
                                    <a href="{{ route('payment.show', $booking->booking_code) }}"
                                        class="btn-main btn-line fx-slide"><span>Lihat Status Pembayaran</span></a>
                                @endif

                                <a href="{{ route('home') }}" class="btn-main btn-line fx-slide"><span>Beranda</span></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
@endsection
