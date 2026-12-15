@extends('landing.layouts.app')

@section('title', 'Detail Reservasi ' . $booking->booking_code . ' — Hotel Nusantara')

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
            ? asset('storage/' . $primaryImg->image_path)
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
                                <x-status-badge :status="$booking->status" class="fs-13 px-3 py-2" />
                            </div>

                            <div class="row g-3 align-items-center mb-3">
                                <div class="col-md-4">
                                    <img src="{{ $thumbUrl }}" alt="{{ $roomType?->name ?? 'Kamar' }}"
                                        class="w-100 rounded-1" style="height: 150px; object-fit: cover;">
                                </div>
                                <div class="col-md-8">
                                    <div class="row g-3">
                                        <div class="col-sm-6">
                                            <div class="fs-13 text-muted">Tipe Kamar</div>
                                            <div class="fw-bold text-dark fs-16">{{ $roomType?->name ?? '-' }}</div>
                                            @if ($detail?->room)
                                                <div class="fs-13 text-muted">
                                                    <i class="icofont-key me-1 id-color"></i>Nomor kamar:
                                                    <strong>{{ $detail->room->room_number }}</strong>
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
                                            <div class="fs-13 text-muted">Skema &amp; Total</div>
                                            <div class="fw-bold id-color fs-18">
                                                Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}
                                            </div>
                                            <div class="fs-13 text-muted">
                                                {{ $booking->payment_scheme === 'dp_50' ? 'DP 50%' : 'Bayar Lunas' }}
                                            </div>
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

                        {{-- Aksi tamu --}}
                        <div class="bg-white rounded-1 p-4 shadow-soft">
                            <h5 class="mb-3">Aksi Reservasi</h5>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                @if ($booking->status === 'pending_payment')
                                    <a href="{{ route('payment.show', $booking->booking_code) }}"
                                        class="btn-main fx-slide"><span>Lanjutkan Pembayaran</span></a>
                                @endif

                                @if ($booking->status === 'confirmed')
                                    <a href="{{ route('my.bookings.voucher', $booking->booking_code) }}"
                                        class="btn-main fx-slide"><span>Unduh E-Voucher</span></a>
                                    <a href="{{ route('my.bookings.invoice', $booking->booking_code) }}"
                                        class="btn-main btn-line fx-slide"><span>Unduh Invoice</span></a>
                                @endif

                                @if ($canReschedule)
                                    <a href="{{ route('my.bookings.reschedule.edit', $booking->booking_code) }}"
                                        class="btn-main btn-line fx-slide"><span>Ajukan Reschedule</span></a>
                                @endif

                                @if ($canCancel)
                                    <form action="{{ route('my.bookings.cancel', $booking->booking_code) }}" method="POST"
                                        class="m-0" id="cancel-booking-form">
                                        @csrf
                                        <input type="hidden" name="reason" id="cancel-reason-input" value="">
                                        <button type="button" class="btn-main btn-line fx-slide" id="btn-cancel-booking"
                                            data-booking-code="{{ $booking->booking_code }}">
                                            <span>Ajukan Pembatalan</span>
                                        </button>
                                    </form>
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
                                    Batas pengajuan reschedule: Paling lambat
                                    <strong>{{ $rescheduleDeadline->translatedFormat('d M Y H:i') }}</strong>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- Modal ulasan --}}
    @if ($canReview)
        <div class="modal fade" id="reviewModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form action="{{ route('my.bookings.review', $booking->booking_code) }}" method="POST">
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
                                    placeholder="Ceritakan pengalaman menginap Anda di Hotel Nusantara..." maxlength="1000"></textarea>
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
        </div>
    @endif
@endsection

@once
    @push('styles')
        <style>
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

@push('scripts')
    <script>
        (function () {
            var btn = document.getElementById('btn-cancel-booking');
            var form = document.getElementById('cancel-booking-form');
            var reasonInput = document.getElementById('cancel-reason-input');
            if (!btn || !form || !reasonInput) return;

            btn.addEventListener('click', function () {
                var code = btn.dataset.bookingCode || '';
                Swal.fire({
                    title: 'Batalkan Reservasi ' + code + '?',
                    text: 'Tuliskan alasan pembatalan Anda. Tindakan ini tidak dapat dibatalkan kembali.',
                    icon: 'warning',
                    input: 'textarea',
                    inputLabel: 'Alasan Pembatalan',
                    inputPlaceholder: 'Contoh: Perubahan jadwal perjalanan',
                    inputAttributes: { maxlength: 500, rows: 3 },
                    showCancelButton: true,
                    reverseButtons: true,
                    confirmButtonText: 'Ya, Batalkan',
                    cancelButtonText: 'Kembali',
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    inputValidator: function (value) {
                        if (!value || value.trim() === '') {
                            return 'Mohon isi alasan pembatalan terlebih dahulu.';
                        }
                    },
                }).then(function (result) {
                    if (result.isConfirmed) {
                        reasonInput.value = result.value.trim();
                        form.submit();
                    }
                });
            });
        })();
    </script>
@endpush
