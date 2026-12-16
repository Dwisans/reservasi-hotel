@extends('admin.layouts.app')

@section('title', 'Walk-in Booking — The Manuk')

@section('content')
    @php
        $methodLabels = [
            'cash' => 'Tunai',
            'edc' => 'Kartu / EDC',
            'transfer' => 'Transfer Bank',
        ];
    @endphp

    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">Walk-in Booking</h1>
                    <p class="mb-0">Tamu datang langsung — simpan pemesanan sekaligus check-in ke kamar fisik.</p>
                </div>
                <a href="{{ route('staff.tape-chart') }}" class="btn btn-outline-light text-dark btn-sm">
                    <span class="feather-icon me-1"><i data-feather="calendar" style="width:14px;height:14px;"></i></span>
                    Lihat Tape Chart
                </a>
            </div>
        </div>

        <div class="hk-pg-body">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <div class="fw-medium mb-1">Periksa kembali data berikut:</div>
                    <ul class="mb-0 ps-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('staff.walk-in.store') }}" method="POST" id="walkInForm">
                @csrf
                <input type="hidden" name="check_in_now" value="1">

                <div class="row g-3">
                    {{-- Data tamu & menginap --}}
                    <div class="col-xl-7">
                        <div class="card card-border mb-3">
                            <div class="card-header d-flex align-items-center gap-2">
                                <span class="avatar avatar-xs avatar-soft-primary avatar-rounded">
                                    <span class="initial-wrap">1</span>
                                </span>
                                <h6 class="mb-0">Data Tamu</h6>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="customer_name">Nama lengkap <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('customer_name') is-invalid @enderror"
                                            id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required>
                                        @error('customer_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="customer_phone">Telepon / WhatsApp <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('customer_phone') is-invalid @enderror"
                                            id="customer_phone" name="customer_phone" value="{{ old('customer_phone') }}" required>
                                        @error('customer_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="customer_email">Email (opsional)</label>
                                        <input type="email" class="form-control @error('customer_email') is-invalid @enderror"
                                            id="customer_email" name="customer_email" value="{{ old('customer_email') }}"
                                            placeholder="kosong = walkin@hotel.local">
                                        @error('customer_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label" for="identity_type">Jenis identitas</label>
                                        <select class="form-select" id="identity_type" name="identity_type">
                                            <option value="ktp" @selected(old('identity_type', 'ktp') === 'ktp')>KTP</option>
                                            <option value="passport" @selected(old('identity_type') === 'passport')>Paspor</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label" for="identity_number">Nomor identitas</label>
                                        <input type="text" class="form-control @error('identity_number') is-invalid @enderror"
                                            id="identity_number" name="identity_number" value="{{ old('identity_number') }}">
                                        @error('identity_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card card-border mb-3">
                            <div class="card-header d-flex align-items-center gap-2">
                                <span class="avatar avatar-xs avatar-soft-primary avatar-rounded">
                                    <span class="initial-wrap">2</span>
                                </span>
                                <h6 class="mb-0">Kamar &amp; Tanggal</h6>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="room_type_id">Tipe kamar <span class="text-danger">*</span></label>
                                        <select class="form-select @error('room_type_id') is-invalid @enderror" id="room_type_id" name="room_type_id" required>
                                            <option value="">Pilih tipe</option>
                                            @foreach ($roomTypes as $type)
                                                <option value="{{ $type->id }}" data-base-price="{{ (float) $type->base_price }}" @selected((string) old('room_type_id', $prefill['room_type_id']) === (string) $type->id)>
                                                    {{ $type->name }} — Rp {{ number_format($type->base_price, 0, ',', '.') }}/malam
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('room_type_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="room_id">Nomor kamar tersedia <span class="text-danger">*</span></label>
                                        <select class="form-select @error('room_id') is-invalid @enderror" id="room_id" name="room_id" required>
                                            <option value="">Pilih tipe kamar dulu</option>
                                            @foreach ($rooms as $room)
                                                <option value="{{ $room->id }}" data-room-type="{{ $room->room_type_id }}"
                                                    @selected((string) old('room_id', $prefill['room_id']) === (string) $room->id)>
                                                    {{ $room->room_number }} · {{ $room->roomType?->name }} (lt. {{ $room->floor }})
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('room_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        <div class="form-text">Hanya kamar berstatus <em>available</em> yang bisa dipilih.</div>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label" for="check_in_date">Check-in (Hari Ini) <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control bg-light @error('check_in_date') is-invalid @enderror"
                                            id="check_in_date" name="check_in_date"
                                            value="{{ now()->toDateString() }}"
                                            min="{{ now()->toDateString() }}"
                                            max="{{ now()->toDateString() }}" readonly required>
                                        <div class="form-text">Khusus hari ini; tanggal mendatang wajib reservasi online.</div>
                                        @error('check_in_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label" for="check_out_date">Check-out <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control @error('check_out_date') is-invalid @enderror"
                                            id="check_out_date" name="check_out_date"
                                            min="{{ now()->addDay()->toDateString() }}"
                                            value="{{ old('check_out_date', $prefill['check_out_date']) }}" required>
                                        @error('check_out_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label" for="adults">Dewasa <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" id="adults" name="adults" min="1" max="20"
                                            value="{{ old('adults', 1) }}" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label" for="children">Anak</label>
                                        <input type="number" class="form-control" id="children" name="children" min="0" max="20"
                                            value="{{ old('children', 0) }}">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card card-border">
                            <div class="card-header d-flex align-items-center gap-2">
                                <span class="avatar avatar-xs avatar-soft-primary avatar-rounded">
                                    <span class="initial-wrap">3</span>
                                </span>
                                <h6 class="mb-0">Layanan Tambahan</h6>
                            </div>
                            <div class="card-body">
                                @forelse ($addons as $addon)
                                    <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                                        <div class="form-check mb-0">
                                            <input class="form-check-input addon-check" type="checkbox" id="addon{{ $addon->id }}"
                                                data-target="qty{{ $addon->id }}">
                                            <label class="form-check-label" for="addon{{ $addon->id }}">
                                                <span class="fw-medium text-dark">{{ $addon->name }}</span>
                                                <span class="fs-8 text-muted d-block">
                                                    Rp {{ number_format($addon->price, 0, ',', '.') }} ·
                                                    {{ ['per_night' => 'per malam', 'per_person' => 'per orang', 'fixed' => 'sekali'][$addon->unit_type] ?? $addon->unit_type }}
                                                </span>
                                            </label>
                                        </div>
                                        <input type="number" class="form-control form-control-sm text-center" style="width:90px"
                                            id="qty{{ $addon->id }}" name="addons[{{ $addon->id }}]" min="1" max="20"
                                            value="{{ old('addons.'.$addon->id, 1) }}" disabled
                                            data-addon-price="{{ (float) $addon->price }}"
                                            data-addon-unit="{{ $addon->unit_type }}">
                                    </div>
                                @empty
                                    <p class="text-muted mb-0">Belum ada layanan tambahan aktif.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- Pembayaran (Sticky di layar besar) --}}
                    <div class="col-xl-5">
                        <div class="position-sticky" style="top: 85px;">
                            <div class="card card-border mb-3">
                                <div class="card-header"><h6 class="mb-0">Ringkasan Biaya</h6></div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between fs-7 mb-2">
                                        <span class="text-muted">Kamar (<span data-sum-nights>1</span> malam)</span>
                                        <span class="fw-medium" data-sum-room>Rp 0</span>
                                    </div>
                                    <div class="d-flex justify-content-between fs-7 mb-2">
                                        <span class="text-muted">Layanan tambahan</span>
                                        <span class="fw-medium" data-sum-addons>Rp 0</span>
                                    </div>
                                    <div class="d-flex justify-content-between fs-7 mb-2">
                                        <span class="text-muted">Pajak &amp; layanan ({{ (float) config('booking.tax_rate') + (float) config('booking.service_charge_rate') }}%)</span>
                                        <span class="fw-medium" data-sum-tax>Rp 0</span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center border-top pt-3 mt-2">
                                        <span class="fw-medium text-dark">Total</span>
                                        <span class="fs-4 fw-bold text-primary" data-sum-total>Rp 0</span>
                                    </div>
                                    <div class="d-flex justify-content-between fs-7 mt-1">
                                        <span>Bayar sekarang</span>
                                        <span class="fw-bold text-dark" data-sum-due>Rp 0</span>
                                    </div>
                                    <div class="fs-8 text-muted mt-2">
                                        Estimasi memakai tarif dasar; tarif weekend/high season dihitung ulang saat disimpan.
                                    </div>
                                </div>
                            </div>

                            <div class="card card-border mb-3">
                                <div class="card-header"><h6 class="mb-0">Pembayaran</h6></div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label" for="payment_scheme">Skema bayar <span class="text-danger">*</span></label>
                                        <select class="form-select @error('payment_scheme') is-invalid @enderror" id="payment_scheme" name="payment_scheme" required>
                                            <option value="full" @selected(old('payment_scheme', 'full') === 'full')>Lunas penuh</option>
                                            <option value="dp_50" @selected(old('payment_scheme') === 'dp_50')>DP 50%</option>
                                        </select>
                                        @error('payment_scheme')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label" for="payment_method">Metode bayar <span class="text-danger">*</span></label>
                                        <select class="form-select @error('payment_method') is-invalid @enderror" id="payment_method" name="payment_method" required>
                                            @foreach ($methodLabels as $value => $label)
                                                <option value="{{ $value }}" @selected(old('payment_method', 'cash') === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @error('payment_method')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="alert alert-light border mb-0 fs-7">
                                        Total tagihan dihitung otomatis oleh sistem (tarif weekday/weekend, high season, pajak)
                                        dan muncul pada detail booking setelah disimpan.
                                    </div>
                                </div>
                                <div class="card-footer d-flex gap-2">
                                    <button type="submit" class="btn btn-primary flex-1">Simpan &amp; Check-in Langsung</button>
                                    <a href="{{ route('staff.front-desk.index') }}" class="btn btn-light">Batal</a>
                                </div>
                            </div>

                            <div class="alert alert-info fs-7 mb-0">
                                <strong>Catatan:</strong> walk-in selalu langsung check-in. Pembayaran dicatat sukses di meja resepsionis.
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Filter nomor kamar sesuai tipe yang dipilih.
        (function () {
            var type = document.getElementById('room_type_id');
            var room = document.getElementById('room_id');
            var options = Array.prototype.slice.call(room.querySelectorAll('option[data-room-type]'));

            function sync() {
                var current = type.value;
                var firstVisible = null;

                options.forEach(function (opt) {
                    var match = current !== '' && opt.dataset.roomType === current;
                    opt.hidden = !match;
                    opt.disabled = !match;
                    if (match && !firstVisible) firstVisible = opt;
                });

                if (room.value && room.selectedOptions[0] && room.selectedOptions[0].disabled) {
                    room.value = '';
                }
                if (!room.value && firstVisible) room.value = firstVisible.value;
            }

            type.addEventListener('change', sync);
            sync();
        })();

        // Qty add-on aktif hanya bila checkbox dicentang.
        document.querySelectorAll('.addon-check').forEach(function (box) {
            var qty = document.getElementById(box.dataset.target);
            function sync() { qty.disabled = !box.checked; }
            box.addEventListener('change', sync);
            sync();
        });

        // Ringkasan biaya real-time (tarif dasar + add-on + pajak).
        (function () {
            var typeSelect = document.getElementById('room_type_id');
            var inDate = document.getElementById('check_in_date');
            var outDate = document.getElementById('check_out_date');
            var adultsInput = document.getElementById('adults');
            var scheme = document.getElementById('payment_scheme');
            var taxRate = {{ (float) config('booking.tax_rate') + (float) config('booking.service_charge_rate') }} / 100;

            function money(value) {
                return 'Rp ' + Math.round(value).toLocaleString('id-ID');
            }

            function nights() {
                var start = new Date(inDate.value);
                var end = new Date(outDate.value);

                if (!inDate.value || !outDate.value || isNaN(start) || isNaN(end) || end <= start) {
                    return 0;
                }

                return Math.round((end - start) / 86400000);
            }

            function recalc() {
                var totalNights = nights();
                var option = typeSelect.selectedOptions[0];
                var basePrice = option ? parseFloat(option.dataset.basePrice || '0') : 0;
                var adults = Math.max(1, parseInt(adultsInput.value || '1', 10));
                var roomTotal = basePrice * totalNights;
                var addonTotal = 0;

                document.querySelectorAll('.addon-check:checked').forEach(function (box) {
                    var qty = document.getElementById(box.dataset.target);
                    if (!qty) return;

                    var multiplier = qty.dataset.addonUnit === 'per_night'
                        ? totalNights
                        : (qty.dataset.addonUnit === 'per_person' ? adults : 1);

                    addonTotal += parseFloat(qty.dataset.addonPrice || '0')
                        * Math.max(1, parseInt(qty.value || '1', 10)) * multiplier;
                });

                var tax = (roomTotal + addonTotal) * taxRate;
                var total = roomTotal + addonTotal + tax;
                var due = scheme.value === 'dp_50' ? total / 2 : total;

                document.querySelector('[data-sum-nights]').textContent = totalNights;
                document.querySelector('[data-sum-room]').textContent = money(roomTotal);
                document.querySelector('[data-sum-addons]').textContent = money(addonTotal);
                document.querySelector('[data-sum-tax]').textContent = money(tax);
                document.querySelector('[data-sum-total]').textContent = money(total);
                document.querySelector('[data-sum-due]').textContent = money(due);
            }

            document.addEventListener('input', recalc);
            document.addEventListener('change', recalc);
            recalc();
        })();
    </script>
@endpush
