@extends('landing.layouts.app')

@section('content')
    @php
        $nights = count($priceBreakdown->nights);
        $rooms = (int) ($filters['rooms'] ?? 1);
        $adults = (int) ($filters['adults'] ?? 1);
        // Rasio pajak dari breakdown backend agar preview JS memakai angka yang sama.
        $taxRate = $priceBreakdown->subtotal > 0
            ? $priceBreakdown->taxAmount / $priceBreakdown->subtotal
            : 0;
        $selectedAddons = old('addons', []);
        $currentScheme = old('payment_scheme', $booking->payment_scheme ?? 'full');
        $bookForOther = (bool) old('book_for_other', false);
        $addonMultiplier = [
            'per_night' => $nights,
            'per_person' => max(1, $adults),
            'fixed' => 1,
        ];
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

                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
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
                                <div class="row g-3 fs-14">
                                    <div class="col-sm-6"><span class="text-muted d-block">Tipe kamar</span>
                                        <strong>{{ $roomType->name }}</strong></div>
                                    <div class="col-sm-3"><span class="text-muted d-block">Check-in</span>
                                        <strong>{{ \Illuminate\Support\Carbon::parse($filters['check_in_date'])->locale('id')->translatedFormat('d M Y') }}</strong>
                                    </div>
                                    <div class="col-sm-3"><span class="text-muted d-block">Check-out</span>
                                        <strong>{{ \Illuminate\Support\Carbon::parse($filters['check_out_date'])->locale('id')->translatedFormat('d M Y') }}</strong>
                                    </div>
                                    <div class="col-sm-3"><span class="text-muted d-block">Malam</span>
                                        <strong>{{ $nights }} malam</strong></div>
                                    <div class="col-sm-3"><span class="text-muted d-block">Kamar</span>
                                        <strong>{{ $rooms }} kamar</strong></div>
                                    <div class="col-sm-3"><span class="text-muted d-block">Tamu</span>
                                        <strong>{{ $adults }} dewasa, {{ (int) ($filters['children'] ?? 0) }} anak</strong>
                                    </div>
                                </div>
                            </div>

                            {{-- Langkah 2: data pemesan --}}
                            <div class="bg-white rounded-1 p-4 shadow-soft mb-4">
                                <h5 class="mb-3"><span class="id-color">2.</span> Data Pemesan</h5>

                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" value="1" id="book_for_other"
                                        name="book_for_other" @checked($bookForOther)>
                                    <label class="form-check-label" for="book_for_other">Pesan untuk orang lain</label>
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
                                    <div class="d-flex align-items-center justify-content-between border-bottom py-2">
                                        <div class="fs-14">
                                            <strong>{{ $addon->name }}</strong>
                                            <span class="text-muted d-block">
                                                Rp {{ number_format((float) $addon->price, 0, ',', '.') }} {{ $unitLabel }}
                                            </span>
                                        </div>
                                        <input type="number" name="addons[{{ $addon->id }}]"
                                            class="form-control form-control-sm" style="width: 90px;"
                                            min="0" max="5" value="{{ (int) ($selectedAddons[$addon->id] ?? 0) }}"
                                            data-addon-price="{{ (float) $addon->price }}"
                                            data-addon-multiplier="{{ $multiplier }}">
                                    </div>
                                @empty
                                    <p class="fs-14 text-muted mb-0">Belum ada layanan tambahan.</p>
                                @endforelse
                            </div>

                            {{-- Langkah 4: kode promo --}}
                            <div class="bg-white rounded-1 p-4 shadow-soft mb-4">
                                <h5 class="mb-3"><span class="id-color">4.</span> Kode Promo</h5>
                                <div class="d-flex gap-2">
                                    <input type="text" id="voucher_code" name="voucher_code" class="form-control"
                                        value="{{ old('voucher_code') }}" placeholder="Contoh: NATARU25"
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

                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="payment_scheme" id="scheme-dp"
                                        value="dp_50" @checked($currentScheme === 'dp_50')>
                                    <label class="form-check-label" for="scheme-dp">
                                        <strong>DP 50%</strong> — bayar separuh sekarang, sisanya saat check-in.
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_scheme" id="scheme-full"
                                        value="full" @checked($currentScheme === 'full')>
                                    <label class="form-check-label" for="scheme-full">
                                        <strong>Bayar Lunas</strong> — selesaikan seluruh pembayaran sekarang.
                                    </label>
                                </div>
                            </div>
                        </div>

                        {{-- Ringkasan biaya sticky --}}
                        <div class="col-lg-4">
                            <div class="position-sticky" style="top: 110px;">
                                <div class="bg-white rounded-1 p-4 shadow-soft">
                                    <h5 class="mb-3">Ringkasan Biaya</h5>

                                    <div class="d-flex justify-content-between fs-14 mb-1">
                                        <span>Subtotal kamar</span>
                                        <span id="sum-subtotal">Rp {{ number_format($priceBreakdown->subtotal, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between fs-14 mb-1">
                                        <span>Layanan tambahan</span>
                                        <span id="sum-addons">Rp 0</span>
                                    </div>
                                    <div class="d-flex justify-content-between fs-14 mb-1">
                                        <span>Diskon</span>
                                        <span id="sum-discount" class="text-success">− Rp 0</span>
                                    </div>
                                    <div class="d-flex justify-content-between fs-14 mb-2">
                                        <span>Pajak &amp; layanan</span>
                                        <span id="sum-tax">Rp {{ number_format($priceBreakdown->taxAmount, 0, ',', '.') }}</span>
                                    </div>

                                    <div class="d-flex justify-content-between border-top pt-3">
                                        <span class="fw-600">Total</span>
                                        <span class="fw-bold fs-20 id-color" id="sum-total">
                                            Rp {{ number_format($priceBreakdown->totalAmount, 0, ',', '.') }}
                                        </span>
                                    </div>
                                    <div class="d-flex justify-content-between fs-14 mt-1">
                                        <span>Bayar sekarang</span>
                                        <span class="fw-bold" id="sum-due">
                                            Rp {{ number_format($priceBreakdown->dpAmount, 0, ',', '.') }}
                                        </span>
                                    </div>
                                    <div class="d-flex justify-content-between fs-14 text-muted">
                                        <span>Sisa pelunasan</span>
                                        <span id="sum-remaining">Rp {{ number_format($priceBreakdown->remainingAmount, 0, ',', '.') }}</span>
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

<script>
    // Preview biaya di sisi klien. Angka final tetap dihitung BookingService.
    (function () {
            var subtotal = {{ (float) $priceBreakdown->subtotal }};
            var taxRate = {{ (float) $taxRate }};
            var discount = {{ (float) $priceBreakdown->discountAmount }};

            function rupiah(value) {
                return 'Rp ' + Math.round(value).toLocaleString('id-ID');
            }

            function compute() {
                var addonTotal = 0;

                document.querySelectorAll('[data-addon-price]').forEach(function (input) {
                    var qty = parseInt(input.value || '0', 10);
                    if (qty > 0) {
                        addonTotal += parseFloat(input.dataset.addonPrice)
                            * parseFloat(input.dataset.addonMultiplier) * qty;
                    }
                });

                var taxable = Math.max(0, subtotal + addonTotal - discount);
                var tax = taxable * taxRate;
                var total = taxable + tax;
                var scheme = document.querySelector('input[name="payment_scheme"]:checked').value;
                var due = scheme === 'dp_50' ? total / 2 : total;

                document.getElementById('sum-addons').textContent = rupiah(addonTotal);
                document.getElementById('sum-discount').textContent = '− ' + rupiah(discount);
                document.getElementById('sum-tax').textContent = rupiah(tax);
                document.getElementById('sum-total').textContent = rupiah(total);
                document.getElementById('sum-due').textContent = rupiah(due);
                document.getElementById('sum-remaining').textContent = rupiah(total - due);
            }

            document.querySelectorAll('[data-addon-price], input[name="payment_scheme"]')
                .forEach(function (el) { el.addEventListener('change', compute); });

            // Validasi voucher via JSON endpoint (KONTRAK-DATA §9.2).
            // Path relatif agar tetap benar meski APP_URL berbeda dengan alamat browser.
            var voucherEndpoint = '{{ route('api.vouchers.validate') }}';
            try {
                voucherEndpoint = new URL(voucherEndpoint, window.location.origin).pathname;
            } catch (e) {
                voucherEndpoint = '/api/vouchers/validate';
            }

            document.getElementById('apply-voucher').addEventListener('click', function () {
                var code = document.getElementById('voucher_code').value.trim();
                var message = document.getElementById('voucher-message');

                if (!code) {
                    message.className = 'fs-13 mt-2 text-danger';
                    message.textContent = 'Masukkan kode voucher terlebih dahulu.';
                    return;
                }

                var addonTotal = 0;
                document.querySelectorAll('[data-addon-price]').forEach(function (input) {
                    var qty = parseInt(input.value || '0', 10);
                    if (qty > 0) {
                        addonTotal += parseFloat(input.dataset.addonPrice)
                            * parseFloat(input.dataset.addonMultiplier) * qty;
                    }
                });

                fetch(voucherEndpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ code: code, subtotal: subtotal + addonTotal }),
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('HTTP ' + response.status);
                        }
                        return response.json();
                    })
                    .then(function (data) {
                        if (data.valid) {
                            discount = data.discount;
                            message.className = 'fs-13 mt-2 text-success';
                        } else {
                            discount = 0;
                            message.className = 'fs-13 mt-2 text-danger';
                        }

                        message.textContent = data.message;
                        compute();
                    })
                    .catch(function (error) {
                        discount = 0;
                        message.className = 'fs-13 mt-2 text-danger';
                        message.textContent = error && error.message === 'HTTP 419'
                            ? 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.'
                            : 'Gagal memvalidasi voucher. Coba lagi.';
                        compute();
                    });
            });

            // Cegah submit ganda.
            document.getElementById('checkout-form').addEventListener('submit', function () {
                var button = document.getElementById('submit-booking');
                button.disabled = true;
                button.querySelector('span').textContent = 'Memproses...';
            });

        compute();
    })();
</script>

