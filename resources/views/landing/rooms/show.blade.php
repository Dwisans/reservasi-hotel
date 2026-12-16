@extends('landing.layouts.app')

@section('title', $roomType->name . ' — The Manuk')

@section('content')
    @php
        $hotelFolders = ['standard-room', 'deluxe-room', 'family-room', 'suite-room'];
        $slug = in_array($roomType->slug, $hotelFolders, true) ? $roomType->slug : 'deluxe-room';

        $angleLabels = [
            'utama' => 'Area Utama',
            'balkon' => 'Area Balkon',
            'mandi' => 'Kamar Mandi',
            'masuk' => 'Area Masuk',
        ];

        $galleryItems = [];
        if ($roomType->images->count() > 0) {
            foreach ($roomType->images as $idx => $image) {
                $label = 'Foto ' . ($idx + 1);
                if (preg_match('/kamar-(\d+)-(utama|balkon|mandi|masuk)/i', $image->image_path, $m)) {
                    $baseLabel = $angleLabels[strtolower($m[2])] ?? ('Foto ' . ($idx + 1));
                    $label = ((int) $m[1]) > 1 ? $baseLabel . ' · Unit ' . $m[1] : $baseLabel;
                }
                $galleryItems[] = [
                    'url' => $image->url(),
                    'label' => $label,
                ];
            }
        } else {
            // Fallback bila belum ada baris foto di database.
            foreach ([1, 2] as $unitNo) {
                foreach ($angleLabels as $areaKey => $areaLabel) {
                    $relPath = "landing/images/hotel/{$slug}/kamar-{$unitNo}-{$areaKey}.webp";
                    if (file_exists(public_path($relPath))) {
                        $galleryItems[] = [
                            'url' => asset($relPath),
                            'label' => $unitNo === 1 ? $areaLabel : $areaLabel . ' · Unit ' . $unitNo,
                        ];
                    }
                }
            }
        }

        if ($galleryItems === []) {
            $galleryItems[] = [
                'url' => asset('landing/images/hotel/deluxe-room/kamar-1-utama.webp'),
                'label' => 'Area Utama',
            ];
        }

        $primary = $roomType->images->firstWhere('is_primary', true) ?? $roomType->images->first();
        $heroUrl = $primary ? $primary->url() : $galleryItems[0]['url'];
        $heroLabel = $galleryItems[0]['label'];

        $nightLabel = ['weekday' => 'Weekday', 'weekend' => 'Weekend', 'season' => 'High Season'];
        $query = array_filter([
            'check_in_date' => $filters['check_in_date'] ?? null,
            'check_out_date' => $filters['check_out_date'] ?? null,
            'rooms' => $filters['rooms'] ?? null,
            'adults' => $filters['adults'] ?? null,
            'children' => $filters['children'] ?? null,
        ]);
    @endphp

    <main>
        <section class="relative pt-100 pb-50">
            <div class="gradient-edge-bottom color op-3"></div>

            <div class="container relative z-2">
                <nav class="fs-14 text-muted mb-3 d-flex align-items-center flex-wrap gap-2">
                    <a href="{{ route('home') }}" class="text-muted">Beranda</a>
                    <i class="icofont-rounded-right fs-12"></i>
                    <a href="{{ route('rooms.index') }}" class="text-muted">Katalog Kamar</a>
                    <i class="icofont-rounded-right fs-12"></i>
                    <span class="text-dark fw-600">{{ $roomType->name }}</span>
                </nav>

                <div class="row g-4">
                    {{-- Galeri, info, dan fasilitas --}}
                    <div class="col-lg-8">
                        {{-- Foto Utama + Label Sudut --}}
                        <div class="bg-white rounded-1 p-3 shadow-soft mb-4">
                            <div class="relative overflow-hidden rounded-1 mb-3">
                                <img id="room-hero-image" src="{{ $heroUrl }}" class="w-100"
                                    alt="{{ $roomType->name }}"
                                    style="height: 440px; object-fit: cover; cursor: zoom-in;"
                                    data-bs-toggle="modal" data-bs-target="#roomLightboxModal">
                                <span id="room-hero-caption"
                                    class="abs bottom-0 start-0 m-3 badge bg-dark bg-opacity-75 text-white px-3 py-2 fs-13 fw-normal">
                                    <i class="icofont-image me-1"></i>{{ $heroLabel }}
                                </span>
                                <button type="button"
                                    class="abs bottom-0 end-0 m-3 btn btn-sm btn-light shadow-sm"
                                    data-bs-toggle="modal" data-bs-target="#roomLightboxModal">
                                    <i class="icofont-expand me-1"></i>Perbesar ({{ count($galleryItems) }} Foto)
                                </button>
                            </div>

                            {{-- Thumbnail Interaktif --}}
                            <div class="row g-2">
                                @foreach ($galleryItems as $idx => $item)
                                    <div class="col-3 col-md-3">
                                        <button type="button"
                                            class="hn-thumb-btn w-100 rounded-1 overflow-hidden d-block {{ $idx === 0 ? 'is-active' : '' }}"
                                            data-gallery-thumb
                                            data-src="{{ $item['url'] }}"
                                            data-label="{{ $item['label'] }}">
                                            <img src="{{ $item['url'] }}" class="w-100"
                                                alt="{{ $roomType->name }} — {{ $item['label'] }}"
                                                style="height: 92px; object-fit: cover;">
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Informasi Kamar --}}
                        <div class="bg-white rounded-1 p-4 shadow-soft mb-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                                <div>
                                    <div class="subtitle s2 mb-1">Detail Tipe Kamar</div>
                                    @php
                                        $shownAvailable = $availableUnits ?? $todayAvailableUnits ?? null;
                                    @endphp
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <h1 class="mb-0">{{ $roomType->name }}</h1>
                                        @if ($shownAvailable !== null)
                                            <span class="badge {{ $shownAvailable > 0 ? 'bg-success' : 'bg-danger' }} fs-13 px-3 py-2">
                                                Tersedia {{ $shownAvailable }}{{ isset($totalUnits) ? ' / ' . $totalUnits : '' }} kamar
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                <div class="text-lg-end">
                                    <div class="fs-13 text-muted">Tarif mulai dari</div>
                                    <div class="fw-bold fs-24 id-color">
                                        Rp {{ number_format((float) $roomType->base_price, 0, ',', '.') }}
                                        <span class="fs-14 text-muted fw-normal">/malam</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-4">
                                    <div class="border rounded-1 p-3 text-center h-100">
                                        <i class="icofont-user fs-24 id-color d-block mb-1"></i>
                                        <div class="fs-13 text-muted">Kapasitas</div>
                                        <div class="fw-bold text-dark">Maksimal {{ $roomType->capacity }} tamu</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="border rounded-1 p-3 text-center h-100">
                                        <i class="icofont-expand fs-24 id-color d-block mb-1"></i>
                                        <div class="fs-13 text-muted">Luas Kamar</div>
                                        <div class="fw-bold text-dark">{{ $roomType->size }} m&sup2;</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="border rounded-1 p-3 text-center h-100">
                                        <i class="icofont-bed fs-24 id-color d-block mb-1"></i>
                                        <div class="fs-13 text-muted">Tempat Tidur</div>
                                        <div class="fw-bold text-dark">{{ $roomType->bed_type }}</div>
                                    </div>
                                </div>
                            </div>

                            <p class="mb-4">{{ $roomType->description }}</p>

                            <h4 class="mb-3">Fasilitas Kamar</h4>
                            <div class="row g-3">
                                @foreach ($roomType->amenities as $amenity)
                                    <div class="col-6 col-md-4">
                                        <div class="d-flex align-items-center fs-14 p-2 rounded-1 bg-light">
                                            <span class="circle bg-color-op-2 w-40px h-40px d-flex align-items-center justify-content-center me-2 flex-shrink-0">
                                                <i class="{{ $amenity->icon ?: 'icofont-check' }} id-color"></i>
                                            </span>
                                            <span class="fw-600 text-dark">{{ $amenity->name }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Rincian Tarif & Kebijakan --}}
                        <div class="bg-white rounded-1 p-4 shadow-soft">
                            <h4 class="mb-3">Rincian Tarif</h4>

                            @if ($rateBreakdown === [])
                                <div class="alert alert-light border fs-14 mb-4">
                                    <i class="icofont-info-circle me-1 id-color"></i>
                                    Pilih tanggal menginap pada panel pemesanan untuk melihat rincian tarif per malam.
                                </div>
                            @else
                                <div class="table-responsive mb-2">
                                    <table class="table table-hover fs-14 align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Tanggal</th>
                                                <th>Jenis Tarif</th>
                                                <th class="text-end">Harga / malam</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($rateBreakdown as $night)
                                                <tr>
                                                    <td class="fw-600 text-dark">
                                                        {{ \Illuminate\Support\Carbon::parse($night['date'])->locale('id')->translatedFormat('d M Y') }}
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-light text-dark border">
                                                            {{ $nightLabel[$night['type']] ?? $night['type'] }}
                                                        </span>
                                                    </td>
                                                    <td class="text-end fw-600">
                                                        Rp {{ number_format($night['price'], 0, ',', '.') }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <small class="text-muted d-block mb-4">Tarif akhir pekan berlaku Jumat &amp; Sabtu malam.
                                    High season mengikuti periode yang ditetapkan hotel.</small>
                            @endif

                            <h4 class="mb-3">Kebijakan Menginap</h4>
                            <ul class="ul-check text-dark fw-600 mb-0">
                                <li>Reschedule maksimal 1× dan paling lambat H-3 sebelum check-in.</li>
                                <li>Pembatalan ≥ H-3 berhak refund; di bawah H-3 atau no-show, DP hangus.</li>
                                <li>Check-in mulai 14.00 WIB dan check-out paling lambat 12.00 WIB.</li>
                            </ul>
                        </div>
                    </div>

                    {{-- Panel pemesanan --}}
                    <div class="col-lg-4">
                        <div>
                            <form action="{{ route('rooms.show', ['roomType' => $roomType->slug]) }}" method="GET"
                                class="bg-white rounded-1 p-4 shadow-soft mb-3">
                                <h5 class="mb-3">
                                    <i class="icofont-calendar me-1 id-color"></i>Pilih Tanggal Menginap
                                </h5>

                                <div class="mb-3">
                                    <label for="check_in_date" class="fw-600 fs-14 mb-1 d-block">Check-in</label>
                                    <input type="date" id="check_in_date" name="check_in_date" class="form-control"
                                        min="{{ now()->toDateString() }}"
                                        value="{{ $filters['check_in_date'] ?? now()->toDateString() }}" required>
                                </div>
                                <div class="mb-3">
                                    <label for="check_out_date" class="fw-600 fs-14 mb-1 d-block">Check-out</label>
                                    <input type="date" id="check_out_date" name="check_out_date" class="form-control"
                                        min="{{ now()->addDay()->toDateString() }}"
                                        value="{{ $filters['check_out_date'] ?? now()->addDay()->toDateString() }}" required>
                                </div>
                                <div class="mb-3">
                                    <label for="rooms" class="fw-600 fs-14 mb-1 d-block">Jumlah Kamar</label>
                                    <select id="rooms" name="rooms" class="form-control">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <option value="{{ $i }}" @selected((int) ($filters['rooms'] ?? 1) === $i)>
                                                {{ $i }} Kamar
                                            </option>
                                        @endfor
                                    </select>
                                </div>

                                <button type="submit" class="btn-main btn-line fx-slide w-100">
                                    <span>Hitung Total</span>
                                </button>
                            </form>

                            <x-price-summary :nights="$rateBreakdown" :rooms="$filters['rooms'] ?? 1"
                                :available="$availableUnits" />

                            @php
                                $hasDates = isset($filters['check_in_date'], $filters['check_out_date']);
                                $canBook = $hasDates && (int) $availableUnits >= (int) $rooms;
                            @endphp

                            @if ($canBook && Route::has('booking.checkout'))
                                <form action="{{ route('booking.checkout') }}" method="GET" class="mt-3" id="room-select-form">
                                    <input type="hidden" name="room_type_id" value="{{ $roomType->id }}">
                                    <input type="hidden" name="check_in_date" value="{{ $filters['check_in_date'] }}">
                                    <input type="hidden" name="check_out_date" value="{{ $filters['check_out_date'] }}">
                                    <input type="hidden" name="rooms" value="{{ $rooms }}">
                                    @if (!empty($filters['adults']))
                                        <input type="hidden" name="adults" value="{{ $filters['adults'] }}">
                                    @endif
                                    @if (isset($filters['children']))
                                        <input type="hidden" name="children" value="{{ $filters['children'] }}">
                                    @endif

                                    @if ($availableRooms !== [])
                                        <div class="bg-white rounded-1 p-4 shadow-soft mb-3">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <h6 class="mb-0">
                                                    <i class="icofont-building me-1 id-color"></i>Pilih Nomor Kamar ({{ $rooms }} unit)
                                                </h6>
                                                @if (isset($totalUnits))
                                                    <span class="badge bg-success fs-12">Tersedia {{ $availableUnits }} / {{ $totalUnits }}</span>
                                                @endif
                                            </div>
                                            <small class="text-muted d-block mb-3">
                                                {{ $rooms === 1 ? 'Pilih 1 nomor kamar pada kategori' : "Pilih tepat {$rooms} nomor kamar pada kategori" }} {{ $roomType->name }}.
                                            </small>
                                            @php
                                                $defaultSelectedIds = collect($availableRooms)
                                                    ->where('is_selectable', true)
                                                    ->pluck('id')
                                                    ->take($rooms)
                                                    ->all();
                                            @endphp
                                            <div class="d-flex flex-column gap-2">
                                                @foreach (collect($availableRooms)->groupBy('floor') as $floor => $units)
                                                    <div>
                                                        <div class="fs-12 text-muted mb-1">Lantai {{ $floor }}</div>
                                                        <div class="d-flex flex-wrap gap-2">
                                                            @foreach ($units as $unit)
                                                                @php
                                                                    $selectable = (bool) ($unit['is_selectable'] ?? true);
                                                                @endphp
                                                                <label class="hn-choice-card py-2 px-3 fs-13 mb-0 d-inline-flex align-items-center gap-2 {{ $selectable ? '' : 'bg-light opacity-50' }}"
                                                                    style="{{ $selectable ? '' : 'cursor: not-allowed;' }}">
                                                                    <input type="{{ $rooms === 1 ? 'radio' : 'checkbox' }}" class="form-check-input mt-0 room-unit-checkbox"
                                                                        name="room_ids[]" value="{{ $unit['id'] }}"
                                                                        @disabled(!$selectable)
                                                                        @checked($selectable && in_array($unit['id'], $defaultSelectedIds, true))>
                                                                    <span class="fw-600 text-dark">Kamar {{ $unit['room_number'] }}</span>
                                                                    @if (!$selectable && !empty($unit['unavailable_reason']))
                                                                        <span class="badge bg-secondary fs-11 fw-normal">{{ $unit['unavailable_reason'] }}</span>
                                                                    @endif
                                                                </label>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    <button type="submit" class="btn-main fx-slide w-100"><span>Pesan Sekarang</span></button>
                                </form>
                            @else
                                @if ($availableRooms !== [])
                                    <div class="bg-white rounded-1 p-4 shadow-soft mt-3">
                                        <h6 class="mb-2">
                                            <i class="icofont-building me-1 id-color"></i>Status Unit Kategori ({{ $availableUnits ?? 0 }} / {{ $totalUnits ?? count($availableRooms) }})
                                        </h6>
                                        <div class="d-flex flex-wrap gap-2">
                                            @foreach ($availableRooms as $unit)
                                                @php
                                                    $selectable = (bool) ($unit['is_selectable'] ?? true);
                                                @endphp
                                                <span class="badge {{ $selectable ? 'bg-light text-dark border' : 'bg-secondary bg-opacity-25 text-muted' }} fs-12 fw-normal px-2 py-2">
                                                    Kamar {{ $unit['room_number'] }}
                                                    @if (!$selectable && !empty($unit['unavailable_reason']))
                                                        ({{ $unit['unavailable_reason'] }})
                                                    @endif
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <div class="mt-3">
                                    @if (Route::has('booking.checkout'))
                                        <button type="button" class="btn-main fx-slide w-100" disabled
                                            style="opacity:.55;cursor:not-allowed"><span>Pesan Sekarang</span></button>

                                        <div class="alert alert-warning border fs-13 mt-2 mb-0">
                                            @if (!$hasDates)
                                                Pilih tanggal check-in dan check-out terlebih dahulu.
                                            @elseif ((int) $availableUnits === 0)
                                                Kamar untuk tanggal ini sudah habis. Coba pilih tanggal lain.
                                            @else
                                                Hanya tersisa {{ $availableUnits }} kamar untuk tanggal ini.
                                                Kurangi jumlah kamar yang dipilih.
                                            @endif
                                        </div>
                                    @else
                                        <div class="alert alert-light border fs-13 mb-0">
                                            Pemesanan online dibuka pada tahap checkout. Sementara itu, silakan hubungi
                                            resepsionis atau cek katalog kamar.
                                        </div>
                                    @endif
                                </div>
                            @endif

                            @if ($canBook)
                                @push('scripts')
                                    <script>
                                        (function () {
                                            var maxRooms = {{ (int) $rooms }};
                                            var boxes = Array.prototype.slice.call(document.querySelectorAll('.room-unit-checkbox'));
                                            if (!boxes.length) return;
                                            boxes.forEach(function (box) {
                                                box.addEventListener('change', function () {
                                                    var checked = boxes.filter(function (b) { return b.checked; });
                                                    if (checked.length > maxRooms) {
                                                        if (maxRooms === 1) {
                                                            boxes.forEach(function (b) { if (b !== box) b.checked = false; });
                                                        } else {
                                                            box.checked = false;
                                                        }
                                                    }
                                                });
                                            });
                                        })();
                                    </script>
                                @endpush
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- Lightbox Modal Galeri --}}
    <div class="modal fade" id="roomLightboxModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content bg-dark text-white border-0">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title text-white mb-0">
                        {{ $roomType->name }} — <span id="lightbox-caption">{{ $heroLabel }}</span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-2 text-center">
                    <img id="lightbox-image" src="{{ $heroUrl }}" alt="{{ $roomType->name }}"
                        class="img-fluid rounded-1" style="max-height: 75vh; object-fit: contain;">
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var hero = document.getElementById('room-hero-image');
            var heroCaption = document.getElementById('room-hero-caption');
            var lightboxImg = document.getElementById('lightbox-image');
            var lightboxCaption = document.getElementById('lightbox-caption');
            var thumbs = document.querySelectorAll('[data-gallery-thumb]');

            thumbs.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var src = btn.dataset.src;
                    var label = btn.dataset.label;

                    if (hero) hero.src = src;
                    if (heroCaption) heroCaption.innerHTML = '<i class="icofont-image me-1"></i>' + label;
                    if (lightboxImg) lightboxImg.src = src;
                    if (lightboxCaption) lightboxCaption.textContent = label;

                    thumbs.forEach(function (b) { b.classList.remove('is-active'); });
                    btn.classList.add('is-active');
                });
            });
        })();
    </script>
@endpush
