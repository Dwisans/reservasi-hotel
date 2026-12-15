@extends('landing.layouts.app')

@section('title', 'Katalog Kamar — Hotel Nusantara')

@section('content')
    <main>
        {{-- Header Katalog dengan Latar Foto Hotel --}}
        <section class="jarallax relative pt-100 pb-50 text-light">
            <img src="{{ asset('landing/images/hotel/deluxe-room/kamar-2-utama.webp') }}" class="jarallax-img"
                alt="Katalog Kamar Hotel Nusantara">
            <div class="container relative z-2">
                <div class="spacer-single"></div>
                <div class="row g-3 align-items-end mb-4">
                    <div class="col-lg-8">
                        <div class="subtitle mb-2">Katalog Kamar</div>
                        <h1 class="mb-1 text-white">Temukan Kamar untuk Tanggal Anda</h1>
                        <p class="mb-0 op-9">Cek ketersediaan unit real-time beserta rincian tarif per malam tanpa biaya tersembunyi.</p>
                    </div>
                    <div class="col-lg-4 text-lg-end fs-14">
                        <span class="badge bg-blur px-3 py-2 fw-normal">
                            <i class="icofont-clock-time me-1"></i>Check-in 14.00 · Check-out 12.00 WIB
                        </span>
                    </div>
                </div>

                {{-- Widget Pencarian --}}
                <div class="bg-white text-dark p-4 rounded-1 shadow-soft">
                    <x-search-form :filters="$filters" submit-label="Ubah Pencarian" />
                </div>
            </div>
            <div class="gradient-edge-bottom h-100 color"></div>
            <div class="sw-overlay op-5"></div>
        </section>

        {{-- Daftar & Filter Kamar --}}
        <section class="relative pt-50 pb-50">
            <div class="container relative z-2">
                <div class="row g-4">
                    {{-- Panel filter --}}
                    <aside class="col-lg-3">
                        <form action="{{ route('rooms.index') }}" method="GET"
                            class="bg-white rounded-1 p-4 shadow-soft position-sticky" style="top: 100px;">
                            {{-- Pertahankan kriteria pencarian saat filter diubah. --}}
                            @foreach (['check_in_date', 'check_out_date', 'rooms', 'adults', 'children'] as $field)
                                @if (!empty($filters[$field]))
                                    <input type="hidden" name="{{ $field }}" value="{{ $filters[$field] }}">
                                @endif
                            @endforeach

                            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                                <h5 class="mb-0"><i class="icofont-filter me-1 id-color"></i>Filter</h5>
                                <a href="{{ route('rooms.index') }}" class="fs-13 id-color fw-600">Reset</a>
                            </div>

                            <div class="mb-3">
                                <label class="fw-600 fs-14 mb-2 d-block">Rentang harga / malam</label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <input type="number" name="price_min" class="form-control form-control-sm"
                                            placeholder="Min" min="0" step="50000" value="{{ $filters['price_min'] ?? '' }}">
                                    </div>
                                    <div class="col-6">
                                        <input type="number" name="price_max" class="form-control form-control-sm"
                                            placeholder="Maks" min="0" step="50000" value="{{ $filters['price_max'] ?? '' }}">
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="capacity" class="fw-600 fs-14 mb-2 d-block">Kapasitas minimal</label>
                                <select id="capacity" name="capacity" class="form-control form-control-sm">
                                    <option value="">Semua kapasitas</option>
                                    @for ($i = 1; $i <= 4; $i++)
                                        <option value="{{ $i }}" @selected((int) ($filters['capacity'] ?? 0) === $i)>
                                            {{ $i }}+ tamu
                                        </option>
                                    @endfor
                                </select>
                            </div>

                            <div class="mb-3">
                                <span class="fw-600 fs-14 mb-2 d-block">Fasilitas</span>
                                <div class="d-flex flex-column gap-1">
                                    @foreach ($amenities as $amenity)
                                        <div class="form-check fs-14 mb-0">
                                            <input class="form-check-input" type="checkbox" name="amenities[]"
                                                id="amenity-{{ $amenity->id }}" value="{{ $amenity->id }}"
                                                @checked(in_array($amenity->id, array_map('intval', (array) ($filters['amenities'] ?? [])), true))>
                                            <label class="form-check-label" for="amenity-{{ $amenity->id }}">
                                                {{ $amenity->name }}
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="sort" class="fw-600 fs-14 mb-2 d-block">Urutkan</label>
                                <select id="sort" name="sort" class="form-control form-control-sm">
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

                        <div class="bg-white rounded-1 p-3 shadow-soft mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="fs-14">
                                <strong class="text-dark">{{ $visibleRoomTypes->count() }}</strong>
                                <span class="text-muted">tipe kamar ditampilkan</span>
                            </div>
                            @if (!empty($filters['check_in_date']) && !empty($filters['check_out_date']))
                                <div class="fs-13 text-muted">
                                    <i class="icofont-calendar me-1 id-color"></i>
                                    {{ \Illuminate\Support\Carbon::parse($filters['check_in_date'])->locale('id')->translatedFormat('d M Y') }}
                                    &ndash;
                                    {{ \Illuminate\Support\Carbon::parse($filters['check_out_date'])->locale('id')->translatedFormat('d M Y') }}
                                    · {{ (int) ($filters['rooms'] ?? 1) }} kamar
                                </div>
                            @endif
                        </div>

                        @if ($visibleRoomTypes->isEmpty())
                            <x-empty-state title="Kamar tidak tersedia untuk tanggal ini"
                                message="Coba ubah tanggal menginap atau kurangi filter pencarian.">
                                <a href="{{ route('rooms.index') }}" class="btn-main btn-line fx-slide">
                                    <span>Reset Pencarian</span>
                                </a>
                            </x-empty-state>
                        @else
                            <div class="row g-4">
                                @foreach ($visibleRoomTypes as $roomType)
                                    <div class="col-md-6">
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
