@props([
    'action' => null,
    'filters' => [],
    'submitLabel' => 'Cari Kamar',
])

@php
    // Nilai awal: tanggal hari ini & besok bila belum ada pencarian.
    $checkIn = $filters['check_in_date'] ?? now()->toDateString();
    $checkOut = $filters['check_out_date'] ?? now()->addDay()->toDateString();
    $rooms = (int) ($filters['rooms'] ?? 1);
    $adults = (int) ($filters['adults'] ?? 2);
    $children = (int) ($filters['children'] ?? 0);
@endphp

{{-- Widget pencarian tanggal & tamu (dipakai beranda dan katalog). --}}
<form action="{{ $action ?? route('rooms.index') }}" method="GET" class="row g-3">
    <div class="col-lg-2 col-md-4 col-6">
        <label for="check_in_date" class="fw-600 mb-2 d-block fs-14">Check-in</label>
        <input type="date" id="check_in_date" name="check_in_date" class="form-control @error('check_in_date') is-invalid @enderror"
            min="{{ now()->toDateString() }}" value="{{ old('check_in_date', $checkIn) }}" required>
    </div>
    <div class="col-lg-2 col-md-4 col-6">
        <label for="check_out_date" class="fw-600 mb-2 d-block fs-14">Check-out</label>
        <input type="date" id="check_out_date" name="check_out_date" class="form-control @error('check_out_date') is-invalid @enderror"
            min="{{ now()->addDay()->toDateString() }}" value="{{ old('check_out_date', $checkOut) }}" required>
    </div>
    <div class="col-lg-2 col-md-4 col-6">
        <label for="rooms" class="fw-600 mb-2 d-block fs-14">Jumlah Kamar</label>
        <select id="rooms" name="rooms" class="form-control">
            @for ($i = 1; $i <= 5; $i++)
                <option value="{{ $i }}" @selected($rooms === $i)>{{ $i }} Kamar</option>
            @endfor
        </select>
    </div>
    <div class="col-lg-2 col-md-4 col-6">
        <label for="adults" class="fw-600 mb-2 d-block fs-14">Dewasa</label>
        <select id="adults" name="adults" class="form-control">
            @for ($i = 1; $i <= 8; $i++)
                <option value="{{ $i }}" @selected($adults === $i)>{{ $i }} Orang</option>
            @endfor
        </select>
    </div>
    <div class="col-lg-2 col-md-4 col-6">
        <label for="children" class="fw-600 mb-2 d-block fs-14">Anak</label>
        <select id="children" name="children" class="form-control">
            @for ($i = 0; $i <= 6; $i++)
                <option value="{{ $i }}" @selected($children === $i)>{{ $i }} Anak</option>
            @endfor
        </select>
    </div>
    <div class="col-lg-2 col-md-4 col-6">
        <button type="submit" class="btn-main fx-slide w-100"><span>{{ $submitLabel }}</span></button>
    </div>
</form>

@if ($errors->has('check_in_date') || $errors->has('check_out_date'))
    <div class="alert alert-danger mt-3 mb-0 fs-14">
        {{ $errors->first('check_in_date') ?: $errors->first('check_out_date') }}
    </div>
@endif
