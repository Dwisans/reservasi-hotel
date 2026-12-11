@extends('admin.layouts.app')

@section('content')
    @php($isEdit = $season->exists)

    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">{{ $isEdit ? 'Ubah Periode High Season' : 'Tambah Periode High Season' }}</h1>
                    <p>{{ $isEdit ? $season->name : 'Periode tarif khusus untuk satu tipe kamar.' }}</p>
                </div>
                <a href="{{ route('admin.pricing.seasons.index') }}" class="btn btn-light btn-sm">&larr; Kembali</a>
            </div>
        </div>

        <div class="hk-pg-body">
            @include('admin.partials.errors')

            <form action="{{ $isEdit ? route('admin.pricing.seasons.update', $season) : route('admin.pricing.seasons.store') }}"
                method="POST">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="card card-border">
                    <div class="card-header"><h6 class="mb-0">Data Periode</h6></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="room_type_id">Tipe kamar <span class="text-danger">*</span></label>
                                <select class="form-select @error('room_type_id') is-invalid @enderror" id="room_type_id"
                                    name="room_type_id" required>
                                    <option value="">Pilih tipe</option>
                                    @foreach ($roomTypes as $type)
                                        <option value="{{ $type->id }}" @selected((string) old('room_type_id', $season->room_type_id) === (string) $type->id)>
                                            {{ $type->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('room_type_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="name">Nama periode <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror"
                                    id="name" name="name" value="{{ old('name', $season->name) }}"
                                    placeholder="mis. Nataru 2026" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="start_date">Mulai <span class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('start_date') is-invalid @enderror"
                                    id="start_date" name="start_date"
                                    value="{{ old('start_date', $season->start_date?->toDateString()) }}" required>
                                @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="end_date">Selesai <span class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('end_date') is-invalid @enderror"
                                    id="end_date" name="end_date"
                                    value="{{ old('end_date', $season->end_date?->toDateString()) }}" required>
                                @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="price">Tarif (Rp) <span class="text-danger">*</span></label>
                                <input type="number" min="0" step="1000" class="form-control @error('price') is-invalid @enderror"
                                    id="price" name="price" value="{{ old('price', (float) $season->price) }}" required>
                                @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="priority">Prioritas</label>
                                <input type="number" min="0" max="255" class="form-control @error('priority') is-invalid @enderror"
                                    id="priority" name="priority" value="{{ old('priority', $season->priority ?? 0) }}">
                                @error('priority')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <div class="alert alert-light border fs-7 mb-0">
                                    Periode untuk tipe kamar yang sama tidak boleh beririsan. Jika dua periode
                                    beririsan pada data lama, prioritas terbesar yang dipakai.
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex gap-2">
                        <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Periode' }}</button>
                        <a href="{{ route('admin.pricing.seasons.index') }}" class="btn btn-light">Batal</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
