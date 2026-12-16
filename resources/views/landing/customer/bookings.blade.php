@extends('landing.layouts.app')

@section('title', 'Reservasi Saya — The Manuk')

@section('content')
    @php
        $filters = [
            '' => 'Semua',
            'pending_payment' => 'Menunggu Pembayaran',
            'waiting_verification' => 'Menunggu Verifikasi',
            'confirmed' => 'Terkonfirmasi',
            'checked_in' => 'Sedang Menginap',
            'checked_out' => 'Selesai',
            'cancellation_requested' => 'Menunggu Pembatalan',
            'cancelled' => 'Dibatalkan',
            'expired' => 'Kedaluwarsa',
        ];
        $hotelFolders = ['standard-room', 'deluxe-room', 'family-room', 'suite-room'];
    @endphp

    <main>
        <section class="relative pt-100 pb-50">
            <div class="gradient-edge-bottom color op-3"></div>

            <div class="container relative z-2">
                <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                    <div>
                        <div class="subtitle s2 mb-2">Dasbor Tamu</div>
                        <h1 class="mb-1">Reservasi Saya</h1>
                        <p class="text-muted fs-14 mb-0">Pantau status pesanan, unduh invoice, dan kelola jadwal menginap Anda.</p>
                    </div>
                    <a href="{{ route('rooms.index') }}" class="btn-main fx-slide">
                        <span>Pesan Kamar Baru</span>
                    </a>
                </div>

                @if (session('success'))
                    <div class="alert alert-success fs-14">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger fs-14">{{ session('error') }}</div>
                @endif

                {{-- Filter status (KONTRAK-DATA §6.1) --}}
                <div class="bg-white rounded-1 p-3 shadow-soft mb-4">
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($filters as $value => $label)
                            <a href="{{ route('my.bookings.index', $value === '' ? [] : ['status' => $value]) }}"
                                class="btn-main {{ (string) $status === $value ? '' : 'btn-line' }} fx-slide py-1 px-3">
                                <span class="fs-13">{{ $label }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                @if ($bookings->isEmpty())
                    <x-empty-state title="Belum ada reservasi"
                        message="Reservasi yang Anda buat akan muncul di sini.">
                        <a href="{{ route('rooms.index') }}" class="btn-main fx-slide"><span>Lihat Kamar</span></a>
                    </x-empty-state>
                @else
                    @foreach ($bookings as $booking)
                        @php
                            $detail = $booking->details->first();
                            $roomType = $detail?->roomType;
                            $slug = in_array($roomType?->slug, $hotelFolders, true) ? $roomType->slug : 'deluxe-room';
                            $primaryImg = $roomType?->relationLoaded('images')
                                ? ($roomType->images->firstWhere('is_primary', true) ?? $roomType->images->first())
                                : null;
                            $thumbUrl = $primaryImg
                                ? asset('storage/' . $primaryImg->image_path)
                                : asset("landing/images/hotel/{$slug}/kamar-1-utama.webp");
                        @endphp
                        <div class="bg-white rounded-1 p-3 p-md-4 shadow-soft mb-3">
                            <div class="row g-3 align-items-center">
                                <div class="col-md-3 col-lg-2">
                                    <img src="{{ $thumbUrl }}" alt="{{ $roomType?->name ?? 'Kamar' }}"
                                        class="w-100 rounded-1" style="height: 110px; object-fit: cover;">
                                </div>

                                <div class="col-md-5 col-lg-5">
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <span class="fw-bold text-dark font-monospace">{{ $booking->booking_code }}</span>
                                        <x-status-badge :status="$booking->status" />
                                        @php
                                            $paidSum = (float) $booking->payments->where('status', 'success')->sum('amount');
                                            if ($paidSum <= 0 && in_array($booking->payment_status, ['paid', 'refunded'], true)) {
                                                $paidSum = (float) $booking->total_amount;
                                            } elseif ($paidSum <= 0 && $booking->payment_status === 'dp_paid') {
                                                $paidSum = (float) $booking->dp_amount;
                                            }
                                        @endphp
                                        @if ($booking->cancellation?->refund_status === 'done' || $booking->payment_status === 'refunded')
                                            <x-status-badge status="refunded" />
                                        @elseif ($booking->cancellation?->refund_eligible && $booking->cancellation?->refund_status === 'pending')
                                            <x-status-badge status="refund_pending" />
                                        @elseif ($booking->status === 'cancelled' && $paidSum > 0)
                                            <x-status-badge status="refund_available" />
                                        @endif
                                    </div>
                                    @php
                                        $roomNums = $booking->details->map(fn ($d) => $d->room?->room_number)->filter()->values();
                                    @endphp
                                    <h5 class="mb-1">
                                        {{ $roomType?->name ?? 'Tipe kamar' }}
                                        @if ($roomNums->isNotEmpty())
                                            <span class="badge bg-light text-dark border fs-12 ms-1">Kamar {{ $roomNums->join(', ') }}</span>
                                        @endif
                                    </h5>
                                    <div class="fs-14 text-muted">
                                        <i class="icofont-calendar me-1 id-color"></i>
                                        {{ $booking->check_in_date->translatedFormat('d M Y') }} –
                                        {{ $booking->check_out_date->translatedFormat('d M Y') }}
                                        ({{ $booking->total_nights }} malam)
                                    </div>
                                    <div class="fs-13 text-muted mt-1">
                                        <i class="icofont-user me-1 id-color"></i>
                                        {{ $booking->adults }} dewasa, {{ $booking->children }} anak
                                    </div>
                                </div>

                                <div class="col-md-4 col-lg-3">
                                    @if ($booking->status === 'cancelled')
                                        <div class="fs-13 text-muted">Tagihan aktif</div>
                                        <div class="fw-bold fs-20 text-dark">Rp 0</div>
                                        @if ($paidSum > 0)
                                            <div class="fs-12 {{ $booking->cancellation?->refund_status === 'done' ? 'text-success' : 'text-info' }} mt-1">
                                                {{ $booking->cancellation?->refund_status === 'done' ? 'Dana dikembalikan:' : 'Terbayar (bisa refund):' }}
                                                Rp {{ number_format((float) ($booking->cancellation?->refund_amount ?: $paidSum), 0, ',', '.') }}
                                            </div>
                                        @endif
                                    @else
                                        <div class="fs-13 text-muted">Total pesanan</div>
                                        <div class="fw-bold fs-20 id-color">
                                            Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}
                                        </div>
                                        @if ((float) $booking->remaining_amount > 0)
                                            <div class="fs-12 text-danger mt-1">
                                                Sisa tagihan: Rp {{ number_format((float) $booking->remaining_amount, 0, ',', '.') }}
                                            </div>
                                        @endif
                                        @if ($booking->status === 'pending_payment' && $booking->expires_at !== null)
                                            <div class="fs-12 text-danger mt-1">
                                                <i class="icofont-clock-time me-1"></i>Bayar sebelum
                                                {{ $booking->expires_at->translatedFormat('d M Y, H:i') }}
                                            </div>
                                        @endif
                                    @endif
                                </div>

                                <div class="col-lg-2 text-lg-end">
                                    <a href="{{ route('my.bookings.show', $booking->booking_code) }}"
                                        class="btn-main fx-slide w-100"><span>Detail</span></a>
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
