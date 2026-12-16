@extends('admin.layouts.app')

@section('content')
    @php
        $unitLabels = [
            'fixed' => 'Per sekali',
            'per_night' => 'Per malam',
            'per_person' => 'Per orang',
        ];
    @endphp

    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">Master Data</h1>
                    <p>Layanan tambahan yang bisa dipilih tamu saat memesan.</p>
                </div>
                <a href="{{ route('admin.addons.create') }}" class="btn btn-primary btn-sm">
                    <span class="feather-icon me-1"><i data-feather="plus" style="width:14px;height:14px;"></i></span>
                    Tambah Layanan
                </a>
            </div>
        </div>

        <div class="hk-pg-body">
            @include('admin.master._tabs')

            <div class="card card-border">
                <div class="card-header card-header-action flex-wrap gap-2">
                    <h6 class="mb-0">Daftar Layanan Tambahan</h6>
                    <form action="{{ route('admin.addons.index') }}" method="GET" class="d-flex flex-wrap gap-2">
                        <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm w-auto flex-grow-1"
                            placeholder="Cari layanan">
                        <button type="submit" class="btn btn-light btn-sm">Cari</button>
                        @if ($search !== '')
                            <a href="{{ route('admin.addons.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                        @endif
                    </form>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th class="text-end">Harga</th>
                                    <th>Satuan</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($addons as $addon)
                                    <tr>
                                        <td class="fw-medium text-dark">{{ $addon->name }}</td>
                                        <td class="text-end">Rp {{ number_format($addon->price, 0, ',', '.') }}</td>
                                        <td>{{ $unitLabels[$addon->unit_type] ?? $addon->unit_type }}</td>
                                        <td>
                                            @if ($addon->is_active)
                                                <span class="badge badge-soft-success">Aktif</span>
                                            @else
                                                <span class="badge badge-soft-secondary">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                                <a href="{{ route('admin.addons.edit', $addon) }}"
                                                    class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
                                                    data-bs-toggle="tooltip" data-bs-placement="top" title="Ubah" aria-label="Ubah">
                                                    <span class="icon"><span class="feather-icon"><i data-feather="edit-2"></i></span></span>
                                                </a>
                                                <form action="{{ route('admin.addons.destroy', $addon) }}" method="POST"
                                                    class="d-inline"
                                                    data-confirm-title="Hapus Layanan Tambahan?"
                                                    data-confirm="Layanan {{ $addon->name }} akan dihapus dari daftar. Lanjutkan?"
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
                                        <td colspan="5" class="text-center text-muted py-5">Belum ada layanan tambahan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($addons->hasPages())
                    <div class="card-footer">
                        {{ $addons->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
