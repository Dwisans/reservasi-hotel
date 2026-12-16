@extends('landing.layouts.app')

@section('title', 'Reschedule Reservasi — The Manuk')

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
                                    <strong class="text-dark">
                                        {{ $roomType->name }}
                                        @if ($currentRoomNumber)
                                            <span class="badge bg-white text-dark border ms-1">Kamar {{ $currentRoomNumber }}</span>
                                        @endif
                                    </strong><br>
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
                                                min="{{ now()->toDateString() }}"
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
                                                min="{{ now()->addDay()->toDateString() }}"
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

                                {{-- Hasil pencarian ketersediaan & pilihan unit kamar (AJAX) --}}
                                <div id="availability-result" class="mb-3" style="display:none;"></div>
                                <div id="room-reallocation-box" class="mb-3" style="display:none;">
                                    <label for="new_room_id" class="fw-600 fs-14 mb-1 d-block">Nomor Kamar di Tanggal Baru</label>
                                    <select id="new_room_id" name="new_room_id" class="form-select"></select>
                                    <div id="room-reallocation-note" class="fs-12 text-muted mt-1"></div>
                                </div>

                                <div class="bg-light rounded-1 p-3 mb-4">
                                    <h6 class="mb-3">Estimasi Selisih Harga &amp; Tagihan</h6>
                                    <div class="d-flex justify-content-between fs-14 mb-1">
                                        <span>Total booking saat ini</span>
                                        <span>Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between fs-14 mb-1">
                                        <span>Sudah dibayar</span>
                                        <span class="fw-600 text-success">Rp {{ number_format((float) ($totalPaid ?? 0), 0, ',', '.') }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between fs-14 mb-1">
                                        <span class="text-muted">Tarif baru (est.)</span>
                                        <span class="text-muted" id="new-total">—</span>
                                    </div>
                                    <div class="d-flex justify-content-between border-top pt-2 mt-2">
                                        <span class="fw-600">Selisih harga</span>
                                        <span class="fw-bold fs-18 id-color" id="price-diff">—</span>
                                    </div>
                                    <div class="d-flex justify-content-between fs-14 mt-2 pt-2 border-top">
                                        <span class="fw-600 text-dark" id="remaining-label">Estimasi sisa tagihan setelah reschedule</span>
                                        <span class="fw-bold text-dark" id="new-remaining">—</span>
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
@endsection

@push('scripts')
    <script>
        (function () {
            var deadline = new Date('{{ $rescheduleDeadline->toIso8601String() }}').getTime();
            var now = Date.now();
            var requiredRooms = {{ $rooms }};
            var currentRoomId = {{ $currentRoomId ? (int) $currentRoomId : 'null' }};
            var currentRoomNumber = @json($currentRoomNumber);
            var submitBtn = document.querySelector('form button[type="submit"]');
            var roomBox = document.getElementById('room-reallocation-box');
            var roomSelect = document.getElementById('new_room_id');
            var roomNote = document.getElementById('room-reallocation-note');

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

                    // Fetch availability (kecualikan booking ini sendiri) dan estimasi harga.
                    var params = new URLSearchParams({
                        room_type_id: {{ $roomType->id }},
                        check_in_date: inDate,
                        check_out_date: outDate,
                        exclude_booking_id: {{ $booking->id }},
                        include_rooms: 1,
                        rooms: requiredRooms
                    });

                    fetch('/api/availability?' + params.toString(), { headers: { 'Accept': 'application/json' } })
                        .then(function (r) { return r.json(); })
                        .then(function (data) {
                            var resultBox = document.getElementById('availability-result');
                            resultBox.style.display = 'block';
                            if (Number(data.available) >= requiredRooms) {
                                if (submitBtn) submitBtn.disabled = false;
                                var roomsList = Array.isArray(data.rooms) ? data.rooms : [];
                                var selectableRooms = roomsList.filter(function (rm) { return rm.is_selectable; });
                                var currentRoomFree = currentRoomId && selectableRooms.some(function (rm) { return Number(rm.id) === Number(currentRoomId); });

                                resultBox.innerHTML =
                                    '<div class="alert alert-info fs-13"><i class="icofont-check-circled me-1"></i>' +
                                    '<strong>' + data.available + '</strong> kamar tersedia untuk tanggal baru.</div>';

                                if (roomBox && roomSelect && roomsList.length > 0) {
                                    roomSelect.innerHTML = '';
                                    roomsList.forEach(function (rm) {
                                        var opt = document.createElement('option');
                                        opt.value = rm.id;
                                        if (rm.is_selectable) {
                                            opt.textContent = 'Kamar ' + rm.room_number + ' (Lantai ' + rm.floor + ') — Tersedia';
                                            if (currentRoomFree && Number(rm.id) === Number(currentRoomId)) {
                                                opt.selected = true;
                                            }
                                        } else {
                                            opt.disabled = true;
                                            opt.textContent = 'Kamar ' + rm.room_number + ' — ' + (rm.unavailable_reason || 'Terpakai');
                                        }
                                        roomSelect.appendChild(opt);
                                    });
                                    if (!currentRoomFree && selectableRooms.length > 0) {
                                        roomSelect.value = selectableRooms[0].id;
                                        roomNote.innerHTML = '<span class="text-warning fw-600">Kamar ' + (currentRoomNumber || 'sebelumnya') + ' sudah dipesan pada tanggal baru.</span> Silakan pilih kamar pengganti yang tersedia.';
                                    } else {
                                        roomNote.textContent = 'Anda dapat mempertahankan nomor kamar atau memilih unit tersedia lain.';
                                    }
                                    roomBox.style.display = 'block';
                                }

                                // Harga nyata dari PricingService (sertakan add-on & diskon booking agar selaras dengan server).
                                var quoteParams = new URLSearchParams({
                                    room_type_id: {{ $roomType->id }},
                                    check_in_date: inDate,
                                    check_out_date: outDate,
                                    rooms: requiredRooms,
                                    adults: {{ $booking->adults }}
                                });
                                @foreach ($booking->addons as $ba)
                                    quoteParams.set('addons[{{ $ba->addon_id }}]', '{{ $ba->quantity }}');
                                @endforeach

                                fetch('/api/price-quote?' + quoteParams.toString(), { headers: { 'Accept': 'application/json' } })
                                    .then(function (r) { return r.json(); })
                                    .then(function (quote) {
                                        var taxRate = {{ ((float) config('booking.tax_rate') + (float) config('booking.service_charge_rate')) / 100 }};
                                        var discountAmt = {{ (float) $booking->discount_amount }};
                                        var preTax = Math.max(0, Number(quote.subtotal || 0) + Number(quote.addon_total || 0) - discountAmt);
                                        var estTotal = Math.round(preTax + preTax * taxRate);
                                        var diffTotal = estTotal - {{ (float) $booking->total_amount }};
                                        var alreadyPaid = {{ (float) ($totalPaid ?? 0) }};
                                        var balanceAfter = estTotal - alreadyPaid;

                                        document.getElementById('new-total').textContent =
                                            'Rp ' + Math.round(estTotal).toLocaleString('id-ID');
                                        document.getElementById('price-diff').textContent =
                                            (diffTotal > 0 ? '+' : '') + 'Rp ' + Math.round(diffTotal).toLocaleString('id-ID');

                                        var remLabel = document.getElementById('remaining-label');
                                        var remVal = document.getElementById('new-remaining');
                                        if (balanceAfter > 0) {
                                            remLabel.textContent = 'Sisa tagihan baru (dibayar saat check-in)';
                                            remVal.className = 'fw-bold text-danger';
                                            remVal.textContent = 'Rp ' + Math.round(balanceAfter).toLocaleString('id-ID');
                                        } else if (balanceAfter < 0) {
                                            remLabel.textContent = 'Kelebihan bayar (dapat diajukan refund)';
                                            remVal.className = 'fw-bold text-success';
                                            remVal.textContent = 'Rp ' + Math.abs(Math.round(balanceAfter)).toLocaleString('id-ID');
                                        } else {
                                            remLabel.textContent = 'Status pelunasan';
                                            remVal.className = 'fw-bold text-success';
                                            remVal.textContent = 'Lunas (Rp 0)';
                                        }
                                    })
                                    .catch(function () {
                                        document.getElementById('new-total').textContent = '—';
                                        document.getElementById('price-diff').textContent = '—';
                                        document.getElementById('new-remaining').textContent = '—';
                                    });
                            } else {
                                if (submitBtn) submitBtn.disabled = true;
                                if (roomBox) roomBox.style.display = 'none';
                                resultBox.innerHTML =
                                    '<div class="alert alert-danger fs-13"><i class="icofont-close-circle me-1"></i>' +
                                    'Semua kamar tipe ini sudah dipesan pada periode tersebut. Tanggal &amp; ruangan tersebut tidak dapat dipakai.</div>';
                                document.getElementById('new-total').textContent = '—';
                                document.getElementById('price-diff').textContent = '—';
                                document.getElementById('new-remaining').textContent = '—';
                            }
                        })
                        .catch(function () {
                            if (submitBtn) submitBtn.disabled = false;
                            var resultBox = document.getElementById('availability-result');
                            resultBox.style.display = 'block';
                            resultBox.innerHTML =
                                '<div class="alert alert-warning fs-13">Gagal memeriksa ketersediaan.</div>';
                        });
                });
            });
        })();
    </script>
@endpush
