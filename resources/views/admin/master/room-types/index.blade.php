@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">Master Data</h1>
                    <p>Kelola tipe kamar beserta tarif dasar dan fasilitasnya.</p>
                </div>
                <a href="{{ route('admin.room-types.create') }}" class="btn btn-primary btn-sm">Tambah Tipe Kamar</a>
            </div>
        </div>

        <div class="hk-pg-body">
            @include('admin.master._tabs')

            <div class="card card-border">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h6 class="mb-0">Daftar Tipe Kamar</h6>
                    <form action="{{ route('admin.room-types.index') }}" method="GET" class="d-flex gap-2">
                        <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm"
                            placeholder="Cari nama atau slug" style="min-width:220px">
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
                                    <tr>
                                        <td>
                                            <div class="text-dark fw-medium">{{ $roomType->name }}</div>
                                            <div class="fs-8 text-muted">{{ $roomType->slug }}</div>
                                        </td>
                                        <td class="text-end">Rp {{ number_format($roomType->base_price, 0, ',', '.') }}</td>
                                        <td class="text-end">Rp {{ number_format($roomType->weekend_price, 0, ',', '.') }}</td>
                                        <td class="text-center">{{ $roomType->capacity }} orang</td>
                                        <td class="text-center">
                                            <a href="{{ route('admin.rooms.index', ['room_type_id' => $roomType->id]) }}"
                                                class="text-decoration-none">
                                                {{ $roomType->rooms_count }} unit
                                            </a>
                                        </td>
                                        <td>
                                            @if ($roomType->is_active)
                                                <span class="badge bg-success">Aktif</span>
                                            @else
                                                <span class="badge bg-secondary">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <a href="{{ route('admin.rooms.index', ['room_type_id' => $roomType->id]) }}"
                                                class="btn btn-sm btn-outline-secondary">Kelola Unit</a>
                                            <a href="{{ route('admin.room-types.edit', $roomType) }}"
                                                class="btn btn-sm btn-outline-primary">Ubah</a>
                                            <form action="{{ route('admin.room-types.destroy', $roomType) }}" method="POST"
                                                class="d-inline" onsubmit="return confirm('Hapus tipe kamar {{ $roomType->name }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                            </form>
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
