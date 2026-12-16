@extends('admin.layouts.app')

@section('content')
    @php
        $statusLabels = [
            'available' => 'Tersedia',
            'occupied' => 'Terisi',
            'dirty' => 'Kotor',
            'cleaning' => 'Dibersihkan',
            'maintenance' => 'Perbaikan',
        ];
    @endphp

    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">Master Data</h1>
                    <p>Nomor kamar fisik, lantai, tipe kamar, dan statusnya.</p>
                </div>
                <a href="{{ route('admin.rooms.create') }}" class="btn btn-primary btn-sm">
                    <span class="feather-icon me-1"><i data-feather="plus" style="width:14px;height:14px;"></i></span>
                    Tambah Kamar
                </a>
            </div>
        </div>

        <div class="hk-pg-body">
            @include('admin.master._tabs')

            <div class="card card-border">
                <div class="card-header card-header-action flex-wrap gap-2">
                    <h6 class="mb-0">Daftar Kamar</h6>
                    <form action="{{ route('admin.rooms.index') }}" method="GET" class="d-flex flex-wrap gap-2">
                        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm w-auto flex-grow-1"
                            placeholder="Cari nomor kamar">
                        <select name="room_type_id" class="form-select form-select-sm w-auto flex-grow-1">
                            <option value="">Semua tipe</option>
                            @foreach ($roomTypes as $type)
                                <option value="{{ $type->id }}" @selected((string) ($filters['room_type_id'] ?? '') === (string) $type->id)>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                        <select name="status" class="form-select form-select-sm w-auto flex-grow-1">
                            <option value="">Semua status</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>
                                    {{ $statusLabels[$status] ?? $status }}
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-light btn-sm">Filter</button>
                        <a href="{{ route('admin.rooms.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                    </form>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Nomor</th>
                                    <th>Tipe Kamar</th>
                                    <th class="text-center">Lantai</th>
                                    <th>Status</th>
                                    <th>Catatan</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rooms as $room)
                                    <tr>
                                        <td class="fw-medium text-dark">{{ $room->room_number }}</td>
                                        <td>{{ $room->roomType?->name ?? '-' }}</td>
                                        <td class="text-center">{{ $room->floor }}</td>
                                        <td><x-status-badge :status="$room->status" /></td>
                                        <td class="fs-7 text-muted">{{ \Illuminate\Support\Str::limit($room->notes, 50) ?: '—' }}</td>
                                        <td class="text-end text-nowrap">
                                            <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                                <a href="{{ route('admin.rooms.edit', $room) }}"
                                                    class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
                                                    data-bs-toggle="tooltip" data-bs-placement="top" title="Ubah" aria-label="Ubah">
                                                    <span class="icon"><span class="feather-icon"><i data-feather="edit-2"></i></span></span>
                                                </a>
                                                <form action="{{ route('admin.rooms.destroy', $room) }}" method="POST" class="d-inline"
                                                    data-confirm-title="Hapus Unit Kamar?"
                                                    data-confirm="Kamar {{ $room->room_number }} akan dihapus dari daftar unit. Lanjutkan?"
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
                                        <td colspan="6" class="text-center text-muted py-5">Tidak ada kamar pada filter ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($rooms->hasPages())
                    <div class="card-footer">
                        {{ $rooms->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
