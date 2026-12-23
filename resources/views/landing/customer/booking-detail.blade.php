@extends('landing.layouts.app')

@section('title', 'Detail Reservasi ' . $booking->booking_code . ' — The Manuk')

@section('content')
    @php
        $detail = $booking->details->first();
        $roomType = $detail?->roomType;
        $hotelFolders = ['standard-room', 'deluxe-room', 'family-room', 'suite-room'];
        $slug = in_array($roomType?->slug, $hotelFolders, true) ? $roomType->slug : 'deluxe-room';
        $primaryImg = $roomType?->relationLoaded('images')
            ? ($roomType->images->firstWhere('is_primary', true) ?? $roomType->images->first())
            : null;
        $thumbUrl = $primaryImg
            ? $primaryImg->url()
            : asset("landing/images/hotel/{$slug}/kamar-1-utama.webp");
    @endphp

    <main>
        <section class="relative pt-100 pb-50">
            <div class="gradient-edge-bottom color op-3"></div>

            <div class="container relative z-2">
                <div class="row justify-content-center">
                    <div class="col-lg-9">
                        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
                            <div>
                                <div class="subtitle s2 mb-2">Dasbor Tamu</div>
                                <h1 class="mb-0">Detail Reservasi</h1>
                            </div>
                            <a href="{{ route('my.bookings.index') }}" class="btn-main btn-line fx-slide">
                                <span>&larr; Kembali ke Daftar</span>
                            </a>
                        </div>

                        @if (session('success'))
                            <div class="alert alert-success fs-14">{{ session('success') }}</div>
                        @endif
                        @if (session('error'))
                            <div class="alert alert-danger fs-14">{{ session('error') }}</div>
                        @endif
                        @if ($errors->any())
                            <div class="alert alert-danger fs-14">{{ $errors->first() }}</div>
                        @endif

                        {{-- Ringkasan booking --}}
                        <div class="bg-white rounded-1 p-4 shadow-soft mb-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 pb-3 mb-3 border-bottom">
                                <div>
                                    <div class="fs-13 text-muted">Kode Booking</div>
                                    <div class="fw-bold fs-24 id-color font-monospace">{{ $booking->booking_code }}</div>
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <x-status-badge :status="$booking->status" class="fs-13 px-3 py-2" />
                                    @if ($booking->cancellation?->refund_status === 'done' || $booking->payment_status === 'refunded')
                                        <x-status-badge status="refunded" class="fs-13 px-3 py-2" />
                                    @elseif ($booking->cancellation?->refund_eligible && $booking->cancellation?->refund_status === 'pending')
                                        <x-status-badge status="refund_pending" class="fs-13 px-3 py-2" />
                                    @elseif ($booking->status === 'cancelled' && ($totalPaid ?? 0) > 0)
                                        <x-status-badge status="refund_available" class="fs-13 px-3 py-2" />
                                    @else
                                        <x-status-badge :status="$booking->payment_status" class="fs-13 px-3 py-2" />
                                    @endif
                                </div>
                            </div>

                            <div class="row g-3 align-items-center mb-3">
                                <div class="col-md-4">
                                    <img src="{{ $thumbUrl }}" alt="{{ $roomType?->name ?? 'Kamar' }}"
                                        class="w-100 rounded-1" style="height: 150px; object-fit: cover;">
                                </div>
                                <div class="col-md-8">
                                    <div class="row g-3">
                                        <div class="col-sm-6">
                                            <div class="fs-13 text-muted">Tipe &amp; Nomor Kamar</div>
                                            <div class="fw-bold text-dark fs-16">{{ $roomType?->name ?? '-' }}</div>
                                            @php
                                                $chosenRoomNumbers = $booking->details->map(fn ($d) => $d->room?->room_number)->filter()->values();
                                            @endphp
                                            @if ($chosenRoomNumbers->isNotEmpty())
                                                <div class="fs-13 text-muted">
                                                    <i class="icofont-key me-1 id-color"></i>Nomor kamar:
                                                    <strong>{{ $chosenRoomNumbers->join(', ') }}</strong>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="fs-13 text-muted">Tanggal Menginap</div>
                                            <div class="fw-bold text-dark">
                                                {{ $booking->check_in_date->translatedFormat('d M Y') }} –
                                                {{ $booking->check_out_date->translatedFormat('d M Y') }}
                                            </div>
                                            <div class="fs-13 text-muted">{{ $booking->total_nights }} malam</div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="fs-13 text-muted">Tamu</div>
                                            <div class="fw-bold text-dark">{{ $booking->adults }} dewasa, {{ $booking->children }} anak</div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="fs-13 text-muted">
                                                {{ $booking->status === 'cancelled' ? 'Tagihan Aktif' : 'Skema & Total' }}
                                            </div>
                                            @if ($booking->status === 'cancelled')
                                                <div class="fw-bold text-dark fs-18">Rp 0</div>
                                                <div class="fs-12 text-muted">
                                                    Nilai pesanan awal: <s>Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}</s>
                                                </div>
                                                @if (($totalPaid ?? 0) > 0)
                                                    <div class="fs-13 text-muted mt-1">
                                                        Sudah dibayar: <strong class="text-dark">Rp {{ number_format((float) $totalPaid, 0, ',', '.') }}</strong>
                                                    </div>
                                                    @if ($booking->cancellation?->refund_status === 'done')
                                                        <div class="fs-13 text-success fw-600 mt-1">
                                                            Dana dikembalikan: Rp {{ number_format((float) ($refundedAmount ?: $totalPaid), 0, ',', '.') }}
                                                        </div>
                                                    @elseif ($booking->cancellation?->refund_status === 'pending' && filled($booking->cancellation?->refund_account_number))
                                                        <div class="fs-13 text-info fw-600 mt-1">
                                                            Menunggu transfer refund: Rp {{ number_format((float) ($booking->cancellation->refund_amount ?: $totalPaid), 0, ',', '.') }}
                                                        </div>
                                                    @else
                                                        <div class="fs-13 text-warning fw-600 mt-1">
                                                            Dapat diajukan refund: Rp {{ number_format((float) $totalPaid, 0, ',', '.') }}
                                                        </div>
                                                    @endif
                                                @endif
                                            @else
                                                <div class="fw-bold id-color fs-18">
                                                    Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}
                                                </div>
                                                <div class="fs-13 text-muted">
                                                    {{ $booking->payment_scheme === 'dp_50' ? 'DP 50%' : 'Bayar Lunas' }}
                                                    &middot; Sudah dibayar: <strong class="text-dark">Rp {{ number_format((float) ($netPaid ?? $totalPaid ?? 0), 0, ',', '.') }}</strong>
                                                </div>
                                                @if (($refundedAmount ?? 0) > 0)
                                                    <div class="fs-12 text-success fw-600 mt-1">
                                                        Selisih Rp {{ number_format((float) $refundedAmount, 0, ',', '.') }} sudah dikembalikan
                                                    </div>
                                                @endif
                                                @if ((float) $booking->remaining_amount > 0)
                                                    <div class="fs-13 text-danger fw-600 mt-1">
                                                        Sisa tagihan: Rp {{ number_format((float) $booking->remaining_amount, 0, ',', '.') }}
                                                    </div>
                                                @elseif (($overpaidAmount ?? 0) > 0)
                                                    <div class="fs-13 text-success fw-600 mt-1">
                                                        Kelebihan bayar: Rp {{ number_format((float) $overpaidAmount, 0, ',', '.') }}
                                                    </div>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-light rounded-1 p-3 fs-14">
                                <div class="fs-12 text-muted mb-1">Data Pemesan</div>
                                <div class="fw-bold text-dark">{{ $booking->customer_name }}</div>
                                <div class="text-muted">
                                    <i class="icofont-envelope me-1 id-color"></i>{{ $booking->customer_email }}
                                    <span class="mx-2">·</span>
                                    <i class="icofont-phone me-1 id-color"></i>{{ $booking->customer_phone }}
                                </div>
                            </div>
                        </div>

                        {{-- Timeline status --}}
                        @if ($booking->statusLogs->isNotEmpty())
                            <div class="bg-white rounded-1 p-4 shadow-soft mb-4">
                                <h5 class="mb-3"><i class="icofont-history me-2 id-color"></i>Timeline Status</h5>
                                <ul class="list-unstyled timeline mb-0">
                                    @foreach ($booking->statusLogs->sortBy('created_at') as $log)
                                        <li class="mb-3 pb-1">
                                            <div class="d-flex flex-wrap justify-content-between gap-1">
                                                <span class="fw-600 text-dark">{{ $log->new_status_label ?? ucfirst($log->new_status) }}</span>
                                                <span class="text-muted fs-13">{{ $log->created_at->translatedFormat('d M Y H:i') }}</span>
                                            </div>
                                            <div class="fs-13 text-muted">{{ $log->notes ?? '–' }}</div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($booking->status === 'cancellation_requested')
                            <div class="alert alert-warning fs-14 mb-4">
                                <strong><i class="icofont-clock-time me-1"></i>Pengajuan Pembatalan Menunggu Konfirmasi Resepsionis</strong>
                                @if ($booking->cancellation?->reason)
                                    <div class="mt-1">Alasan Anda: {{ $booking->cancellation->reason }}</div>
                                @endif
                                @if ($booking->cancellation?->refund_eligible)
                                    <div class="mt-1">
                                        Estimasi pengembalian dana: <strong>Rp {{ number_format((float) ($booking->cancellation->refund_amount ?: ($totalPaid ?? 0)), 0, ',', '.') }}</strong>
                                        @if (filled($booking->cancellation->refund_account_number))
                                            &middot; Rekening tujuan: {{ $booking->cancellation->refund_bank }} {{ $booking->cancellation->refund_account_number }} (a.n. {{ $booking->cancellation->refund_account_name }})
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @elseif ($booking->cancellation?->status === 'rejected')
                            <div class="alert alert-info fs-14 mb-4">
                                <strong><i class="icofont-info-circle me-1"></i>Pengajuan pembatalan sebelumnya ditolak resepsionis.</strong>
                                @if ($booking->cancellation->staff_note)
                                    <div class="mt-1">Catatan resepsionis: {{ $booking->cancellation->staff_note }}</div>
                                @endif
                            </div>
                        @elseif ($booking->cancellation && $booking->cancellation->refund_eligible)
                            <div class="alert {{ $booking->cancellation->refund_status === 'done' ? 'alert-success' : 'alert-info' }} fs-14 mb-4">
                                <strong>
                                    <i class="icofont-money me-1"></i>
                                    @if ($booking->cancellation->refund_status === 'done')
                                        Pengembalian Dana Selesai
                                    @elseif (filled($booking->cancellation->refund_account_number))
                                        Pengajuan Pengembalian Dana Sedang Diproses
                                    @else
                                        Lengkapi Rekening Pengembalian Dana
                                    @endif
                                </strong>
                                <div class="mt-1">
                                    Nominal refund: <strong>Rp {{ number_format((float) ($booking->cancellation->refund_amount ?: ($totalPaid ?? 0)), 0, ',', '.') }}</strong>
                                    @if (filled($booking->cancellation->refund_account_number))
                                        &middot; Tujuan: {{ $booking->cancellation->refund_bank }} {{ $booking->cancellation->refund_account_number }} (a.n. {{ $booking->cancellation->refund_account_name }})
                                    @elseif ($booking->cancellation->refund_status !== 'done')
                                        &middot; Klik tombol <strong>Ajukan Pengembalian Dana</strong> di bawah untuk mengisi rekening tujuan.
                                    @endif
                                </div>
                                @if (filled($booking->cancellation->refund_reference))
                                    <div class="mt-1 fs-13">No. Referensi Transfer: <strong>{{ $booking->cancellation->refund_reference }}</strong></div>
                                @endif
                            </div>
                        @elseif ($booking->status === 'cancelled' && ($totalPaid ?? 0) > 0)
                            <div class="alert alert-warning fs-14 mb-4">
                                <strong><i class="icofont-money me-1"></i>Pembatalan Selesai — Pengembalian Dana Tersedia</strong>
                                <div class="mt-1">
                                    Total pembayaran tercatat sebesar <strong>Rp {{ number_format((float) $totalPaid, 0, ',', '.') }}</strong>.
                                    Klik tombol <strong>Ajukan Pengembalian Dana</strong> di bawah untuk mengirimkan rekening tujuan pengembalian dana Anda.
                                </div>
                            </div>
                        @elseif (($overpaidAmount ?? 0) > 0)
                            <div class="alert alert-info fs-14 mb-4">
                                <strong><i class="icofont-info-circle me-1"></i>Terdapat Kelebihan Pembayaran dari Ganti Jadwal</strong>
                                <div class="mt-1">
                                    Total yang sudah Anda bayar melebihi tarif baru sebesar
                                    <strong>Rp {{ number_format((float) $overpaidAmount, 0, ',', '.') }}</strong>.
                                    Klik tombol <strong>Ajukan Pengembalian Dana</strong> di bawah untuk mengisi rekening tujuan pengembalian.
                                </div>
                            </div>
                        @endif

                        {{-- Aksi tamu --}}
                        <div class="bg-white rounded-1 p-4 shadow-soft">
                            <h5 class="mb-3">Aksi Reservasi</h5>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                @if ($booking->status === 'pending_payment')
                                    <a href="{{ route('payment.show', $booking->booking_code) }}"
                                        class="btn-main fx-slide"><span>Lanjutkan Pembayaran</span></a>
                                @endif

                                @if (in_array($booking->status, ['confirmed', 'checked_in', 'checked_out'], true))
                                    <a href="{{ route('my.bookings.invoice', $booking->booking_code) }}"
                                        class="btn-main fx-slide"><span>Unduh Invoice</span></a>
                                @endif

                                @if ($canReschedule)
                                    <a href="{{ route('my.bookings.reschedule.edit', $booking->booking_code) }}"
                                        class="btn-main btn-line fx-slide"><span>Ganti Jadwal / Reschedule</span></a>
                                @elseif ($booking->status === 'confirmed')
                                    <button type="button" class="btn-main btn-line opacity-50" disabled>
                                        <span>Ganti Jadwal / Reschedule</span>
                                    </button>
                                @endif

                                @if ($canCancel)
                                    <button type="button" class="btn-main btn-line fx-slide" id="btn-cancel-booking"
                                        data-bs-toggle="modal" data-bs-target="#cancelModal">
                                        <span>{{ ($refundEligibleOnCancel ?? false) ? 'Ajukan Pembatalan & Refund' : 'Ajukan Pembatalan' }}</span>
                                    </button>
                                @endif

                                @if ($canRequestRefund ?? false)
                                    @php
                                        $hasRefundAccount = filled($booking->cancellation?->refund_account_number)
                                            && $booking->cancellation?->refund_status === 'pending';
                                    @endphp
                                    <button type="button" class="btn-main {{ $booking->status === 'cancelled' ? '' : 'btn-line' }} fx-slide" id="btn-request-refund"
                                        data-bs-toggle="modal" data-bs-target="#refundModal">
                                        <span>{{ $hasRefundAccount ? 'Ubah Rekening Pengembalian Dana' : 'Ajukan Pengembalian Dana' }}</span>
                                    </button>
                                @endif

                                @if ($canReview)
                                    <button type="button" class="btn-main fx-slide" data-bs-toggle="modal"
                                        data-bs-target="#reviewModal">
                                        <span>Beri Ulasan</span>
                                    </button>
                                @endif
                            </div>

                            @if ($canReschedule)
                                <div class="fs-13 text-muted mt-3">
                                    <i class="icofont-clock-time me-1 id-color"></i>
                                    Batas pengajuan ganti jadwal: Paling lambat
                                    <strong>{{ $rescheduleDeadline->translatedFormat('d M Y H:i') }}</strong> (maks. 1&times;).
                                </div>
                            @elseif ($booking->status === 'confirmed')
                                <div class="fs-13 text-muted mt-3">
                                    <i class="icofont-info-circle me-1 id-color"></i>
                                    @if ((int) $booking->reschedule_count >= 1)
                                        Kesempatan ganti jadwal (maks. 1&times;) sudah digunakan untuk reservasi ini.
                                    @else
                                        Ganti jadwal tidak tersedia karena tanggal check-in kurang dari H-3 (batas: <strong>{{ $rescheduleDeadline->translatedFormat('d M Y H:i') }} WIB</strong>).
                                    @endif
                                </div>
                            @elseif ($booking->status === 'pending_payment')
                                <div class="fs-13 text-muted mt-3">
                                    <i class="icofont-info-circle me-1 id-color"></i>
                                    Unduh Invoice dan Ganti Jadwal (untuk check-in &ge; H-3) akan aktif setelah pembayaran terkonfirmasi.
                                </div>
                            @elseif ($booking->status === 'no_show')
                                <div class="fs-13 text-muted">
                                    <i class="icofont-close-circled me-1 text-danger"></i>
                                    Reservasi ditutup sebagai <strong>Tidak Hadir (No-Show)</strong> karena tidak dilakukan check-in hingga batas waktu. Pembayaran yang telah masuk tidak dapat dikembalikan sesuai kebijakan hotel.
                                </div>
                            @elseif ($booking->status === 'cancelled' && ! ($canRequestRefund ?? false))
                                <div class="fs-13 text-muted">
                                    <i class="icofont-check-circled me-1 text-success"></i>
                                    Reservasi telah dibatalkan{{ ($booking->cancellation?->refund_status === 'done') ? ' dan pengembalian dana telah selesai.' : '.' }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- Modal pengajuan pembatalan --}}
    @if ($canCancel)
        <div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <form class="modal-content" action="{{ route('my.bookings.cancel', $booking->booking_code) }}" method="POST" id="cancel-booking-form">
                    @csrf
                    <div class="modal-header py-3">
                        <h5 class="modal-title mb-0">Ajukan Pembatalan {{ $booking->booking_code }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body py-3">
                        @if ($refundEligibleOnCancel ?? false)
                            <div class="alert alert-success fs-13 py-2 mb-3">
                                <strong>Memenuhi Syarat Pengembalian Dana (&ge; H-3)</strong><br>
                                Nominal refund: <strong>Rp {{ number_format((float) ($totalPaid ?? 0), 0, ',', '.') }}</strong>.
                                Lengkapi rekening tujuan agar refund segera diproses setelah pembatalan disetujui.
                            </div>
                        @elseif (($totalPaid ?? 0) > 0)
                            <div class="alert alert-warning fs-13 py-2 mb-3">
                                <strong>Informasi Pembatalan:</strong> Setelah pembatalan disetujui, Anda juga dapat mengajukan pengembalian dana melalui detail pesanan.
                            </div>
                        @else
                            <p class="fs-14 text-muted mb-3">
                                Pengajuan pembatalan Anda akan dikirim ke resepsionis untuk dikonfirmasi.
                            </p>
                        @endif

                        <div class="mb-3">
                            <label for="cancel-reason" class="fw-600 fs-14 mb-1 d-block">
                                Alasan Pembatalan <span class="text-danger">*</span>
                            </label>
                            <textarea id="cancel-reason" name="reason" rows="2" class="form-control"
                                placeholder="Contoh: Perubahan jadwal perjalanan" maxlength="500" required></textarea>
                        </div>

                        @if ($refundEligibleOnCancel ?? false)
                            <div class="border-top pt-3 mt-2">
                                <div class="fw-600 fs-14 mb-2 text-dark">Rekening Tujuan Pengembalian Dana</div>
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label for="cancel_refund_bank" class="fs-13 text-muted mb-1 d-block">Bank / E-Wallet <span class="text-danger">*</span></label>
                                        <input type="text" id="cancel_refund_bank" name="refund_bank" class="form-control form-control-sm"
                                            placeholder="BCA / BRI / GoPay" maxlength="60" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="cancel_refund_account_number" class="fs-13 text-muted mb-1 d-block">No. Rekening / HP <span class="text-danger">*</span></label>
                                        <input type="text" id="cancel_refund_account_number" name="refund_account_number" class="form-control form-control-sm"
                                            placeholder="1234567890" maxlength="60" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="cancel_refund_account_name" class="fs-13 text-muted mb-1 d-block">Atas Nama <span class="text-danger">*</span></label>
                                        <input type="text" id="cancel_refund_account_name" name="refund_account_name" class="form-control form-control-sm"
                                            value="{{ auth()->user()?->name }}" maxlength="100" required>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn-main btn-line fx-slide" data-bs-dismiss="modal">
                            <span>Tutup</span>
                        </button>
                        <button type="submit" class="btn-main fx-slide">
                            <span>Kirim Pengajuan Pembatalan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal ajukan pengembalian dana (overpayment reschedule / pembatalan selesai) --}}
    @if ($canRequestRefund ?? false)
        @php
            $targetRefundAmount = ($overpaidAmount ?? 0) > 0
                ? $overpaidAmount
                : ((float) ($booking->cancellation?->refund_amount ?? 0) > 0 ? $booking->cancellation->refund_amount : ($totalPaid ?? 0));
        @endphp
        <div class="modal fade" id="refundModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <form class="modal-content" action="{{ route('my.bookings.refund', $booking->booking_code) }}" method="POST" id="refund-request-form">
                    @csrf
                    <div class="modal-header py-3">
                        <h5 class="modal-title mb-0">Ajukan Pengembalian Dana</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body py-3">
                        <div class="alert alert-info fs-13 py-2 mb-3 d-flex justify-content-between align-items-center">
                            <span>Nominal refund (<strong>{{ $booking->booking_code }}</strong>)</span>
                            <span class="fs-18 fw-bold text-dark">
                                Rp {{ number_format((float) $targetRefundAmount, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label for="refund_bank" class="fw-600 fs-13 mb-1 d-block">Bank / E-Wallet <span class="text-danger">*</span></label>
                                <input type="text" id="refund_bank" name="refund_bank" class="form-control form-control-sm"
                                    value="{{ old('refund_bank', $booking->cancellation?->refund_bank) }}"
                                    placeholder="BCA, BRI, Mandiri, GoPay" maxlength="60" required>
                            </div>
                            <div class="col-md-6">
                                <label for="refund_account_number" class="fw-600 fs-13 mb-1 d-block">No. Rekening / E-Wallet <span class="text-danger">*</span></label>
                                <input type="text" id="refund_account_number" name="refund_account_number" class="form-control form-control-sm"
                                    value="{{ old('refund_account_number', $booking->cancellation?->refund_account_number) }}"
                                    placeholder="Nomor rekening tujuan" maxlength="60" required>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label for="refund_account_name" class="fw-600 fs-13 mb-1 d-block">Atas Nama Rekening <span class="text-danger">*</span></label>
                            <input type="text" id="refund_account_name" name="refund_account_name" class="form-control form-control-sm"
                                value="{{ old('refund_account_name', $booking->cancellation?->refund_account_name ?? auth()->user()?->name) }}"
                                maxlength="100" required>
                        </div>
                        <div class="mb-0">
                            <label for="refund_reason" class="fw-600 fs-13 mb-1 d-block">Catatan Tambahan (opsional)</label>
                            <textarea id="refund_reason" name="reason" rows="2" class="form-control form-control-sm"
                                placeholder="Contoh: Pengembalian dana pembatalan / selisih reschedule" maxlength="500"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn-main btn-line fx-slide" data-bs-dismiss="modal">
                            <span>Tutup</span>
                        </button>
                        <button type="submit" class="btn-main fx-slide">
                            <span>Kirim Pengajuan Refund</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal ulasan --}}
    @if ($canReview)
        <div class="modal fade" id="reviewModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <form class="modal-content" action="{{ route('my.bookings.review', $booking->booking_code) }}" method="POST">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title mb-0">Beri Ulasan Menginap</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="fw-600 fs-14 mb-1 d-block">Rating</label>
                                <div class="star-rating">
                                    @for ($i = 5; $i >= 1; $i--)
                                        <input type="radio" id="star{{ $i }}" name="rating" value="{{ $i }}"
                                            {{ $i == 5 ? 'checked' : '' }}>
                                        <label for="star{{ $i }}">&#9733;</label>
                                    @endfor
                                </div>
                            </div>
                            <div class="mb-0">
                                <label for="comment" class="fw-600 fs-14 mb-1 d-block">Komentar (opsional)</label>
                                <textarea id="comment" name="comment" rows="3" class="form-control"
                                    placeholder="Ceritakan pengalaman menginap Anda di The Manuk..." maxlength="1000"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn-main btn-line fx-slide" data-bs-dismiss="modal">
                                <span>Batal</span>
                            </button>
                            <button type="submit" class="btn-main fx-slide">
                                <span>Kirim Ulasan</span>
                            </button>
                        </div>
                    </form>
            </div>
        </div>
    @endif
@endsection

@once
    @push('styles')
        <style>
            .modal {
                z-index: 1065 !important;
            }
            .modal-backdrop {
                z-index: 1060 !important;
            }
            .modal-dialog-scrollable .modal-content {
                max-height: calc(100vh - 110px);
            }
            .timeline li {
                border-left: 2px solid var(--primary-color);
                padding-left: 1rem;
                margin-left: 0.5rem;
            }
            .star-rating {
                direction: rtl;
                display: inline-block;
                font-size: 1.75rem;
                line-height: 1;
            }
            .star-rating input { display: none; }
            .star-rating label {
                color: #ced4da;
                cursor: pointer;
                padding: 0 3px;
            }
            .star-rating label:hover,
            .star-rating label:hover ~ label,
            .star-rating input:checked ~ label {
                color: #ffc107;
            }
        </style>
    @endpush
@endonce
