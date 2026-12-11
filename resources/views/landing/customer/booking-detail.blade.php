@extends('landing.layouts.app')

@section('content')
    <main>
        <section class="relative pt-100 pb-50">
            <div class="gradient-edge-bottom color op-3"></div>

            <div class="container relative z-2">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="mb-4">
                            <div class="subtitle s2 mb-2">Dasbor Tamu</div>
                            <h1 class="mb-0">Detail Reservasi</h1>
                        </div>

                        @if (session('success'))
                            <div class="alert alert-success">{{ session('success') }}</div>
                        @endif
                        @if (session('error'))
                            <div class="alert alert-danger">{{ session('error') }}</div>
                        @endif

                        {{-- Ringkasan booking --}}
                        <div class="bg-white rounded-1 p-4 shadow-soft mb-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                                <div>
                                    <div class="fs-14 text-muted">Kode Booking</div>
                                    <div class="fw-bold fs-22 id-color">{{ $booking->booking_code }}</div>
                                </div>
                                <x-status-badge :status="$booking->status" />
                            </div>

                            @php($detail = $booking->details->first())
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="fs-14 text-muted">Tipe Kamar</div>
                                    <div class="fw-bold">{{ $detail?->roomType?->name ?? '-' }}</div>
                                    @if ($detail?->room)
                                        <div class="fs-14 text-muted">Nomor kamar: {{ $detail->room->room_number }}</div>
                                    @endif
                                </div>
                                <div class="col-md-3">
                                    <div class="fs-14 text-muted">Tanggal</div>
                                    <div class="fw-bold">
                                        {{ $booking->check_in_date->translatedFormat('d M Y') }} –<br>
                                        {{ $booking->check_out_date->translatedFormat('d M Y') }}
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="fs-14 text-muted">Tamu</div>
                                    <div class="fw-bold">{{ $booking->adults }} dewasa, {{ $booking->children }} anak</div>
                                </div>
                            </div>

                            <hr>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="fs-14 text-muted">Pemesan</div>
                                    <div class="fw-bold">{{ $booking->customer_name }}</div>
                                    <div class="fs-14 text-muted">{{ $booking->customer_email }} · {{ $booking->customer_phone }}</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="fs-14 text-muted">Skema Pembayaran</div>
                                    <div class="fw-bold">{{ $booking->payment_scheme === 'dp_50' ? 'DP 50%' : 'Lunas' }}</div>
                                    <div class="fs-14 text-muted">
                                        Total <span class="id-color fw-bold">
                                            Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Timeline status --}}
                        @if ($booking->statusLogs->isNotEmpty())
                            <div class="bg-white rounded-1 p-4 shadow-soft mb-4">
                                <h5 class="mb-3">Timeline Status</h5>
                                <ul class="list-unstyled timeline">
                                    @foreach ($booking->statusLogs->sortBy('created_at') as $log)
                                        <li class="mb-2">
                                            <div class="d-flex justify-content-between">
                                                <span class="fw-600">{{ $log->new_status_label ?? ucfirst($log->new_status) }}</span>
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
                            <h5 class="mb-3">Aksi</h5>
                            <div class="d-flex flex-wrap gap-2">
                                @if ($booking->status === 'confirmed')
                                    <a href="{{ route('my.bookings.voucher', $booking->booking_code) }}"
                                        class="btn-main fx-slide"><span>Unduh E-Voucher</span></a>
                                    <a href="{{ route('my.bookings.invoice', $booking->booking_code) }}"
                                        class="btn-main btn-line fx-slide"><span>Unduh Invoice</span></a>
                                @endif

                                @if ($canReschedule)
                                    <a href="{{ route('my.bookings.reschedule.edit', $booking->booking_code) }}"
                                        class="btn-main btn-line fx-slide"><span>Ajukan Reschedule</span></a>
                                    <div class="fs-13 text-muted">
                                        Paling lambat {{ $rescheduleDeadline->translatedFormat('d M Y H:i') }}
                                    </div>
                                @endif

                                @if ($canCancel)
                                    <form action="{{ route('my.bookings.cancel', $booking->booking_code) }}" method="POST"
                                        onsubmit="return confirm('Yakin ingin membatalkan reservasi ini?');">
                                        @csrf
                                        <button type="submit" class="btn-main btn-line fx-slide">
                                            <span>Ajukan Pembatalan</span>
                                        </button>
                                    </form>
                                @endif

                                @if ($canReview)
                                    <button type="button" class="btn-main btn-line fx-slide" data-bs-toggle="modal"
                                        data-bs-target="#reviewModal">
                                        <span>Beri Ulasan</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- Modal ulasan --}}
    @if ($canReview)
        <div class="modal fade" id="reviewModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="{{ route('my.bookings.review', $booking->booking_code) }}" method="POST">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title">Beri Ulasan</h5>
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
                            <div class="mb-3">
                                <label for="comment" class="fw-600 fs-14 mb-1 d-block">Komentar (opsional)</label>
                                <textarea id="comment" name="comment" rows="3" class="form-control"
                                    placeholder="Bagaimana pengalaman menginap Anda?" maxlength="1000"></textarea>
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
                border-left: 2px solid #0d6efd;
                padding-left: 1rem;
                margin-left: 0.5rem;
            }
            .star-rating {
                direction: rtl;
                display: inline-block;
                font-size: 1.5rem;
            }
            .star-rating input { display: none; }
            .star-rating label {
                color: #ccc;
                cursor: pointer;
                padding: 0 2px;
            }
            .star-rating label:hover,
            .star-rating label:hover ~ label,
            .star-rating input:checked ~ label {
                color: #ffc107;
            }
        </style>
    @endpush
@endonce
