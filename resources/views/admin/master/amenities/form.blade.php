@extends('admin.layouts.app')

@section('content')
    @php($isEdit = $amenity->exists)

    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">{{ $isEdit ? 'Ubah Fasilitas' : 'Tambah Fasilitas' }}</h1>
                    <p>{{ $isEdit ? $amenity->name : 'Fasilitas baru untuk dipasang pada tipe kamar.' }}</p>
                </div>
                <a href="{{ route('admin.amenities.index') }}" class="btn btn-light btn-sm">&larr; Kembali</a>
            </div>
        </div>

        <div class="hk-pg-body">
            @include('admin.partials.errors')

            <form action="{{ $isEdit ? route('admin.amenities.update', $amenity) : route('admin.amenities.store') }}"
                method="POST">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="card card-border">
                    <div class="card-header"><h6 class="mb-0">Data Fasilitas</h6></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="name">Nama fasilitas <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror"
                                    id="name" name="name" value="{{ old('name', $amenity->name) }}" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="icon">Ikon</label>
                                <input type="text" class="form-control @error('icon') is-invalid @enderror"
                                    id="icon" name="icon" value="{{ old('icon', $amenity->icon) }}"
                                    placeholder="mis. bi bi-wifi">
                                @error('icon')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">Opsional — kelas ikon yang dipakai di halaman detail kamar.</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex gap-2">
                        <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Fasilitas' }}</button>
                        <a href="{{ route('admin.amenities.index') }}" class="btn btn-light">Batal</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
