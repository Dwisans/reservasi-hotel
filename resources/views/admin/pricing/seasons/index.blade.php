@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">Tarif &amp; Promo</h1>
                    <p>Periode high season menimpa tarif weekend dan weekday pada rentang tanggalnya.</p>
                </div>
                <a href="{{ route('admin.pricing.seasons.create') }}" class="btn btn-primary btn-sm">
                    <span class="feather-icon me-1"><i data-feather="plus" style="width:14px;height:14px;"></i></span>
                    Tambah Periode
                </a>
            </div>
        </div>

        <div class="hk-pg-body">
            @include('admin.pricing._tabs')

            <div class="card card-border">
                <div class="card-header card-header-action flex-wrap gap-2">
                    <h6 class="mb-0">Daftar High Season</h6>
                    <form action="{{ route('admin.pricing.seasons.index') }}" method="GET" class="d-flex flex-wrap gap-2">
                        <select name="room_type_id" class="form-select form-select-sm w-auto flex-grow-1">
                            <option value="">Semua tipe</option>
                            @foreach ($roomTypes as $type)
                                <option value="{{ $type->id }}" @selected((string) $roomTypeId === (string) $type->id)>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-light btn-sm">Filter</button>
                        <a href="{{ route('admin.pricing.seasons.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                    </form>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Tipe Kamar</th>
                                    <th>Nama Periode</th>
                                    <th>Rentang Tanggal</th>
                                    <th class="text-end">Tarif / Malam</th>
                                    <th class="text-center">Prioritas</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($seasons as $season)
                                    <tr>
                                        <td class="fw-medium text-dark">{{ $season->roomType?->name ?? '-' }}</td>
                                        <td>{{ $season->name }}</td>
                                        <td class="fs-7">
                                            {{ $season->start_date->translatedFormat('d M Y') }}
                                            &ndash;
                                            {{ $season->end_date->translatedFormat('d M Y') }}
                                        </td>
                                        <td class="text-end">Rp {{ number_format($season->price, 0, ',', '.') }}</td>
                                        <td class="text-center">{{ $season->priority }}</td>
                                        <td class="text-end text-nowrap">
                                            <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                                <a href="{{ route('admin.pricing.seasons.edit', $season) }}"
                                                    class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
                                                    data-bs-toggle="tooltip" data-bs-placement="top" title="Ubah" aria-label="Ubah">
                                                    <span class="icon"><span class="feather-icon"><i data-feather="edit-2"></i></span></span>
                                                </a>
                                                <form action="{{ route('admin.pricing.seasons.destroy', $season) }}" method="POST"
                                                    class="d-inline"
                                                    data-confirm-title="Hapus Periode High Season?"
                                                    data-confirm="Periode {{ $season->name }} akan dihapus. Lanjutkan?"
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
                                        <td colspan="6" class="text-center text-muted py-5">Belum ada periode high season.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($seasons->hasPages())
                    <div class="card-footer">
                        {{ $seasons->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
