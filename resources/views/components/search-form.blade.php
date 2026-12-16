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
<form action="{{ $action ?? route('rooms.index') }}" method="GET" class="row g-3 align-items-end tm-search-form">
    <div class="col-lg-2 col-md-4 col-6">
        <label for="check_in_date" class="fw-600 mb-2 d-block fs-13 text-dark">
            <i class="icofont-calendar me-1 id-color"></i>Check-in
        </label>
        <input type="date" id="check_in_date" name="check_in_date"
            class="form-control tm-search-control @error('check_in_date') is-invalid @enderror"
            min="{{ now()->toDateString() }}" value="{{ old('check_in_date', $checkIn) }}" required>
    </div>
    <div class="col-lg-2 col-md-4 col-6">
        <label for="check_out_date" class="fw-600 mb-2 d-block fs-13 text-dark">
            <i class="icofont-calendar me-1 id-color"></i>Check-out
        </label>
        <input type="date" id="check_out_date" name="check_out_date"
            class="form-control tm-search-control @error('check_out_date') is-invalid @enderror"
            min="{{ now()->addDay()->toDateString() }}" value="{{ old('check_out_date', $checkOut) }}" required>
    </div>
    <div class="col-lg-2 col-md-4 col-6">
        <label for="rooms" class="fw-600 mb-2 d-block fs-13 text-dark">
            <i class="icofont-bed me-1 id-color"></i>Jumlah Kamar
        </label>
        <select id="rooms" name="rooms" class="form-select tm-search-control">
            @for ($i = 1; $i <= 5; $i++)
                <option value="{{ $i }}" @selected($rooms === $i)>{{ $i }} Kamar</option>
            @endfor
        </select>
    </div>
    <div class="col-lg-2 col-md-4 col-6">
        <label for="adults" class="fw-600 mb-2 d-block fs-13 text-dark">
            <i class="icofont-user me-1 id-color"></i>Dewasa
        </label>
        <select id="adults" name="adults" class="form-select tm-search-control">
            @for ($i = 1; $i <= 8; $i++)
                <option value="{{ $i }}" @selected($adults === $i)>{{ $i }} Orang</option>
            @endfor
        </select>
    </div>
    <div class="col-lg-2 col-md-4 col-6">
        <label for="children" class="fw-600 mb-2 d-block fs-13 text-dark">
            <i class="icofont-users-alt-5 me-1 id-color"></i>Anak
        </label>
        <select id="children" name="children" class="form-select tm-search-control">
            @for ($i = 0; $i <= 6; $i++)
                <option value="{{ $i }}" @selected($children === $i)>{{ $i }} Anak</option>
            @endfor
        </select>
    </div>
    <div class="col-lg-2 col-md-4 col-12">
        <button type="submit" class="btn-main fx-slide w-100 px-3 text-nowrap tm-search-btn"><span>{{ $submitLabel }}</span></button>
    </div>
</form>

@if ($errors->has('check_in_date') || $errors->has('check_out_date'))
    <div class="alert alert-danger mt-3 mb-0 fs-14">
        {{ $errors->first('check_in_date') ?: $errors->first('check_out_date') }}
    </div>
@endif

@once
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var ci = document.getElementById('check_in_date');
            var co = document.getElementById('check_out_date');
            if (!ci || !co) return;

            ci.addEventListener('change', function () {
                if (!ci.value) return;
                var next = new Date(ci.value);
                next.setDate(next.getDate() + 1);
                var minOut = next.toISOString().split('T')[0];
                co.min = minOut;
                if (!co.value || co.value <= ci.value) {
                    co.value = minOut;
                }
            });
        });
    </script>
@endonce
