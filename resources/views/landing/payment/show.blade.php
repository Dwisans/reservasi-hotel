@extends('landing.layouts.app')

@section('content')
    @php
        $detail = $booking->details->first();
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
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                    <div>
                        <div class="subtitle s2 mb-2">Pembayaran</div>
                        <h1 class="mb-0">Kode Booking {{ $booking->booking_code }}</h1>
                    </div>
                    <span class="badge {{ $statusClass }} fs-14">{{ $statusLabel }}</span>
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
                                <div class="row g-3 fs-14">
                                    <div class="col-sm-6"><span class="text-muted d-block">Tipe kamar</span>
                                        <strong>{{ $detail?->roomType?->name ?? '-' }}</strong></div>
                                    <div class="col-sm-3"><span class="text-muted d-block">Check-in</span>
                                        <strong>{{ $booking->check_in_date->translatedFormat('d M Y') }}</strong></div>
                                    <div class="col-sm-3"><span class="text-muted d-block">Check-out</span>
                                        <strong>{{ $booking->check_out_date->translatedFormat('d M Y') }}</strong></div>
                                    <div class="col-sm-3"><span class="text-muted d-block">Malam</span>
                                        <strong>{{ $booking->total_nights }} malam</strong></div>
                                    <div class="col-sm-3"><span class="text-muted d-block">Tamu</span>
                                        <strong>{{ $booking->adults }} dewasa</strong></div>
                                    <div class="col-sm-6"><span class="text-muted d-block">Nama pemesan</span>
                                        <strong>{{ $booking->customer_name }}</strong></div>
                                </div>

                                <hr>

                                <div class="d-flex justify-content-between fs-14">
                                    <span>Total pesanan</span>
                                    <span>Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}</span>
                                </div>
                                <div class="d-flex justify-content-between fs-14">
                                    <span>Skema</span>
                                    <span>{{ $booking->payment_scheme === 'dp_50' ? 'DP 50%' : 'Lunas' }}</span>
                                </div>
                                <div class="d-flex justify-content-between border-top pt-2 mt-2">
                                    <span class="fw-600">Bayar sekarang</span>
                                    <span class="fw-bold fs-20 id-color">
                                        Rp {{ number_format($amountDue, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>

                            {{-- Metode pembayaran --}}
                            @if ($booking->status === 'pending_payment')
                                <div class="bg-white rounded-1 p-4 shadow-soft">
                                    <h5 class="mb-3">Metode Pembayaran</h5>

                                    <div class="alert alert-light border fs-14">
                                        <strong>Pembayaran otomatis (gateway)</strong> belum diaktifkan pada demo ini.
                                        Silakan gunakan transfer manual di bawah.
                                    </div>

                                    <h6 class="mb-2">Transfer Manual</h6>
                                    <p class="fs-14 text-muted">
                                        Transfer sesuai nominal <strong>Rp {{ number_format($amountDue, 0, ',', '.') }}</strong>
                                        ke rekening hotel, lalu unggah bukti di bawah.
                                    </p>

                                    <form action="{{ route('payment.upload', $booking->booking_code) }}" method="POST"
                                        enctype="multipart/form-data">
                                        @csrf
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label for="sender_name" class="fw-600 fs-14 mb-1 d-block">Nama pengirim</label>
                                                <input type="text" id="sender_name" name="sender_name"
                                                    class="form-control @error('sender_name') is-invalid @enderror"
                                                    value="{{ old('sender_name', $booking->customer_name) }}" required>
                                                @error('sender_name')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <div class="col-md-6">
                                                <label for="sender_bank" class="fw-600 fs-14 mb-1 d-block">Bank asal</label>
                                                <input type="text" id="sender_bank" name="sender_bank"
                                                    class="form-control @error('sender_bank') is-invalid @enderror"
                                                    value="{{ old('sender_bank') }}" required>
                                                @error('sender_bank')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <div class="col-12">
                                                <label for="proof_file" class="fw-600 fs-14 mb-1 d-block">Bukti transfer
                                                    (JPG/PNG/PDF, maks 5 MB)</label>
                                                <input type="file" id="proof_file" name="proof_file"
                                                    class="form-control @error('proof_file') is-invalid @enderror"
                                                    accept=".jpg,.jpeg,.png,.pdf" required>
                                                @error('proof_file')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <button type="submit" class="btn-main fx-slide w-100 mt-3">
                                            <span>Kirim Bukti</span>
                                        </button>
                                    </form>
                                </div>
                            @elseif ($booking->status === 'waiting_verification')
                                <div class="alert alert-info">
                                    Bukti pembayaran sudah diterima dan sedang diverifikasi staf. Anda akan menerima
                                    notifikasi setelah pembayaran disetujui.
                                </div>
                            @else
                                <div class="alert alert-success">
                                    Pembayaran berhasil. E-Voucher akan dikirim ke email Anda.
                                    <a href="{{ route('payment.success', $booking->booking_code) }}" class="fw-600">Lihat status</a>.
                                </div>
                            @endif
                        </div>

                        <div class="col-lg-5">
                            <div class="position-sticky" style="top: 110px;">
                                <div class="bg-white rounded-1 p-4 shadow-soft">
                                    <h6 class="text-muted mb-2">Sisa waktu pembayaran</h6>

                                    @if ($booking->status === 'pending_payment' && $expiresAt !== null)
                                        <x-countdown :expires-at="$expiresAt" />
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
                                        <h6 class="mb-2">Status pembayaran terakhir</h6>
                                        <div class="d-flex justify-content-between">
                                            <span>Metode</span>
                                            <span class="fw-600">{{ strtoupper($payment->payment_method) }}</span>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span>Nominal</span>
                                            <span class="fw-600">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</span>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span>Status</span>
                                            <span class="fw-600">{{ ucfirst($payment->status) }}</span>
                                        </div>
                                    </div>
                                @endif

                                <div class="alert alert-light border fs-13 mt-3 mb-0">
                                    Simpan kode booking <strong>{{ $booking->booking_code }}</strong> untuk melihat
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
