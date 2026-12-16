@props([
    'roomType',
    'filters' => [],
    'index' => 0,
])

@php
    // Param tanggal harus ikut ke halaman detail agar tarif yang tampil sama.
    $query = array_filter([
        'check_in_date' => $filters['check_in_date'] ?? null,
        'check_out_date' => $filters['check_out_date'] ?? null,
        'rooms' => $filters['rooms'] ?? null,
        'adults' => $filters['adults'] ?? null,
        'children' => $filters['children'] ?? null,
    ]);

    $hotelFolders = ['standard-room', 'deluxe-room', 'family-room', 'suite-room'];
    $slug = in_array($roomType->slug, $hotelFolders, true) ? $roomType->slug : 'deluxe-room';

    $primary = $roomType->images->firstWhere('is_primary', true) ?? $roomType->images->first();
    $imageUrl = $primary
        ? asset('storage/' . $primary->image_path)
        : asset("landing/images/hotel/{$slug}/kamar-1-utama.webp");

    $available = $roomType->available_units ?? null;
    $totalUnits = $roomType->total_units ?? null;
    $breakdown = $roomType->rate_breakdown ?? [];
    $nightLabel = ['weekday' => 'Weekday', 'weekend' => 'Weekend', 'season' => 'High Season'];
@endphp

<div class="bg-white rounded-1 overflow-hidden h-100 d-flex flex-column shadow-soft border border-light">
    <a href="{{ route('rooms.show', ['roomType' => $roomType->slug] + $query) }}" class="d-block hover">
        <div class="relative overflow-hidden">
            <img src="{{ $imageUrl }}" class="w-100 hover-scale-1-1" alt="{{ $roomType->name }}"
                loading="lazy" decoding="async"
                style="height: 240px; object-fit: cover;">

            @if ($available !== null)
                <span class="abs top-0 start-0 m-3 badge {{ $available > 0 ? 'bg-success' : 'bg-danger' }} px-3 py-2 fs-12">
                    @if ($available > 0)
                        Tersedia {{ $available }}{{ $totalUnits ? ' / ' . $totalUnits : '' }} kamar
                    @else
                        Penuh (0{{ $totalUnits ? ' / ' . $totalUnits : '' }} kamar)
                    @endif
                </span>
            @endif

            <span class="abs bottom-0 end-0 m-3 badge bg-dark bg-opacity-75 text-white fs-12 fw-normal">
                <i class="icofont-expand me-1"></i>{{ $roomType->size }} m&sup2;
            </span>
        </div>
    </a>

    <div class="p-4 d-flex flex-column flex-grow-1">
        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
            <h4 class="mb-0">
                <a href="{{ route('rooms.show', ['roomType' => $roomType->slug] + $query) }}"
                    class="text-dark">{{ $roomType->name }}</a>
            </h4>
        </div>

        <p class="fs-14 text-muted mb-3">{{ \Illuminate\Support\Str::limit($roomType->description, 95) }}</p>

        <div class="d-flex flex-wrap align-items-center fs-13 text-muted mb-3 gap-3">
            <span><i class="icofont-user me-1 id-color"></i>{{ $roomType->capacity }} Tamu</span>
            <span><i class="icofont-expand me-1 id-color"></i>{{ $roomType->size }} m&sup2;</span>
            <span><i class="icofont-bed me-1 id-color"></i>{{ $roomType->bed_type }}</span>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-3">
            @foreach ($roomType->amenities->take(4) as $amenity)
                <span class="badge bg-light text-dark border fs-12 fw-normal">
                    <i class="{{ $amenity->icon ?: 'icofont-check' }} me-1 id-color"></i>{{ $amenity->name }}
                </span>
            @endforeach
        </div>

        {{-- Lantai & nomor unit yang masih kosong (selaras dengan tape chart). --}}
        @if ($available !== null && !empty($roomType->available_rooms))
            @php($roomsByFloor = collect($roomType->available_rooms)->groupBy('floor'))
            <div class="fs-13 text-muted bg-light rounded-1 px-3 py-2 mb-3">
                @foreach ($roomsByFloor as $floor => $units)
                    <div>
                        <i class="icofont-building me-1 id-color"></i>
                        Lantai {{ $floor }}:
                        <span class="text-dark fw-600">{{ $units->pluck('room_number')->join(', ') }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="mt-auto pt-3 border-top">
            @if ($breakdown !== [])
                <div class="fs-13 text-muted">Total {{ count($breakdown) }} malam</div>
                <div class="fw-bold fs-22 id-color">
                    Rp {{ number_format((float) $roomType->total_price, 0, ',', '.') }}
                </div>

                <details class="fs-13 text-muted mt-1">
                    <summary class="fw-600" style="cursor: pointer;">Rincian tarif per malam</summary>
                    <ul class="mb-0 ps-3 mt-1">
                        @foreach ($breakdown as $night)
                            <li>
                                {{ \Illuminate\Support\Carbon::parse($night['date'])->locale('id')->translatedFormat('d M Y') }}
                                — {{ $nightLabel[$night['type']] ?? $night['type'] }}
                                · Rp {{ number_format($night['price'], 0, ',', '.') }}
                            </li>
                        @endforeach
                    </ul>
                </details>
            @else
                <div class="fs-13 text-muted">Mulai dari</div>
                <div class="fw-bold fs-22 id-color">
                    Rp {{ number_format((float) $roomType->base_price, 0, ',', '.') }}
                    <span class="fs-14 text-muted fw-normal">/malam</span>
                </div>
            @endif

            <a class="btn-main fx-slide w-100 mt-3"
                href="{{ route('rooms.show', ['roomType' => $roomType->slug] + $query) }}">
                <span>Detail Kamar</span>
            </a>
        </div>
    </div>
</div>
