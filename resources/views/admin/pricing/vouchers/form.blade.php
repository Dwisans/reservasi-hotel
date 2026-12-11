@extends('admin.layouts.app')

@section('content')
    @php($isEdit = $voucher->exists)

    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">{{ $isEdit ? 'Ubah Voucher' : 'Tambah Voucher' }}</h1>
                    <p>{{ $isEdit ? $voucher->code : 'Buat kode promo baru untuk tamu.' }}</p>
                </div>
                <a href="{{ route('admin.vouchers.index') }}" class="btn btn-light btn-sm">&larr; Kembali</a>
            </div>
        </div>

        <div class="hk-pg-body">
            @include('admin.partials.errors')

            <form action="{{ $isEdit ? route('admin.vouchers.update', $voucher) : route('admin.vouchers.store') }}" method="POST">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-xl-8">
                        <div class="card card-border">
                            <div class="card-header"><h6 class="mb-0">Data Voucher</h6></div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label" for="code">Kode voucher <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control text-uppercase font-monospace @error('code') is-invalid @enderror"
                                            id="code" name="code" value="{{ old('code', $voucher->code) }}"
                                            placeholder="mis. NATARU25" required>
                                        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="type">Tipe diskon <span class="text-danger">*</span></label>
                                        <select class="form-select @error('type') is-invalid @enderror" id="type" name="type" required>
                                            <option value="percent" @selected(old('type', $voucher->type) === 'percent')>Persen (%)</option>
                                            <option value="fixed" @selected(old('type', $voucher->type) === 'fixed')>Nominal (Rp)</option>
                                        </select>
                                        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="value">Nilai diskon <span class="text-danger">*</span></label>
                                        <input type="number" min="0.01" step="0.01" class="form-control @error('value') is-invalid @enderror"
                                            id="value" name="value" value="{{ old('value', (float) $voucher->value) }}" required>
                                        @error('value')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        <div class="form-text">Persen maksimal 100.</div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label" for="min_spend">Minimal belanja (Rp)</label>
                                        <input type="number" min="0" step="1000" class="form-control @error('min_spend') is-invalid @enderror"
                                            id="min_spend" name="min_spend" value="{{ old('min_spend', (float) $voucher->min_spend) }}">
                                        @error('min_spend')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="max_discount">Maksimal diskon (Rp)</label>
                                        <input type="number" min="0" step="1000" class="form-control @error('max_discount') is-invalid @enderror"
                                            id="max_discount" name="max_discount"
                                            value="{{ old('max_discount', $voucher->max_discount !== null ? (float) $voucher->max_discount : '') }}"
                                            placeholder="kosong = tanpa batas">
                                        @error('max_discount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        <div class="form-text">Umumnya dipakai untuk diskon persen.</div>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label" for="start_date">Mulai berlaku <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control @error('start_date') is-invalid @enderror"
                                            id="start_date" name="start_date"
                                            value="{{ old('start_date', $voucher->start_date?->toDateString()) }}" required>
                                        @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="end_date">Berakhir <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control @error('end_date') is-invalid @enderror"
                                            id="end_date" name="end_date"
                                            value="{{ old('end_date', $voucher->end_date?->toDateString()) }}" required>
                                        @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="quota">Kuota pemakaian</label>
                                        <input type="number" min="1" class="form-control @error('quota') is-invalid @enderror"
                                            id="quota" name="quota" value="{{ old('quota', $voucher->quota) }}"
                                            placeholder="kosong = tanpa batas">
                                        @error('quota')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        @if ($isEdit)
                                            <div class="form-text">Sudah dipakai {{ $voucher->used_count }} kali.</div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-4">
                        <div class="card card-border mb-3">
                            <div class="card-header"><h6 class="mb-0">Publikasi</h6></div>
                            <div class="card-body">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                                        @checked(old('is_active', $voucher->is_active))>
                                    <label class="form-check-label" for="is_active">Voucher dapat dipakai</label>
                                </div>
                            </div>
                        </div>

                        <div class="card card-border">
                            <div class="card-body d-flex gap-2">
                                <button type="submit" class="btn btn-primary flex-fill">
                                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Voucher' }}
                                </button>
                                <a href="{{ route('admin.vouchers.index') }}" class="btn btn-light">Batal</a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
