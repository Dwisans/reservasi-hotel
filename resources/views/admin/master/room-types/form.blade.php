@extends('admin.layouts.app')

@section('content')
    @php
        $isEdit = $roomType->exists;
        $selected = old('amenities', $selectedAmenities);
        $existingImages = $isEdit ? $roomType->images()->orderBy('sort_order')->get() : collect();
        $units = $units ?? collect();
        $unitStatusLabels = [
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
                    <h1 class="pg-title">{{ $isEdit ? 'Ubah Tipe Kamar' : 'Tambah Tipe Kamar' }}</h1>
                    <p>{{ $isEdit ? $roomType->name : 'Lengkapi tarif, kapasitas, dan fasilitas tipe kamar baru.' }}</p>
                </div>
                <a href="{{ route('admin.room-types.index') }}" class="btn btn-light btn-sm">&larr; Kembali</a>
            </div>
        </div>

        <div class="hk-pg-body">
            @include('admin.partials.errors')

            <form action="{{ $isEdit ? route('admin.room-types.update', $roomType) : route('admin.room-types.store') }}"
                method="POST" enctype="multipart/form-data">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-xl-8">
                        <div class="card card-border mb-3">
                            <div class="card-header"><h6 class="mb-0">Informasi Tipe Kamar</h6></div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-8">
                                        <label class="form-label" for="name">Nama tipe kamar <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('name') is-invalid @enderror"
                                            id="name" name="name" value="{{ old('name', $roomType->name) }}" required>
                                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="slug">Slug</label>
                                        <input type="text" class="form-control @error('slug') is-invalid @enderror"
                                            id="slug" name="slug" value="{{ old('slug', $roomType->slug) }}"
                                            placeholder="otomatis dari nama">
                                        @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        <div class="form-text">Dipakai pada URL katalog: /rooms/slug.</div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label" for="base_price">Tarif weekday (Rp) <span class="text-danger">*</span></label>
                                        <input type="number" min="0" step="1000" class="form-control @error('base_price') is-invalid @enderror"
                                            id="base_price" name="base_price" value="{{ old('base_price', (float) $roomType->base_price) }}" required>
                                        @error('base_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="weekend_price">Tarif weekend (Rp) <span class="text-danger">*</span></label>
                                        <input type="number" min="0" step="1000" class="form-control @error('weekend_price') is-invalid @enderror"
                                            id="weekend_price" name="weekend_price" value="{{ old('weekend_price', (float) $roomType->weekend_price) }}" required>
                                        @error('weekend_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label" for="capacity">Kapasitas (orang) <span class="text-danger">*</span></label>
                                        <input type="number" min="1" max="20" class="form-control @error('capacity') is-invalid @enderror"
                                            id="capacity" name="capacity" value="{{ old('capacity', $roomType->capacity) }}" required>
                                        @error('capacity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="size">Luas (m&sup2;) <span class="text-danger">*</span></label>
                                        <input type="number" min="1" class="form-control @error('size') is-invalid @enderror"
                                            id="size" name="size" value="{{ old('size', $roomType->size) }}" required>
                                        @error('size')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="bed_type">Tipe tempat tidur <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('bed_type') is-invalid @enderror"
                                            id="bed_type" name="bed_type" value="{{ old('bed_type', $roomType->bed_type) }}"
                                            placeholder="mis. King, Twin" required>
                                        @error('bed_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label" for="description">Deskripsi</label>
                                        <textarea class="form-control @error('description') is-invalid @enderror"
                                            id="description" name="description" rows="4">{{ old('description', $roomType->description) }}</textarea>
                                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card card-border">
                            <div class="card-header"><h6 class="mb-0">Fasilitas Kamar</h6></div>
                            <div class="card-body">
                                @forelse ($amenities as $amenity)
                                    <div class="form-check form-check-inline mb-2">
                                        <input class="form-check-input" type="checkbox" id="amenity{{ $amenity->id }}"
                                            name="amenities[]" value="{{ $amenity->id }}" @checked(in_array($amenity->id, $selected))>
                                        <label class="form-check-label" for="amenity{{ $amenity->id }}">{{ $amenity->name }}</label>
                                    </div>
                                @empty
                                    <p class="text-muted mb-0">Belum ada fasilitas. Tambahkan melalui tab Fasilitas.</p>
                                @endforelse
                            </div>
                        </div>

                        @if ($isEdit)
                            <div class="card card-border mt-3">
                                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <h6 class="mb-0">Unit Kamar ({{ $units->count() }})</h6>
                                    <a href="{{ route('admin.rooms.create', ['room_type_id' => $roomType->id]) }}"
                                        class="btn btn-primary btn-sm">Tambah Unit</a>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover align-middle mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Nomor</th>
                                                    <th class="text-center">Lantai</th>
                                                    <th>Status</th>
                                                    <th>Catatan</th>
                                                    <th class="text-end">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse ($units as $unit)
                                                    <tr>
                                                        <td class="fw-medium text-dark">{{ $unit->room_number }}</td>
                                                        <td class="text-center">{{ $unit->floor }}</td>
                                                        <td>{{ $unitStatusLabels[$unit->status] ?? $unit->status }}</td>
                                                        <td class="fs-8 text-muted">
                                                            {{ \Illuminate\Support\Str::limit($unit->notes, 40) ?: '—' }}
                                                        </td>
                                                        <td class="text-end">
                                                            <a href="{{ route('admin.rooms.edit', $unit) }}"
                                                                class="btn btn-xs btn-outline-light text-dark d-inline-flex align-items-center gap-1"
                                                                title="Edit Unit">
                                                                <span class="feather-icon"><i data-feather="edit-2" style="width:12px;height:12px;"></i></span>
                                                                <span>Edit Unit</span>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="5" class="text-center text-muted py-3">
                                                            Belum ada unit fisik untuk tipe kamar ini.
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="card-footer fs-8 text-muted">
                                    Nomor &amp; lantai di sini adalah data yang tampil di katalog dan tape chart.
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="col-xl-4">
                        <div class="card card-border mb-3">
                            <div class="card-header"><h6 class="mb-0">Publikasi</h6></div>
                            <div class="card-body">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                                        @checked(old('is_active', $roomType->is_active))>
                                    <label class="form-check-label" for="is_active">Tampilkan di katalog publik</label>
                                </div>
                            </div>
                        </div>

                        <div class="card card-border mb-3">
                            <div class="card-header card-header-action">
                                <h6 class="mb-0">Foto Tipe Kamar ({{ $existingImages->count() }})</h6>
                            </div>
                            <div class="card-body">
                                @if ($existingImages->isNotEmpty())
                                    <div class="row g-2 mb-3">
                                        @foreach ($existingImages as $image)
                                            <div class="col-6">
                                                <div class="border rounded p-1 bg-light position-relative">
                                                    <img src="{{ $image->url() }}" alt="Foto {{ $roomType->name }}"
                                                        class="w-100 rounded" style="height:82px;object-fit:cover">
                                                    <div class="d-flex align-items-center justify-content-between gap-1 mt-1 px-1">
                                                        @if ($image->is_primary)
                                                            <span class="badge badge-soft-success">Utama</span>
                                                        @else
                                                            <button type="submit" form="img-primary-{{ $image->id }}"
                                                                class="btn btn-xs btn-outline-light text-dark py-0 px-1 fs-8">
                                                                Jadikan Utama
                                                            </button>
                                                        @endif
                                                        <button type="submit" form="img-del-{{ $image->id }}"
                                                            class="btn btn-icon btn-xs btn-flush-dark btn-rounded flush-soft-hover"
                                                            data-bs-toggle="tooltip" title="Hapus foto" aria-label="Hapus foto">
                                                            <span class="icon"><span class="feather-icon"><i data-feather="trash-2" style="width:13px;height:13px;"></i></span></span>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                                <label class="form-label" for="images">Unggah foto baru</label>
                                <input type="file" class="form-control @if ($errors->has('images') || $errors->has('images.*')) is-invalid @endif"
                                    id="images" name="images[]" accept="image/*" multiple>
                                @error('images')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                @error('images.*')<div class="text-danger fs-8 mt-1">{{ $message }}</div>@enderror
                                <div class="form-text">Bisa pilih lebih dari satu foto sekaligus (maks. 5 MB per foto). Foto pertama otomatis jadi foto utama bila belum ada.</div>
                            </div>
                        </div>

                        <div class="card card-border">
                            <div class="card-body d-flex gap-2">
                                <button type="submit" class="btn btn-primary flex-fill">
                                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Tipe Kamar' }}
                                </button>
                                <a href="{{ route('admin.room-types.index') }}" class="btn btn-light">Batal</a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            @if ($isEdit && $existingImages->isNotEmpty())
                @foreach ($existingImages as $image)
                    <form id="img-primary-{{ $image->id }}"
                        action="{{ route('admin.room-types.images.primary', [$roomType, $image]) }}"
                        method="POST" class="d-none">
                        @csrf
                        @method('PATCH')
                    </form>
                    <form id="img-del-{{ $image->id }}"
                        action="{{ route('admin.room-types.images.destroy', [$roomType, $image]) }}"
                        method="POST" class="d-none"
                        data-confirm-title="Hapus Foto?"
                        data-confirm="Foto ini akan dihapus dari tipe kamar {{ $roomType->name }}."
                        data-confirm-btn="Ya, Hapus">
                        @csrf
                        @method('DELETE')
                    </form>
                @endforeach
            @endif
        </div>
    </div>
@endsection
