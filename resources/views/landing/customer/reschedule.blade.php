@extends('landing.layouts.app')

@section('title', 'Reschedule Reservasi — Hotel Nusantara')

@section('content')
    <main>
        <section class="relative pt-100 pb-50">
            <div class="gradient-edge-bottom color op-3"></div>

            <div class="container relative z-2">
                <div class="row justify-content-center">
                    <div class="col-lg-7">
                        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
                            <div>
                                <div class="subtitle s2 mb-2">Dasbor Tamu</div>
                                <h1 class="mb-0">Reschedule Reservasi</h1>
                            </div>
                            <a href="{{ route('my.bookings.show', $booking->booking_code) }}"
                                class="btn-main btn-line fx-slide">
                                <span>&larr; Kembali</span>
                            </a>
                        </div>

                        @if (session('success'))
                            <div class="alert alert-success fs-14">{{ session('success') }}</div>
                        @endif
                        @if (session('error'))
                            <div class="alert alert-danger fs-14">{{ session('error') }}</div>
                        @endif

                        <div class="bg-white rounded-1 p-4 shadow-soft">
                            <div class="mb-4 p-3 border rounded-1 bg-light">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <h6 class="mb-0">Pemesanan Saat Ini</h6>
                                    <span class="badge bg-white text-dark border font-monospace">{{ $booking->booking_code }}</span>
                                </div>
                                <div class="fs-14">
                                    <strong class="text-dark">{{ $roomType->name }}</strong><br>
                                    <i class="icofont-calendar me-1 id-color"></i>
                                    {{ $booking->check_in_date->translatedFormat('d M Y') }} –
                                    {{ $booking->check_out_date->translatedFormat('d M Y') }}
                                    <span class="text-muted">({{ $booking->total_nights }} malam · {{ $rooms }} kamar)</span>
                                </div>
                                <div class="text-muted fs-13 mt-2">
                                    <i class="icofont-clock-time me-1 id-color"></i>
                                    Deadline reschedule: <strong>{{ $rescheduleDeadline->translatedFormat('d M Y H:i') }}</strong>
                                </div>
                            </div>

                            <form action="{{ route('my.bookings.reschedule.store', $booking->booking_code) }}" method="POST">
                                @csrf

                                <div class="mb-4">
                                    <label class="fw-600 fs-14 mb-2 d-block">Pilih Tanggal Baru</label>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="new_check_in_date" class="fw-600 fs-14 mb-1 d-block">
                                                Check-in baru
                                            </label>
                                            <input type="date" id="new_check_in_date" name="new_check_in_date"
                                                class="form-control @error('new_check_in_date') is-invalid @enderror"
                                                value="{{ old('new_check_in_date', $newCheckIn) }}" required>
                                            @error('new_check_in_date')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="col-md-6">
                                            <label for="new_check_out_date" class="fw-600 fs-14 mb-1 d-block">
                                                Check-out baru
                                            </label>
                                            <input type="date" id="new_check_out_date" name="new_check_out_date"
                                                class="form-control @error('new_check_out_date') is-invalid @enderror"
                                                value="{{ old('new_check_out_date', $newCheckOut) }}" required>
                                            @error('new_check_out_date')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="fs-13 text-muted mt-2">
                                        <i class="icofont-info-circle me-1 id-color"></i>
                                        Maksimal 1 kali reschedule dan harus ≥ H-3 dari tanggal check-in.
                                    </div>
                                </div>

                                {{-- Hasil pencarian ketersediaan (AJAX) --}}
                                <div id="availability-result" class="mb-3" style="display:none;">
                                    <div class="alert alert-info fs-13">
                                        <i class="icofont-info-circle me-1"></i>
                                        <strong>{{ $availableUnits }}</strong> kamar tersedia untuk periode tersebut.
                                    </div>
                                </div>

                                <div class="bg-light rounded-1 p-3 mb-4">
                                    <h6 class="mb-3">Estimasi Selisih Harga</h6>
                                    <div class="d-flex justify-content-between fs-14 mb-1">
                                        <span>Total booking saat ini</span>
                                        <span>Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between fs-14 mb-1">
                                        <span class="text-muted">Tarif baru (est.)</span>
                                        <span class="text-muted" id="new-total">—</span>
                                    </div>
                                    <div class="d-flex justify-content-between border-top pt-2 mt-2">
                                        <span class="fw-600">Selisih harga</span>
                                        <span class="fw-bold fs-18 id-color" id="price-diff">—</span>
                                    </div>
                                </div>

                                <button type="submit" class="btn-main fx-slide w-100">
                                    <span>Ajukan Reschedule</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

@once
    <script>
        (function () {
            var deadline = new Date('{{ $rescheduleDeadline->toIso8601String() }}').getTime();
            var now = Date.now();

            if (now > deadline) {
                document.addEventListener('DOMContentLoaded', function () {
                    var backUrl = '{{ route("my.bookings.show", $booking->booking_code) }}';
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Batas Waktu Reschedule Habis',
                            text: 'Pengajuan reschedule untuk reservasi ini sudah melewati batas H-3.',
                            icon: 'warning',
                            confirmButtonColor: '#068DA0',
                            confirmButtonText: 'Kembali ke Detail',
                            allowOutsideClick: false,
                        }).then(function () {
                            window.location.href = backUrl;
                        });
                    } else {
                        window.location.href = backUrl;
                    }
                });
                return;
            }

            // Estimasi harga baru saat user memilih tanggal.
            document.querySelectorAll('[name^="new_check_"]').forEach(function (input) {
                input.addEventListener('change', function () {
                    var inDate = document.getElementById('new_check_in_date').value;
                    var outDate = document.getElementById('new_check_out_date').value;

                    if (!inDate || !outDate || inDate >= outDate) {
                        document.getElementById('new-total').textContent = '—';
                        document.getElementById('price-diff').textContent = '—';
                        document.getElementById('availability-result').style.display = 'none';
                        return;
                    }

                    // Fetch availability dan estimasi harga
                    var params = new URLSearchParams({
                        room_type_id: {{ $roomType->id }},
                        check_in_date: inDate,
                        check_out_date: outDate,
                        rooms: {{ $rooms }}
                    });

                    fetch('/api/availability?' + params.toString())
                        .then(function (r) { return r.json(); })
                        .then(function (data) {
                            document.getElementById('availability-result').style.display = 'block';
                            if (data.available > 0) {
                                document.getElementById('availability-result').innerHTML =
                                    '<div class="alert alert-info fs-13"><i class="icofont-check-circled me-1"></i>' +
                                    '<strong>' + data.available + '</strong> kamar tersedia.</div>';

                                // Harga nyata dari PricingService (endpoint price-quote).
                                fetch('/api/price-quote?' + new URLSearchParams({
                                    room_type_id: {{ $roomType->id }},
                                    check_in_date: inDate,
                                    check_out_date: outDate,
                                    rooms: {{ $rooms }}
                                }).toString())
                                    .then(function (r) { return r.json(); })
                                    .then(function (quote) {
                                        var diffTotal = quote.total - {{ (float) $booking->total_amount }};

                                        document.getElementById('new-total').textContent =
                                            'Rp ' + Math.round(quote.total).toLocaleString('id-ID');
                                        document.getElementById('price-diff').textContent =
                                            (diffTotal > 0 ? '+' : '') + 'Rp ' + Math.round(diffTotal).toLocaleString('id-ID');
                                    })
                                    .catch(function () {
                                        document.getElementById('new-total').textContent = '—';
                                        document.getElementById('price-diff').textContent = '—';
                                    });
                            } else {
                                document.getElementById('availability-result').innerHTML =
                                    '<div class="alert alert-danger fs-13"><i class="icofont-close-circle me-1"></i>' +
                                    'Tidak ada kamar tersedia untuk periode tersebut.</div>';
                            }
                        })
                        .catch(function () {
                            document.getElementById('availability-result').style.display = 'block';
                            document.getElementById('availability-result').innerHTML =
                                '<div class="alert alert-warning fs-13">Gagal memeriksa ketersediaan.</div>';
                        });
                });
            });
        })();
    </script>
@endonce
@endsection
