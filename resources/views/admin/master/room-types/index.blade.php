@extends('admin.layouts.app')

@section('title', 'Tipe Kamar — Master Data')

@section('content')
    @php
        $hotelFolders = ['standard-room', 'deluxe-room', 'family-room', 'suite-room'];
    @endphp

    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">Master Data</h1>
                    <p class="mb-0">Kelola tipe kamar beserta tarif dasar, kapasitas, foto, dan fasilitasnya.</p>
                </div>
                <a href="{{ route('admin.room-types.create') }}" class="btn btn-primary btn-sm">
                    <span class="feather-icon me-1"><i data-feather="plus" style="width:14px;height:14px;"></i></span>
                    Tambah Tipe Kamar
                </a>
            </div>
        </div>

        <div class="hk-pg-body">
            @include('admin.master._tabs')

            <div class="card card-border">
                <div class="card-header card-header-action flex-wrap gap-2">
                    <h6 class="mb-0">Daftar Tipe Kamar</h6>
                    <form action="{{ route('admin.room-types.index') }}" method="GET" class="d-flex flex-wrap gap-2">
                        <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm w-auto flex-grow-1"
                            placeholder="Cari nama atau slug">
                        <button type="submit" class="btn btn-light btn-sm">Cari</button>
                        @if ($search !== '')
                            <a href="{{ route('admin.room-types.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                        @endif
                    </form>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Tipe Kamar</th>
                                    <th class="text-end">Tarif Weekday</th>
                                    <th class="text-end">Tarif Weekend</th>
                                    <th class="text-center">Kapasitas</th>
                                    <th class="text-center">Unit</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($roomTypes as $roomType)
                                    @php
                                        $slug = in_array($roomType->slug, $hotelFolders, true) ? $roomType->slug : 'deluxe-room';
                                        $primaryImg = $roomType->relationLoaded('images')
                                            ? ($roomType->images->firstWhere('is_primary', true) ?? $roomType->images->first())
                                            : null;
                                        $thumbUrl = $primaryImg
                                            ? asset('storage/' . $primaryImg->image_path)
                                            : asset("landing/images/hotel/{$slug}/kamar-1-utama.webp");
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="{{ $thumbUrl }}" alt="{{ $roomType->name }}"
                                                    class="rounded border flex-shrink-0"
                                                    style="width:64px;height:46px;object-fit:cover;">
                                                <div>
                                                    <div class="text-dark fw-medium">{{ $roomType->name }}</div>
                                                    <div class="fs-8 text-muted font-monospace">{{ $roomType->slug }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-end fw-medium">Rp {{ number_format($roomType->base_price, 0, ',', '.') }}</td>
                                        <td class="text-end fw-medium">Rp {{ number_format($roomType->weekend_price, 0, ',', '.') }}</td>
                                        <td class="text-center">{{ $roomType->capacity }} orang</td>
                                        <td class="text-center">
                                            <a href="{{ route('admin.rooms.index', ['room_type_id' => $roomType->id]) }}"
                                                class="badge badge-soft-primary text-decoration-none">
                                                {{ $roomType->rooms_count }} unit
                                            </a>
                                        </td>
                                        <td>
                                            @if ($roomType->is_active)
                                                <span class="badge badge-soft-success">Aktif</span>
                                            @else
                                                <span class="badge badge-soft-secondary">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                                <a href="{{ route('admin.rooms.index', ['room_type_id' => $roomType->id]) }}"
                                                    class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
                                                    data-bs-toggle="tooltip" data-bs-placement="top" title="Kelola Unit" aria-label="Kelola Unit">
                                                    <span class="icon"><span class="feather-icon"><i data-feather="layers"></i></span></span>
                                                </a>
                                                <a href="{{ route('admin.room-types.edit', $roomType) }}"
                                                    class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
                                                    data-bs-toggle="tooltip" data-bs-placement="top" title="Ubah" aria-label="Ubah">
                                                    <span class="icon"><span class="feather-icon"><i data-feather="edit-2"></i></span></span>
                                                </a>
                                                <form action="{{ route('admin.room-types.destroy', $roomType) }}" method="POST"
                                                    class="d-inline"
                                                    data-confirm-title="Hapus Tipe Kamar?"
                                                    data-confirm="Tipe kamar {{ $roomType->name }} akan dihapus permanen. Lanjutkan?"
                                                    data-confirm-btn="Ya, Hapus">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover del-button"
                                                        data-bs-toggle="tooltip" data-bs-placement="top" title="Hapus" aria-label="Hapus">
                                                        <span class="icon"><span class="feather-icon"><i data-feather="trash-2"></i></span></span>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-5">
                                            Belum ada tipe kamar{{ $search !== '' ? ' yang cocok dengan pencarian.' : '.' }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($roomTypes->hasPages())
                    <div class="card-footer">
                        {{ $roomTypes->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
