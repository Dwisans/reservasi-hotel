@extends('landing.layouts.app')

@section('title', 'Pembayaran ' . $booking->booking_code . ' — The Manuk')

@section('content')
    @php
        $detail = $booking->details->first();
        $roomType = $detail?->roomType;
        $hotelFolders = ['standard-room', 'deluxe-room', 'family-room', 'suite-room'];
        $slug = in_array($roomType?->slug, $hotelFolders, true) ? $roomType->slug : 'deluxe-room';
        $thumbUrl = asset("landing/images/hotel/{$slug}/kamar-1-utama.webp");

        $statusLabels = [
            'pending_payment' => ['Menunggu Pembayaran', 'bg-warning text-dark'],
            'waiting_verification' => ['Menunggu Verifikasi', 'bg-info text-dark'],
            'confirmed' => ['Terkonfirmasi', 'bg-success'],
            'checked_in' => ['Sedang Menginap', 'bg-primary'],
            'checked_out' => ['Selesai', 'bg-secondary'],
            'cancelled' => ['Dibatalkan', 'bg-danger'],
            'expired' => ['Kedaluwarsa', 'bg-dark'],
        ];
        [$statusLabel, $statusClass] = $statusLabels[$booking->status] ?? [$booking->status, 'bg-secondary'];
        $isExpired = $booking->status === 'expired'
            || ($booking->status === 'pending_payment' && $expiresAt !== null && $expiresAt->isPast());
        $amountDue = $booking->payment_scheme === 'dp_50'
            ? (float) $booking->dp_amount
            : (float) $booking->total_amount;
    @endphp

    <main>
        <section class="relative pt-100 pb-50">
            <div class="gradient-edge-bottom color op-3"></div>

            <div class="container relative z-2">
                @if (session('success'))
                    <div class="alert alert-success fs-14">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger fs-14">{{ session('error') }}</div>
                @endif

                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <div>
                        <div class="subtitle s2 mb-2">Pembayaran</div>
                        <h1 class="mb-0">Kode Booking <span class="font-monospace id-color">{{ $booking->booking_code }}</span></h1>
                    </div>
                    <span class="badge {{ $statusClass }} fs-14 px-3 py-2">{{ $statusLabel }}</span>
                </div>

                {{-- Indikator langkah --}}
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <span class="hn-step-pill is-done"><i class="icofont-check-circled"></i>1. Pilih Kamar</span>
                    <span class="hn-step-pill is-done"><i class="icofont-check-circled"></i>2. Data &amp; Layanan</span>
                    <span class="hn-step-pill is-current"><i class="icofont-credit-card"></i>3. Pembayaran</span>
                    <span class="hn-step-pill"><i class="icofont-file-document"></i>4. Invoice</span>
                </div>

                @if ($isExpired)
                    {{-- State kedaluwarsa: kuota sudah dilepas scheduler. --}}
                    <x-empty-state title="Waktu pembayaran habis"
                        message="Booking ini sudah kedaluwarsa dan kamar dilepas kembali. Silakan buat pesanan baru.">
                        <a href="{{ route('rooms.index') }}" class="btn-main fx-slide"><span>Pesan Ulang</span></a>
                    </x-empty-state>
                @else
                    <div class="row g-4">
                        <div class="col-lg-7">
                            {{-- Ringkasan pesanan --}}
                            <div class="bg-white rounded-1 p-4 shadow-soft mb-4">
                                <h5 class="mb-3">Ringkasan Pesanan</h5>
                                <div class="row g-3 align-items-center mb-3">
                                    <div class="col-sm-4">
                                        <img src="{{ $thumbUrl }}" alt="{{ $roomType?->name ?? 'Kamar' }}"
                                            class="w-100 rounded-1" style="height: 115px; object-fit: cover;">
                                    </div>
                                    <div class="col-sm-8">
                                        <div class="row g-2 fs-14">
                                            <div class="col-12">
                                                <span class="text-muted d-block fs-12">Tipe kamar</span>
                                                <strong class="fs-16 text-dark">{{ $roomType?->name ?? '-' }}</strong>
                                            </div>
                                            <div class="col-6">
                                                <span class="text-muted d-block fs-12">Check-in</span>
                                                <strong>{{ $booking->check_in_date->translatedFormat('d M Y') }}</strong>
                                            </div>
                                            <div class="col-6">
                                                <span class="text-muted d-block fs-12">Check-out</span>
                                                <strong>{{ $booking->check_out_date->translatedFormat('d M Y') }}</strong>
                                            </div>
                                            <div class="col-6">
                                                <span class="text-muted d-block fs-12">Durasi &amp; Tamu</span>
                                                <strong>{{ $booking->total_nights }} malam · {{ $booking->adults }} dewasa</strong>
                                            </div>
                                            <div class="col-6">
                                                <span class="text-muted d-block fs-12">Pemesan</span>
                                                <strong>{{ $booking->customer_name }}</strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="border-top pt-3">
                                    <div class="d-flex justify-content-between fs-14 mb-1">
                                        <span class="text-muted">Subtotal kamar</span>
                                        <span class="fw-600">Rp {{ number_format((float) $booking->subtotal, 0, ',', '.') }}</span>
                                    </div>
                                    @if ($booking->addons->isNotEmpty() || (float) $booking->addon_total > 0)
                                        <div class="mt-2 mb-2 p-2 bg-light rounded-1">
                                            <div class="fs-13 fw-600 text-dark mb-1">Layanan Tambahan (Add-on)</div>
                                            @foreach ($booking->addons as $bookingAddon)
                                                <div class="d-flex justify-content-between fs-13 text-muted">
                                                    <span>{{ $bookingAddon->addon?->name ?? 'Layanan Tambahan' }} &times; {{ $bookingAddon->quantity }}</span>
                                                    <span>Rp {{ number_format((float) $bookingAddon->total_price, 0, ',', '.') }}</span>
                                                </div>
                                            @endforeach
                                            <div class="d-flex justify-content-between fs-14 border-top mt-1 pt-1">
                                                <span class="text-muted">Total add-on</span>
                                                <span class="fw-600">Rp {{ number_format((float) $booking->addon_total, 0, ',', '.') }}</span>
                                            </div>
                                        </div>
                                    @endif
                                    @if ((float) $booking->discount_amount > 0)
                                        <div class="d-flex justify-content-between fs-14 text-success mb-1">
                                            <span>Diskon voucher</span>
                                            <span>&minus; Rp {{ number_format((float) $booking->discount_amount, 0, ',', '.') }}</span>
                                        </div>
                                    @endif
                                    <div class="d-flex justify-content-between fs-14 mb-1">
                                        <span class="text-muted">Pajak &amp; layanan</span>
                                        <span class="fw-600">Rp {{ number_format((float) $booking->tax_amount, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between fs-14 mb-1 border-top pt-2 mt-2">
                                        <span class="text-muted">Total pesanan</span>
                                        <span class="fw-600">Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between fs-14 mb-2">
                                        <span class="text-muted">Skema pembayaran</span>
                                        <span class="fw-600">{{ $booking->payment_scheme === 'dp_50' ? 'DP 50%' : 'Lunas' }}</span>
                                    </div>
                                    @if ($booking->payment_scheme === 'dp_50')
                                        <div class="d-flex justify-content-between fs-13 text-muted mb-2">
                                            <span>Sisa pelunasan saat check-in</span>
                                            <span>Rp {{ number_format(max(0, (float) $booking->total_amount - $amountDue), 0, ',', '.') }}</span>
                                        </div>
                                    @endif
                                    <div class="d-flex justify-content-between align-items-center border-top pt-3">
                                        <span class="fw-600 text-dark">Bayar sekarang</span>
                                        <span class="fw-bold fs-24 id-color">
                                            Rp {{ number_format($amountDue, 0, ',', '.') }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            {{-- Metode pembayaran --}}
                            @if ($booking->status === 'pending_payment')
                                <div class="bg-white rounded-1 p-4 shadow-soft">
                                    <h5 class="mb-3"><i class="icofont-credit-card me-2 id-color"></i>Pembayaran Online</h5>

                                    @if ($gatewayError)
                                        <div class="alert alert-danger border fs-14 mb-0">
                                            <strong>Gateway belum dikonfigurasi.</strong><br>
                                            {{ $gatewayError }}<br>
                                            Hubungi administrator untuk mengaktifkan pembayaran online.
                                        </div>
                                    @elseif ($gatewayData && ($gatewayData->token || $gatewayData->redirect_url))
                                        <div class="bg-light rounded-1 p-3 mb-3 fs-14">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="text-muted">Nominal yang harus dibayar</span>
                                                <strong class="text-dark fs-18">Rp {{ number_format($amountDue, 0, ',', '.') }}</strong>
                                            </div>
                                            <div class="fs-13 text-muted mt-1">
                                                Mendukung Virtual Account, QRIS, dan E-Wallet melalui gateway pembayaran resmi.
                                            </div>
                                        </div>
                                        <div id="snap-feedback" class="alert alert-info fs-13 mb-3 d-none"></div>
                                        <button type="button" id="btn-pay-snap" class="btn-main fx-slide w-100">
                                            <span>Bayar Sekarang</span>
                                        </button>
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                                            <p class="fs-13 text-muted mb-0">
                                                Pembayaran muncul langsung di halaman ini tanpa membuka tab baru.
                                            </p>
                                            @if ($gatewayData->redirect_url)
                                                <a href="{{ $gatewayData->redirect_url }}" class="fs-12 text-muted text-decoration-underline">
                                                    Buka tautan langsung
                                                </a>
                                            @endif
                                        </div>
                                    @else
                                        <div class="alert alert-info border fs-14 mb-0">
                                            Transaksi pembayaran sedang diproses. Silakan tunggu atau muat ulang halaman.
                                        </div>
                                    @endif
                                </div>
                            @elseif ($booking->status === 'waiting_verification')
                                <div class="alert alert-info fs-14">
                                    Bukti pembayaran sudah diterima dan sedang diverifikasi staf. Anda akan menerima
                                    notifikasi setelah pembayaran disetujui.
                                </div>
                            @elseif ($booking->status === 'cancellation_requested')
                                <div class="alert alert-warning fs-14">
                                    Pengajuan pembatalan untuk pesanan ini sedang menunggu konfirmasi resepsionis.
                                </div>
                            @elseif ($booking->status === 'cancelled')
                                <div class="alert alert-danger fs-14">
                                    Pesanan ini telah dibatalkan.
                                </div>
                            @else
                                <div class="alert alert-success fs-14">
                                    Pembayaran berhasil. Invoice resmi siap diunduh di halaman reservasi.
                                    <a href="{{ route('payment.success', $booking->booking_code) }}" class="fw-600">Lihat status</a>.
                                </div>
                            @endif
                        </div>

                        <div class="col-lg-5">
                            <div class="position-sticky" style="top: 100px;">
                                <div class="bg-white rounded-1 p-4 shadow-soft">
                                    <h6 class="text-muted mb-2">
                                        <i class="icofont-clock-time me-1 id-color"></i>Sisa waktu pembayaran
                                    </h6>

                                    @if ($booking->status === 'pending_payment' && $expiresAt !== null)
                                        <div class="my-2">
                                            <x-countdown :expires-at="$expiresAt" />
                                        </div>
                                        <p class="fs-13 text-muted mt-2 mb-0">
                                            Selesaikan pembayaran sebelum <strong>{{ $expiresAt->translatedFormat('d M Y, H:i') }}</strong>
                                            WIB agar kuota kamar tidak dilepas.
                                        </p>
                                    @else
                                        <p class="fs-14 text-muted mb-0">Tidak ada batas pembayaran aktif.</p>
                                    @endif
                                </div>

                                @if ($payment !== null)
                                    <div class="bg-white rounded-1 p-4 shadow-soft mt-3 fs-14">
                                        <h6 class="mb-3">Status pembayaran terakhir</h6>
                                        <div class="d-flex justify-content-between mb-1">
                                            <span class="text-muted">Metode</span>
                                            <span class="fw-600">{{ strtoupper($payment->payment_method) }}</span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-1">
                                            <span class="text-muted">Nominal</span>
                                            <span class="fw-600">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</span>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span class="text-muted">Status</span>
                                            <x-status-badge :status="$payment->status" />
                                        </div>
                                    </div>
                                @endif

                                <div class="alert alert-light border fs-13 mt-3 mb-0">
                                    <i class="icofont-info-circle me-1 id-color"></i>
                                    Simpan kode booking <strong class="font-monospace">{{ $booking->booking_code }}</strong> untuk melihat
                                    reservasi Anda nanti.
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </main>
@endsection

@if ($booking->status === 'pending_payment' && $gatewayData && ($gatewayData->token || $gatewayData->redirect_url))
    @push('scripts')
        @if (filled(config('booking.midtrans_client_key')))
            <script src="{{ config('booking.midtrans_is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
                data-client-key="{{ config('booking.midtrans_client_key') }}"></script>
        @endif
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var payBtn = document.getElementById('btn-pay-snap');
                var feedbackEl = document.getElementById('snap-feedback');
                if (!payBtn) return;

                var snapToken = @json($gatewayData->token ?? null);
                var redirectUrl = @json($gatewayData->redirect_url ?? null);
                var successUrl = @json(route('payment.success', $booking->booking_code));

                function showFeedback(message, typeClass) {
                    if (!feedbackEl) return;
                    feedbackEl.className = 'alert fs-13 mb-3 ' + typeClass;
                    feedbackEl.textContent = message;
                }

                payBtn.addEventListener('click', function () {
                    if (snapToken && window.snap && typeof window.snap.pay === 'function') {
                        window.snap.pay(snapToken, {
                            onSuccess: function () {
                                window.location.href = successUrl;
                            },
                            onPending: function () {
                                showFeedback('Transaksi sedang menunggu penyelesaian pembayaran. Memperbarui status...', 'alert-info');
                                window.location.reload();
                            },
                            onError: function () {
                                showFeedback('Pembayaran tidak dapat diselesaikan. Silakan coba lagi.', 'alert-danger');
                            },
                            onClose: function () {
                                showFeedback('Jendela pembayaran ditutup. Klik "Bayar Sekarang" kapan saja untuk melanjutkan.', 'alert-warning');
                            }
                        });
                    } else if (redirectUrl) {
                        window.location.href = redirectUrl;
                    }
                });
            });
        </script>
    @endpush
@endif
