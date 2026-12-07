@extends('landing.layouts.app')

@section('content')
    <main>
        <section class="relative pt-100">
            <div class="gradient-edge-bottom color op-3"></div>

            <div class="container relative z-2">
                <div class="row g-3 align-items-end mb-4">
                    <div class="col-lg-8">
                        <div class="subtitle s2 mb-2">Katalog Kamar</div>
                        <h1 class="mb-0">Temukan Kamar untuk Tanggal Anda</h1>
                    </div>
                    <div class="col-lg-4 text-lg-end text-muted fs-14">
                        <i class="icofont-clock-time me-1 id-color"></i>Check-in 14.00 · Check-out 12.00
                    </div>
                </div>

                {{-- Header pencarian: menempel saat halaman digulir. --}}
                <div class="bg-white p-30 rounded-1 shadow-soft mb-5" style="position: sticky; top: 90px; z-index: 20;">
                    <x-search-form :filters="$filters" submit-label="Ubah Pencarian" />
                </div>

                <div class="row g-4">
                    {{-- Panel filter --}}
                    <aside class="col-lg-3">
                        <form action="{{ route('rooms.index') }}" method="GET"
                            class="bg-white rounded-1 p-4 shadow-soft position-sticky" style="top: 260px;">
                            {{-- Pertahankan kriteria pencarian saat filter diubah. --}}
                            @foreach (['check_in_date', 'check_out_date', 'rooms', 'adults', 'children'] as $field)
                                @if (!empty($filters[$field]))
                                    <input type="hidden" name="{{ $field }}" value="{{ $filters[$field] }}">
                                @endif
                            @endforeach

                            <h5 class="mb-3">Filter</h5>

                            <div class="mb-3">
                                <label class="fw-600 fs-14 mb-1 d-block">Rentang harga / malam</label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <input type="number" name="price_min" class="form-control" placeholder="Min"
                                            min="0" step="50000" value="{{ $filters['price_min'] ?? '' }}">
                                    </div>
                                    <div class="col-6">
                                        <input type="number" name="price_max" class="form-control" placeholder="Maks"
                                            min="0" step="50000" value="{{ $filters['price_max'] ?? '' }}">
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="capacity" class="fw-600 fs-14 mb-1 d-block">Kapasitas minimal</label>
                                <select id="capacity" name="capacity" class="form-control">
                                    <option value="">Semua</option>
                                    @for ($i = 1; $i <= 4; $i++)
                                        <option value="{{ $i }}" @selected((int) ($filters['capacity'] ?? 0) === $i)>{{ $i }}+ tamu</option>
                                    @endfor
                                </select>
                            </div>

                            <div class="mb-3">
                                <span class="fw-600 fs-14 mb-1 d-block">Fasilitas</span>
                                @foreach ($amenities as $amenity)
                                    <div class="form-check fs-14">
                                        <input class="form-check-input" type="checkbox" name="amenities[]"
                                            id="amenity-{{ $amenity->id }}" value="{{ $amenity->id }}"
                                            @checked(in_array($amenity->id, array_map('intval', (array) ($filters['amenities'] ?? [])), true))>
                                        <label class="form-check-label" for="amenity-{{ $amenity->id }}">
                                            {{ $amenity->name }}
                                        </label>
                                    </div>
                                @endforeach
                            </div>

                            <div class="mb-3">
                                <label for="sort" class="fw-600 fs-14 mb-1 d-block">Urutkan</label>
                                <select id="sort" name="sort" class="form-control">
                                    <option value="recommended" @selected(($filters['sort'] ?? '') === 'recommended')>Rekomendasi</option>
                                    <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Harga terendah</option>
                                    <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Harga tertinggi</option>
                                </select>
                            </div>

                            <button type="submit" class="btn-main fx-slide w-100 mb-2"><span>Terapkan Filter</span></button>
                            <a href="{{ route('rooms.index') }}" class="btn-main btn-line fx-slide w-100"><span>Reset</span></a>
                        </form>
                    </aside>

                    {{-- Hasil pencarian --}}
                    <div class="col-lg-9">
                        @php
                            // Sembunyikan tipe kamar tanpa sisa kuota saat tanggal dipilih.
                            $visibleRoomTypes = $roomTypes->filter(
                                fn ($roomType) => !isset($roomType->available_units) || $roomType->available_units > 0
                            );
                        @endphp

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="text-muted fs-14">
                                {{ $visibleRoomTypes->count() }} tipe kamar ditampilkan
                            </div>
                        </div>

                        @if ($visibleRoomTypes->isEmpty())
                            <x-empty-state title="Kamar tidak tersedia untuk tanggal ini"
                                message="Coba ubah tanggal menginap atau kurangi filter pencarian.">
                                <a href="{{ route('rooms.index') }}" class="btn-main btn-line fx-slide"><span>Reset
                                        Pencarian</span></a>
                            </x-empty-state>
                        @else
                            <div class="row g-4">
                                @foreach ($visibleRoomTypes as $roomType)
                                    <div class="col-md-6 col-xl-4">
                                        <x-room-card :room-type="$roomType" :filters="$filters" :index="$loop->index" />
                                    </div>
                                @endforeach
                            </div>

                            <div class="mt-4">
                                {{ $roomTypes->links('pagination::bootstrap-5') }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </main>
@endsection
