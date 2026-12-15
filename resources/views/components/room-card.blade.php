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

    $primary = $roomType->images->firstWhere('is_primary', true) ?? $roomType->images->first();
    $imageUrl = $primary
        ? asset('storage/'.$primary->image_path)
        : asset('landing/images/services/'.($index % 6 + 1).'.webp');

    $available = $roomType->available_units ?? null;
    $breakdown = $roomType->rate_breakdown ?? [];
    $nightLabel = ['weekday' => 'Weekday', 'weekend' => 'Weekend', 'season' => 'High Season'];
@endphp

<div class="bg-white rounded-1 overflow-hidden h-100 d-flex flex-column shadow-soft">
    <a href="{{ route('rooms.show', ['roomType' => $roomType->slug] + $query) }}" class="d-block hover">
        <div class="relative overflow-hidden">
            <img src="{{ $imageUrl }}" class="w-100 hover-scale-1-2" alt="{{ $roomType->name }}"
                style="height: 230px; object-fit: cover;">

            @if ($available !== null)
                <span class="abs top-0 start-0 m-3 badge {{ $available > 0 ? 'bg-success' : 'bg-danger' }}">
                    {{ $available > 0 ? 'Sisa '.$available.' kamar' : 'Kamar habis' }}
                </span>
            @endif
        </div>
    </a>

    <div class="p-4 d-flex flex-column flex-grow-1">
        <h4 class="mb-2">
            <a href="{{ route('rooms.show', ['roomType' => $roomType->slug] + $query) }}">{{ $roomType->name }}</a>
        </h4>

        <p class="fs-14 mb-3">{{ \Illuminate\Support\Str::limit($roomType->description, 90) }}</p>

        <div class="d-flex flex-wrap align-items-center fs-13 text-muted mb-2 gap-3">
            <span><i class="icofont-user me-1 id-color"></i>{{ $roomType->capacity }} Tamu</span>
            <span><i class="icofont-expand me-1 id-color"></i>{{ $roomType->size }} m&sup2;</span>
            <span><i class="icofont-bed me-1 id-color"></i>{{ $roomType->bed_type }}</span>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-3">
            @foreach ($roomType->amenities->take(3) as $amenity)
                <span class="badge bg-light text-dark fs-12">
                    <i class="{{ $amenity->icon ?: 'icofont-check' }} me-1"></i>{{ $amenity->name }}
                </span>
            @endforeach
        </div>

        {{-- Lantai & nomor unit yang masih kosong (selaras dengan tape chart). --}}
        @if ($available !== null && !empty($roomType->available_rooms))
            @php($roomsByFloor = collect($roomType->available_rooms)->groupBy('floor'))
            <div class="fs-13 text-muted mb-3">
                @foreach ($roomsByFloor as $floor => $units)
                    <div>
                        <i class="icofont-building me-1 id-color"></i>
                        Lantai {{ $floor }}:
                        <span class="text-dark">{{ $units->pluck('room_number')->join(', ') }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="mt-auto">
            @if ($breakdown !== [])
                <div class="fs-13 text-muted">Total {{ count($breakdown) }} malam</div>
                <div class="fw-bold fs-20 id-color">
                    Rp {{ number_format((float) $roomType->total_price, 0, ',', '.') }}
                </div>

                <details class="fs-13 text-muted mt-1">
                    <summary>Rincian tarif per malam</summary>
                    <ul class="mb-0 ps-3">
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
                <div class="fw-bold fs-20 id-color">
                    Rp {{ number_format((float) $roomType->base_price, 0, ',', '.') }}
                    <span class="fs-14 text-muted fw-normal">/malam</span>
                </div>
            @endif

            <a class="btn-main btn-line fx-slide w-100 mt-3"
                href="{{ route('rooms.show', ['roomType' => $roomType->slug] + $query) }}"><span>Detail Kamar</span></a>
        </div>
    </div>
</div>
