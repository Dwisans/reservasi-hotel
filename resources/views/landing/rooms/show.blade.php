@extends('landing.layouts.app')

@section('content')
    @php
        $primary = $roomType->images->firstWhere('is_primary', true) ?? $roomType->images->first();
        $gallery = $roomType->images->count() > 0
            ? $roomType->images->map(fn ($image) => asset('storage/'.$image->image_path))->all()
            : collect(range(1, 3))->map(fn ($i) => asset('landing/images/services/'.$i.'.webp'))->all();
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
        <section class="relative pt-100">
            <div class="gradient-edge-bottom color op-3"></div>

            <div class="container relative z-2">
                <nav class="fs-14 text-muted mb-3">
                    <a href="{{ route('home') }}">Beranda</a> /
                    <a href="{{ route('rooms.index') }}">Katalog Kamar</a> /
                    <span class="text-dark">{{ $roomType->name }}</span>
                </nav>

                <div class="row g-4">
                    {{-- Galeri, info, dan fasilitas --}}
                    <div class="col-lg-8">
                        <div class="relative overflow-hidden rounded-1 mb-3">
                            <img src="{{ $primary ? asset('storage/'.$primary->image_path) : $gallery[0] }}"
                                class="w-100" alt="{{ $roomType->name }}"
                                style="height: 420px; object-fit: cover;">
                        </div>

                        <div class="row g-3 mb-4">
                            @foreach (array_slice($gallery, 0, 3) as $image)
                                <div class="col-4">
                                    <img src="{{ $image }}" class="w-100 rounded-1" alt="Galeri {{ $roomType->name }}"
                                        style="height: 110px; object-fit: cover;">
                                </div>
                            @endforeach
                        </div>

                        <h1 class="mb-2">{{ $roomType->name }}</h1>

                        <div class="d-flex flex-wrap align-items-center fs-14 text-muted mb-3 gap-3">
                            <span><i class="icofont-user me-1 id-color"></i>Maksimal {{ $roomType->capacity }} tamu</span>
                            <span><i class="icofont-expand me-1 id-color"></i>{{ $roomType->size }} m&sup2;</span>
                            <span><i class="icofont-bed me-1 id-color"></i>{{ $roomType->bed_type }}</span>
                        </div>

                        <p>{{ $roomType->description }}</p>

                        <h4 class="mt-4 mb-3">Fasilitas Kamar</h4>
                        <div class="row g-3">
                            @foreach ($roomType->amenities as $amenity)
                                <div class="col-6 col-md-4">
                                    <div class="d-flex align-items-center fs-14">
                                        <span class="circle bg-color-op-2 w-40px h-40px d-flex align-items-center justify-content-center me-2">
                                            <i class="{{ $amenity->icon ?: 'icofont-check' }} id-color"></i>
                                        </span>
                                        {{ $amenity->name }}
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <h4 class="mt-5 mb-3">Rincian Tarif</h4>

                        @if ($rateBreakdown === [])
                            <div class="alert alert-light border fs-14 mb-0">
                                Pilih tanggal menginap pada panel pemesanan untuk melihat rincian tarif per malam.
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table fs-14 align-middle">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Jenis Tarif</th>
                                            <th class="text-end">Harga / malam</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($rateBreakdown as $night)
                                            <tr>
                                                <td>{{ \Illuminate\Support\Carbon::parse($night['date'])->locale('id')->translatedFormat('d M Y') }}</td>
                                                <td>{{ $nightLabel[$night['type']] ?? $night['type'] }}</td>
                                                <td class="text-end">Rp {{ number_format($night['price'], 0, ',', '.') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <small class="text-muted">Tarif akhir pekan berlaku Jumat &amp; Sabtu malam. High season
                                mengikuti periode yang ditetapkan hotel.</small>
                        @endif

                        <h4 class="mt-5 mb-3">Kebijakan</h4>
                        <ul class="ul-check text-dark fw-600 mb-0">
                            <li>Reschedule maksimal 1× dan paling lambat H-3 sebelum check-in.</li>
                            <li>Pembatalan ≥ H-3 berhak refund; di bawah H-3 atau no-show, DP hangus.</li>
                            <li>Check-in mulai 14.00 dan check-out paling lambat 12.00.</li>
                        </ul>
                    </div>

                    {{-- Panel pemesanan --}}
                    <div class="col-lg-4">
                        <div class="position-sticky" style="top: 110px;">
                            <form action="{{ route('rooms.show', ['roomType' => $roomType->slug]) }}" method="GET"
                                class="bg-white rounded-1 p-4 shadow-soft mb-3">
                                <h5 class="mb-3">Pilih Tanggal Menginap</h5>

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
                                            <option value="{{ $i }}" @selected((int) ($filters['rooms'] ?? 1) === $i)>{{ $i }} Kamar</option>
                                        @endfor
                                    </select>
                                </div>

                                <button type="submit" class="btn-main btn-line fx-slide w-100"><span>Hitung Total</span></button>
                            </form>

                            <x-price-summary :nights="$rateBreakdown" :rooms="$filters['rooms'] ?? 1"
                                :available="$availableUnits" />

                            @if ($availableRooms !== [])
                                <div class="bg-white rounded-1 p-4 shadow-soft mt-3">
                                    <h6 class="mb-2">Kamar Tersedia</h6>
                                    <div class="fs-14 text-muted">
                                        @foreach (collect($availableRooms)->groupBy('floor') as $floor => $units)
                                            <div class="d-flex justify-content-between border-bottom py-1">
                                                <span>Lantai {{ $floor }}</span>
                                                <span class="text-dark fw-medium">
                                                    {{ $units->pluck('room_number')->join(', ') }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                    <small class="text-muted d-block mt-2">
                                        Nomor kamar dikonfirmasi resepsionis saat check-in.
                                    </small>
                                </div>
                            @endif

                            @php
                                $hasDates = isset($filters['check_in_date'], $filters['check_out_date']);
                                $canBook = $hasDates && (int) $availableUnits >= (int) $rooms;
                            @endphp

                            <div class="mt-3">
                                @if (Route::has('booking.checkout'))
                                    @if ($canBook)
                                        <a href="{{ route('booking.checkout', ['room_type_id' => $roomType->id, 'rooms' => $rooms] + $query) }}"
                                            class="btn-main fx-slide w-100"><span>Pesan Sekarang</span></a>
                                    @else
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
                                    @endif
                                @else
                                    <div class="alert alert-light border fs-13 mb-0">
                                        Pemesanan online dibuka pada tahap checkout. Sementara itu, silakan hubungi
                                        resepsionis atau cek katalog kamar.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
@endsection
