@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">Tarif &amp; Promo</h1>
                    <p>Tarif dasar per tipe kamar. Perubahan langsung dipakai perhitungan booking berikutnya.</p>
                </div>
            </div>
        </div>

        <div class="hk-pg-body">
            @include('admin.pricing._tabs')

            <div class="alert alert-light border fs-7">
                <strong>Urutan prioritas tarif:</strong> High Season &gt; Weekend (Jumat &amp; Sabtu) &gt; Weekday.
                Kolom pratinjau memakai tanggal {{ $weekdayDate->translatedFormat('d M Y') }} (weekday) dan
                {{ $weekendDate->translatedFormat('d M Y') }} (weekend).
            </div>

            <form action="{{ route('admin.pricing.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="card card-border">
                    <div class="card-header"><h6 class="mb-0">Tarif Dasar per Tipe Kamar</h6></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Tipe Kamar</th>
                                        <th style="min-width:160px">Tarif Weekday (Rp)</th>
                                        <th style="min-width:160px">Tarif Weekend (Rp)</th>
                                        <th>Pratinjau Berlaku</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($roomTypes as $roomType)
                                        @php($preview = $previews[$roomType->id] ?? [])
                                        <tr>
                                            <td>
                                                <div class="fw-medium text-dark">{{ $roomType->name }}</div>
                                                <div class="fs-8 text-muted">{{ $roomType->slug }}</div>
                                            </td>
                                            <td>
                                                <input type="number" min="0" step="1000" class="form-control form-control-sm"
                                                    name="prices[{{ $roomType->id }}][base_price]"
                                                    value="{{ old('prices.'.$roomType->id.'.base_price', (float) $roomType->base_price) }}"
                                                    required>
                                            </td>
                                            <td>
                                                <input type="number" min="0" step="1000" class="form-control form-control-sm"
                                                    name="prices[{{ $roomType->id }}][weekend_price]"
                                                    value="{{ old('prices.'.$roomType->id.'.weekend_price', (float) $roomType->weekend_price) }}"
                                                    required>
                                            </td>
                                            <td class="fs-7">
                                                <div>Weekday: <strong>Rp {{ number_format($preview['weekday'] ?? 0, 0, ',', '.') }}</strong></div>
                                                <div>Weekend: <strong>Rp {{ number_format($preview['weekend'] ?? 0, 0, ',', '.') }}</strong></div>
                                                @if (! empty($preview['season']))
                                                    <div class="text-info">
                                                        High season ({{ $preview['season_name'] }}):
                                                        <strong>Rp {{ number_format($preview['season'], 0, ',', '.') }}</strong>
                                                    </div>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-5">Belum ada tipe kamar.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @if ($roomTypes->isNotEmpty())
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">Simpan Semua Tarif</button>
                        </div>
                    @endif
                </div>
            </form>
        </div>
    </div>
@endsection
