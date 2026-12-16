@extends('landing.layouts.app')

@section('title', 'Checkout Pemesanan — The Manuk')

@section('content')
    @php
        $nights = count($priceBreakdown->nights);
        $rooms = (int) ($filters['rooms'] ?? 1);
        $adults = (int) ($filters['adults'] ?? 1);
        $selectedAddons = old('addons', []);
        $currentScheme = old('payment_scheme', $booking->payment_scheme ?? 'full');
        $bookForOther = (bool) old('book_for_other', false);
        $addonMultiplier = [
            'per_night' => $nights,
            'per_person' => max(1, $adults),
            'fixed' => 1,
        ];
        $hotelFolders = ['standard-room', 'deluxe-room', 'family-room', 'suite-room'];
        $slug = in_array($roomType->slug, $hotelFolders, true) ? $roomType->slug : 'deluxe-room';
        $primaryImg = $roomType->images->firstWhere('is_primary', true) ?? $roomType->images->first();
        $thumbUrl = $primaryImg
            ? asset('storage/' . $primaryImg->image_path)
            : asset("landing/images/hotel/{$slug}/kamar-1-utama.webp");
    @endphp

    <main>
        <section class="relative pt-100 pb-50">
            <div class="gradient-edge-bottom color op-3"></div>

            <div class="container relative z-2">
                <div class="row g-3 align-items-end mb-4">
                    <div class="col-lg-8">
                        <div class="subtitle s2 mb-2">Checkout</div>
                        <h1 class="mb-0">Selesaikan Pemesanan Anda</h1>
                    </div>
                    <div class="col-lg-4 text-lg-end text-muted fs-14">
                        <i class="icofont-lock me-1 id-color"></i>Data Anda aman &amp; terenkripsi
                    </div>
                </div>

                {{-- Indikator langkah checkout --}}
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <span class="hn-step-pill is-done"><i class="icofont-check-circled"></i>1. Pilih Kamar</span>
                    <span class="hn-step-pill is-current"><i class="icofont-edit"></i>2. Data &amp; Layanan</span>
                    <span class="hn-step-pill"><i class="icofont-credit-card"></i>3. Pembayaran</span>
                    <span class="hn-step-pill"><i class="icofont-file-document"></i>4. Invoice</span>
                </div>

                @if (session('error'))
                    <div class="alert alert-danger fs-14">{{ session('error') }}</div>
                @endif

                <form action="{{ route('booking.store') }}" method="POST" id="checkout-form">
                    @csrf
                    <input type="hidden" name="room_type_id" value="{{ $roomType->id }}">
                    <input type="hidden" name="check_in_date" value="{{ $filters['check_in_date'] }}">
                    <input type="hidden" name="check_out_date" value="{{ $filters['check_out_date'] }}">
                    <input type="hidden" name="rooms" value="{{ $rooms }}">
                    <input type="hidden" name="adults" value="{{ $adults }}">
                    <input type="hidden" name="children" value="{{ (int) ($filters['children'] ?? 0) }}">

                    <div class="row g-4">
                        <div class="col-lg-8">
                            {{-- Langkah 1: ringkasan menginap --}}
                            <div class="bg-white rounded-1 p-4 shadow-soft mb-4">
                                <h5 class="mb-3"><span class="id-color">1.</span> Ringkasan Menginap</h5>
                                <div class="row g-3 align-items-center">
                                    <div class="col-sm-4">
                                        <img src="{{ $thumbUrl }}" alt="{{ $roomType->name }}"
                                            class="w-100 rounded-1" style="height: 120px; object-fit: cover;">
                                    </div>
                                    <div class="col-sm-8">
                                        <div class="row g-3 fs-14">
                                            <div class="col-12">
                                                <span class="text-muted d-block fs-12">Tipe kamar</span>
                                                <strong class="fs-16 text-dark">{{ $roomType->name }}</strong>
                                            </div>
                                            <div class="col-6 col-sm-6">
                                                <span class="text-muted d-block fs-12">Check-in</span>
                                                <strong>{{ \Illuminate\Support\Carbon::parse($filters['check_in_date'])->locale('id')->translatedFormat('d M Y') }}</strong>
                                            </div>
                                            <div class="col-6 col-sm-6">
                                                <span class="text-muted d-block fs-12">Check-out</span>
                                                <strong>{{ \Illuminate\Support\Carbon::parse($filters['check_out_date'])->locale('id')->translatedFormat('d M Y') }}</strong>
                                            </div>
                                            <div class="col-4">
                                                <span class="text-muted d-block fs-12">Durasi</span>
                                                <strong>{{ $nights }} malam</strong>
                                            </div>
                                            <div class="col-4">
                                                <span class="text-muted d-block fs-12">Unit</span>
                                                <strong>{{ $rooms }} kamar</strong>
                                            </div>
                                            <div class="col-4">
                                                <span class="text-muted d-block fs-12">Tamu</span>
                                                <strong>{{ $adults }} dws, {{ (int) ($filters['children'] ?? 0) }} ank</strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                @if (isset($availableRooms) && $availableRooms->isNotEmpty())
                                    <div class="border-top mt-3 pt-3">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                                            <span class="fw-600 fs-14 text-dark">
                                                <i class="icofont-key me-1 id-color"></i>Pilih Nomor Kamar ({{ $rooms }} unit)
                                            </span>
                                            <small class="text-muted">Kamar tersedia pada kategori {{ $roomType->name }}</small>
                                        </div>
                                        <div class="d-flex flex-wrap gap-2">
                                            @foreach ($availableRooms as $unit)
                                                @php
                                                    $selectable = (bool) ($unit['is_selectable'] ?? true);
                                                @endphp
                                                <label class="hn-choice-card py-2 px-3 fs-13 mb-0 d-inline-flex align-items-center gap-2 {{ $selectable ? '' : 'bg-light opacity-50' }}"
                                                    style="{{ $selectable ? '' : 'cursor: not-allowed;' }}">
                                                    <input type="{{ $rooms === 1 ? 'radio' : 'checkbox' }}" class="form-check-input mt-0 checkout-room-checkbox"
                                                        name="room_ids[]" value="{{ $unit['id'] }}"
                                                        @disabled(!$selectable)
                                                        @checked($selectable && in_array((int) $unit['id'], $selectedRoomIds ?? [], true))>
                                                    <span class="fw-600 text-dark">Kamar {{ $unit['room_number'] }}</span>
                                                    <small class="text-muted">(Lt. {{ $unit['floor'] }})</small>
                                                    @if (!$selectable && !empty($unit['unavailable_reason']))
                                                        <span class="badge bg-secondary fs-11 fw-normal">{{ $unit['unavailable_reason'] }}</span>
                                                    @endif
                                                </label>
                                            @endforeach
                                        </div>
                                        @error('room_ids')
                                            <div class="text-danger fs-13 mt-2">{{ $message }}</div>
                                        @enderror
                                    </div>
                                @endif
                            </div>

                            {{-- Langkah 2: data pemesan --}}
                            <div class="bg-white rounded-1 p-4 shadow-soft mb-4">
                                <h5 class="mb-3"><span class="id-color">2.</span> Data Pemesan</h5>

                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" value="1" id="book_for_other"
                                        name="book_for_other" @checked($bookForOther)>
                                    <label class="form-check-label fs-14" for="book_for_other">Pesan untuk orang lain</label>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="customer_name" class="fw-600 fs-14 mb-1 d-block">Nama lengkap</label>
                                        <input type="text" id="customer_name" name="customer_name"
                                            class="form-control @error('customer_name') is-invalid @enderror"
                                            value="{{ old('customer_name', $booking->customer_name) }}" required>
                                        @error('customer_name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="customer_phone" class="fw-600 fs-14 mb-1 d-block">Nomor WhatsApp</label>
                                        <input type="text" id="customer_phone" name="customer_phone"
                                            class="form-control @error('customer_phone') is-invalid @enderror"
                                            value="{{ old('customer_phone', $booking->customer_phone) }}" required>
                                        @error('customer_phone')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="customer_email" class="fw-600 fs-14 mb-1 d-block">Email</label>
                                        <input type="email" id="customer_email" name="customer_email"
                                            class="form-control @error('customer_email') is-invalid @enderror"
                                            value="{{ old('customer_email', $booking->customer_email) }}" required>
                                        @error('customer_email')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="notes" class="fw-600 fs-14 mb-1 d-block">Catatan (opsional)</label>
                                        <input type="text" id="notes" name="notes" class="form-control"
                                            value="{{ old('notes') }}" maxlength="500"
                                            placeholder="Permintaan khusus, tiba malam, dll.">
                                    </div>
                                </div>
                            </div>

                            {{-- Langkah 3: add-on --}}
                            <div class="bg-white rounded-1 p-4 shadow-soft mb-4">
                                <h5 class="mb-3"><span class="id-color">3.</span> Layanan Tambahan</h5>

                                @forelse ($addons as $addon)
                                    @php
                                        $multiplier = $addonMultiplier[$addon->unit_type] ?? 1;
                                        $unitLabel = match ($addon->unit_type) {
                                            'per_night' => 'per malam',
                                            'per_person' => 'per orang',
                                            default => 'sekali',
                                        };
                                    @endphp
                                    <div class="d-flex align-items-center justify-content-between border-bottom py-3 gap-3">
                                        <div class="fs-14">
                                            <strong class="text-dark">{{ $addon->name }}</strong>
                                            <span class="text-muted d-block fs-13">
                                                Rp {{ number_format((float) $addon->price, 0, ',', '.') }} {{ $unitLabel }}
                                            </span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fs-12 text-muted">Jumlah</span>
                                            <input type="number" name="addons[{{ $addon->id }}]"
                                                class="form-control form-control-sm text-center" style="width: 82px;"
                                                min="0" max="5" value="{{ (int) ($selectedAddons[$addon->id] ?? 0) }}"
                                                data-addon-price="{{ (float) $addon->price }}"
                                                data-addon-multiplier="{{ $multiplier }}">
                                        </div>
                                    </div>
                                @empty
                                    <p class="fs-14 text-muted mb-0">Belum ada layanan tambahan.</p>
                                @endforelse
                            </div>

                            {{-- Langkah 4: kode promo --}}
                            <div class="bg-white rounded-1 p-4 shadow-soft mb-4">
                                <h5 class="mb-3"><span class="id-color">4.</span> Kode Promo</h5>
                                <div class="d-flex gap-2">
                                    <input type="text" id="voucher_code" name="voucher_code" class="form-control text-uppercase"
                                        value="{{ old('voucher_code') }}" placeholder="Contoh: STAYCATION10 atau NATARU25"
                                        maxlength="50">
                                    <button type="button" id="apply-voucher"
                                        class="btn-main btn-line fx-slide text-nowrap"><span>Terapkan</span></button>
                                </div>
                                <div id="voucher-message" class="fs-13 mt-2"></div>
                                @error('voucher_code')
                                    <div class="text-danger fs-13 mt-2">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Langkah 5: skema pembayaran --}}
                            <div class="bg-white rounded-1 p-4 shadow-soft">
                                <h5 class="mb-3"><span class="id-color">5.</span> Skema Pembayaran</h5>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="hn-choice-card d-block h-100 mb-0" for="scheme-full">
                                            <div class="form-check mb-0">
                                                <input class="form-check-input" type="radio" name="payment_scheme"
                                                    id="scheme-full" value="full" @checked($currentScheme === 'full')>
                                                <span class="form-check-label d-block">
                                                    <strong class="d-block text-dark">Bayar Lunas</strong>
                                                    <span class="fs-13 text-muted">Selesaikan seluruh pembayaran sekarang dan check-in lebih cepat.</span>
                                                </span>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="hn-choice-card d-block h-100 mb-0" for="scheme-dp">
                                            <div class="form-check mb-0">
                                                <input class="form-check-input" type="radio" name="payment_scheme"
                                                    id="scheme-dp" value="dp_50" @checked($currentScheme === 'dp_50')>
                                                <span class="form-check-label d-block">
                                                    <strong class="d-block text-dark">DP 50%</strong>
                                                    <span class="fs-13 text-muted">Bayar separuh sekarang untuk kunci kamar, sisanya saat check-in.</span>
                                                </span>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Ringkasan biaya sticky --}}
                        <div class="col-lg-4">
                            <div class="position-sticky" style="top: 100px;">
                                <div class="bg-white rounded-1 p-4 shadow-soft">
                                    <h5 class="mb-3 pb-2 border-bottom">Ringkasan Biaya</h5>

                                    <div class="d-flex justify-content-between fs-14 mb-2">
                                        <span class="text-muted">Subtotal kamar</span>
                                        <span id="sum-subtotal" class="fw-600">Rp {{ number_format($priceBreakdown->subtotal, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between fs-14 mb-2">
                                        <span class="text-muted">Layanan tambahan</span>
                                        <span id="sum-addons" class="fw-600">Rp 0</span>
                                    </div>
                                    <div class="d-flex justify-content-between fs-14 mb-2">
                                        <span class="text-muted">Diskon</span>
                                        <span id="sum-discount" class="text-success fw-600">− Rp 0</span>
                                    </div>
                                    <div class="d-flex justify-content-between fs-14 mb-3">
                                        <span class="text-muted">Pajak &amp; layanan</span>
                                        <span id="sum-tax" class="fw-600">Rp {{ number_format($priceBreakdown->taxAmount, 0, ',', '.') }}</span>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center border-top pt-3">
                                        <span class="fw-600 text-dark">Total</span>
                                        <span class="fw-bold fs-22 id-color" id="sum-total">
                                            Rp {{ number_format($priceBreakdown->totalAmount, 0, ',', '.') }}
                                        </span>
                                    </div>
                                    <div class="bg-light rounded-1 p-3 mt-3">
                                        <div class="d-flex justify-content-between fs-14">
                                            <span class="text-dark">Bayar sekarang</span>
                                            <span class="fw-bold text-dark" id="sum-due">
                                                Rp {{ number_format($priceBreakdown->dpAmount, 0, ',', '.') }}
                                            </span>
                                        </div>
                                        <div class="d-flex justify-content-between fs-13 text-muted mt-1">
                                            <span>Sisa pelunasan</span>
                                            <span id="sum-remaining">Rp {{ number_format($priceBreakdown->remainingAmount, 0, ',', '.') }}</span>
                                        </div>
                                    </div>

                                    <button type="submit" id="submit-booking" class="btn-main fx-slide w-100 mt-3">
                                        <span>Buat Pesanan</span>
                                    </button>
                                    <small class="text-muted d-block mt-2">
                                        Dengan menekan tombol ini Anda menyetujui kebijakan reschedule &amp; pembatalan hotel.
                                        Total final dihitung ulang di server.
                                    </small>
                                </div>

                                <a href="{{ route('rooms.show', ['roomType' => $roomType->slug] + $filters) }}"
                                    class="btn-main btn-line fx-slide w-100 mt-3"><span>Ubah Pilihan</span></a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    </main>

@endsection

@push('scripts')
<script>
    // Pratinjau biaya memakai endpoint price-quote yang sama dengan PricingService,
    // sehingga total yang terlihat sebelum memesan identik dengan total final.
    (function () {
        var quoteUrl = '{{ route('api.price-quote') }}';
        try {
            quoteUrl = new URL(quoteUrl, window.location.origin).pathname;
        } catch (e) {
            quoteUrl = '/api/price-quote';
        }

        var form = document.getElementById('checkout-form');
        var voucherInput = document.getElementById('voucher_code');
        var message = document.getElementById('voucher-message');
        var submitButton = document.getElementById('submit-booking');
        var debounceTimer = null;

        var baseParams = {
            room_type_id: '{{ $roomType->id }}',
            check_in_date: '{{ $filters['check_in_date'] }}',
            check_out_date: '{{ $filters['check_out_date'] }}',
            rooms: '{{ $rooms }}',
            adults: '{{ $adults }}',
        };

        function rupiah(value) {
            return 'Rp ' + Math.round(Number(value) || 0).toLocaleString('id-ID');
        }

        function setText(id, value) {
            var el = document.getElementById(id);
            if (el) el.textContent = value;
        }

        function selectedAddons() {
            var result = {};

            document.querySelectorAll('[data-addon-price]').forEach(function (input) {
                var qty = parseInt(input.value || '0', 10);
                if (qty > 0) result[input.name] = qty;
            });

            return result;
        }

        function render(data) {
            setText('sum-subtotal', rupiah(data.subtotal));
            setText('sum-addons', rupiah(data.addon_total));
            setText('sum-discount', '− ' + rupiah(data.discount));
            setText('sum-tax', rupiah(data.tax));
            setText('sum-total', rupiah(data.total));
            setText('sum-due', rupiah(data.dp));
            setText('sum-remaining', rupiah(data.remaining));
        }

        function showVoucher(data) {
            if (!message) return;

            var voucher = data.voucher || {};
            var valid = !!voucher.valid;

            message.className = 'fs-13 mt-2 ' + (valid ? 'text-success' : 'text-danger');
            message.textContent = voucher.message || (valid ? 'Voucher berhasil diterapkan.' : 'Voucher tidak valid.');
        }

        function refresh(withVoucherMessage) {
            var params = new URLSearchParams(baseParams);
            var scheme = document.querySelector('input[name="payment_scheme"]:checked');

            if (scheme) params.set('payment_scheme', scheme.value);

            var code = voucherInput ? voucherInput.value.trim() : '';
            if (code) params.set('voucher_code', code);

            var addons = selectedAddons();
            Object.keys(addons).forEach(function (key) {
                var match = /^addons\[(\d+)\]$/.exec(key);
                if (match) params.set('addons[' + match[1] + ']', addons[key]);
            });

            fetch(quoteUrl + '?' + params.toString(), {
                headers: { 'Accept': 'application/json' },
            })
                .then(function (response) {
                    if (!response.ok) throw new Error('HTTP ' + response.status);
                    return response.json();
                })
                .then(function (data) {
                    render(data);
                    if (withVoucherMessage) showVoucher(data);
                })
                .catch(function (error) {
                    if (withVoucherMessage && message) {
                        message.className = 'fs-13 mt-2 text-danger';
                        message.textContent = error && error.message === 'HTTP 419'
                            ? 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.'
                            : 'Gagal menghitung total. Coba lagi.';
                    }
                });
        }

        function scheduleRefresh(withVoucherMessage) {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                refresh(withVoucherMessage);
            }, 250);
        }

        document.querySelectorAll('[data-addon-price]').forEach(function (input) {
            input.addEventListener('input', function () {
                scheduleRefresh(!!(voucherInput && voucherInput.value.trim()));
            });
        });

        document.querySelectorAll('input[name="payment_scheme"]').forEach(function (input) {
            input.addEventListener('change', function () {
                refresh(false);
            });
        });

        if (voucherInput) {
            voucherInput.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    refresh(true);
                }
            });
        }

        document.getElementById('apply-voucher').addEventListener('click', function () {
            if (!voucherInput.value.trim()) {
                message.className = 'fs-13 mt-2 text-danger';
                message.textContent = 'Masukkan kode voucher terlebih dahulu.';
                return;
            }

            refresh(true);
        });

        // Batasi pilihan nomor kamar sesuai jumlah kamar pesanan.
        var maxCheckoutRooms = {{ $rooms }};
        var checkoutRoomBoxes = Array.prototype.slice.call(document.querySelectorAll('.checkout-room-checkbox'));
        if (checkoutRoomBoxes.length) {
            checkoutRoomBoxes.forEach(function (box) {
                box.addEventListener('change', function () {
                    var checked = checkoutRoomBoxes.filter(function (b) { return b.checked; });
                    if (checked.length > maxCheckoutRooms) {
                        if (maxCheckoutRooms === 1) {
                            checkoutRoomBoxes.forEach(function (b) { if (b !== box) b.checked = false; });
                        } else {
                            box.checked = false;
                        }
                    }
                });
            });
        }

        // Cegah submit ganda sekaligus pulihkan tombol jika kembali lewat back/bfcache.
        form.addEventListener('submit', function (event) {
            if (checkoutRoomBoxes.length) {
                var chosenCount = checkoutRoomBoxes.filter(function (b) { return b.checked; }).length;
                if (chosenCount !== maxCheckoutRooms) {
                    event.preventDefault();
                    alert('Silakan pilih tepat ' + maxCheckoutRooms + ' nomor kamar terlebih dahulu.');
                    return;
                }
            }
            submitButton.disabled = true;
            var label = submitButton.querySelector('span');
            if (label) label.textContent = 'Memproses...';
        });

        window.addEventListener('pageshow', function () {
            submitButton.disabled = false;
            var label = submitButton.querySelector('span');
            if (label) label.textContent = 'Buat Pesanan';
        });

        // old() input / kode voucher yang sudah diisi: hitung ulang dari server.
        if (voucherInput && voucherInput.value.trim()) {
            refresh(true);
        } else if (Object.keys(selectedAddons()).length > 0) {
            refresh(false);
        }
    })();
</script>
@endpush
