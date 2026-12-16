@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">Master Data</h1>
                    <p>Fasilitas kamar yang bisa dipasang pada tiap tipe kamar.</p>
                </div>
                <a href="{{ route('admin.amenities.create') }}" class="btn btn-primary btn-sm">
                    <span class="feather-icon me-1"><i data-feather="plus" style="width:14px;height:14px;"></i></span>
                    Tambah Fasilitas
                </a>
            </div>
        </div>

        <div class="hk-pg-body">
            @include('admin.master._tabs')

            <div class="card card-border">
                <div class="card-header card-header-action flex-wrap gap-2">
                    <h6 class="mb-0">Daftar Fasilitas</h6>
                    <form action="{{ route('admin.amenities.index') }}" method="GET" class="d-flex flex-wrap gap-2">
                        <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm w-auto flex-grow-1"
                            placeholder="Cari fasilitas">
                        <button type="submit" class="btn btn-light btn-sm">Cari</button>
                        @if ($search !== '')
                            <a href="{{ route('admin.amenities.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                        @endif
                    </form>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Ikon</th>
                                    <th class="text-center">Dipakai</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($amenities as $amenity)
                                    <tr>
                                        <td class="fw-medium text-dark">{{ $amenity->name }}</td>
                                        <td class="fs-7 text-muted">
                                            @if ($amenity->icon)
                                                <span class="badge badge-soft-primary me-1"><i class="{{ $amenity->icon }}"></i></span>
                                                <span class="font-monospace fs-8">{{ $amenity->icon }}</span>
                                            @else
                                                &mdash;
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge badge-soft-secondary">{{ $amenity->room_types_count }} tipe kamar</span>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                                <a href="{{ route('admin.amenities.edit', $amenity) }}"
                                                    class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
                                                    data-bs-toggle="tooltip" data-bs-placement="top" title="Ubah" aria-label="Ubah">
                                                    <span class="icon"><span class="feather-icon"><i data-feather="edit-2"></i></span></span>
                                                </a>
                                                <form action="{{ route('admin.amenities.destroy', $amenity) }}" method="POST"
                                                    class="d-inline"
                                                    data-confirm-title="Hapus Fasilitas?"
                                                    data-confirm="Fasilitas {{ $amenity->name }} akan dihapus dari daftar. Lanjutkan?"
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
                                        <td colspan="4" class="text-center text-muted py-5">Belum ada fasilitas.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($amenities->hasPages())
                    <div class="card-footer">
                        {{ $amenities->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
