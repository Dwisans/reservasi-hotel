@extends('admin.layouts.app')

@section('content')
    @php($isEdit = $addon->exists)

    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">{{ $isEdit ? 'Ubah Layanan' : 'Tambah Layanan' }}</h1>
                    <p>{{ $isEdit ? $addon->name : 'Layanan tambahan baru untuk tamu.' }}</p>
                </div>
                <a href="{{ route('admin.addons.index') }}" class="btn btn-light btn-sm">&larr; Kembali</a>
            </div>
        </div>

        <div class="hk-pg-body">
            @include('admin.partials.errors')

            <form action="{{ $isEdit ? route('admin.addons.update', $addon) : route('admin.addons.store') }}" method="POST">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="card card-border">
                    <div class="card-header"><h6 class="mb-0">Data Layanan</h6></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="name">Nama layanan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror"
                                    id="name" name="name" value="{{ old('name', $addon->name) }}"
                                    placeholder="mis. Extra Bed" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="price">Harga (Rp) <span class="text-danger">*</span></label>
                                <input type="number" min="0" step="1000" class="form-control @error('price') is-invalid @enderror"
                                    id="price" name="price" value="{{ old('price', (float) $addon->price) }}" required>
                                @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="unit_type">Satuan <span class="text-danger">*</span></label>
                                <select class="form-select @error('unit_type') is-invalid @enderror" id="unit_type" name="unit_type" required>
                                    @foreach ($units as $value => $label)
                                        <option value="{{ $value }}" @selected(old('unit_type', $addon->unit_type) === $value)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('unit_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                                        @checked(old('is_active', $addon->is_active))>
                                    <label class="form-check-label" for="is_active">Tersedia untuk dipesan</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex gap-2">
                        <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Layanan' }}</button>
                        <a href="{{ route('admin.addons.index') }}" class="btn btn-light">Batal</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
