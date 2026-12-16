@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">Tarif &amp; Promo</h1>
                    <p>Kode voucher diskon nominal atau persen beserta masa berlaku dan kuotanya.</p>
                </div>
                <a href="{{ route('admin.vouchers.create') }}" class="btn btn-primary btn-sm">
                    <span class="feather-icon me-1"><i data-feather="plus" style="width:14px;height:14px;"></i></span>
                    Tambah Voucher
                </a>
            </div>
        </div>

        <div class="hk-pg-body">
            @include('admin.pricing._tabs')

            <div class="card card-border">
                <div class="card-header card-header-action flex-wrap gap-2">
                    <h6 class="mb-0">Daftar Voucher</h6>
                    <form action="{{ route('admin.vouchers.index') }}" method="GET" class="d-flex flex-wrap gap-2">
                        <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm w-auto flex-grow-1"
                            placeholder="Cari kode voucher">
                        <button type="submit" class="btn btn-light btn-sm">Cari</button>
                        @if ($search !== '')
                            <a href="{{ route('admin.vouchers.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                        @endif
                    </form>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Diskon</th>
                                    <th class="text-end">Min. Belanja</th>
                                    <th>Masa Berlaku</th>
                                    <th class="text-center">Kuota</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($vouchers as $voucher)
                                    @php($isExpired = $voucher->end_date->lt(now()->startOfDay()))
                                    <tr>
                                        <td>
                                            <span class="fw-medium text-dark font-monospace">{{ $voucher->code }}</span>
                                        </td>
                                        <td>
                                            @if ($voucher->type === 'percent')
                                                <span class="badge badge-soft-info">{{ (float) $voucher->value }}%</span>
                                                @if ($voucher->max_discount)
                                                    <div class="fs-8 text-muted">
                                                        maks. Rp {{ number_format($voucher->max_discount, 0, ',', '.') }}
                                                    </div>
                                                @endif
                                            @else
                                                <span class="badge badge-soft-primary">
                                                    Rp {{ number_format($voucher->value, 0, ',', '.') }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-end">Rp {{ number_format($voucher->min_spend, 0, ',', '.') }}</td>
                                        <td class="fs-7">
                                            {{ $voucher->start_date->translatedFormat('d M Y') }}
                                            &ndash;
                                            {{ $voucher->end_date->translatedFormat('d M Y') }}
                                        </td>
                                        <td class="text-center">
                                            {{ $voucher->used_count }}/{!! $voucher->quota ?? '&infin;' !!}
                                        </td>
                                        <td>
                                            @if (! $voucher->is_active)
                                                <span class="badge badge-soft-secondary">Nonaktif</span>
                                            @elseif ($isExpired)
                                                <span class="badge badge-soft-dark">Kedaluwarsa</span>
                                            @else
                                                <span class="badge badge-soft-success">Aktif</span>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                                <a href="{{ route('admin.vouchers.edit', $voucher) }}"
                                                    class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
                                                    data-bs-toggle="tooltip" data-bs-placement="top" title="Ubah" aria-label="Ubah">
                                                    <span class="icon"><span class="feather-icon"><i data-feather="edit-2"></i></span></span>
                                                </a>
                                                <form action="{{ route('admin.vouchers.destroy', $voucher) }}" method="POST"
                                                    class="d-inline"
                                                    data-confirm-title="Hapus Voucher?"
                                                    data-confirm="Voucher {{ $voucher->code }} akan dihapus. Lanjutkan?"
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
                                        <td colspan="7" class="text-center text-muted py-5">Belum ada voucher.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($vouchers->hasPages())
                    <div class="card-footer">
                        {{ $vouchers->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
