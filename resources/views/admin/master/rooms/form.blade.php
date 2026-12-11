@extends('admin.layouts.app')

@section('content')
    @php
        $isEdit = $room->exists;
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
                    <h1 class="pg-title">{{ $isEdit ? 'Ubah Kamar' : 'Tambah Kamar' }}</h1>
                    <p>{{ $isEdit ? 'Kamar '.$room->room_number : 'Daftarkan unit kamar fisik baru.' }}</p>
                </div>
                <a href="{{ route('admin.rooms.index') }}" class="btn btn-light btn-sm">&larr; Kembali</a>
            </div>
        </div>

        <div class="hk-pg-body">
            @include('admin.partials.errors')

            <form action="{{ $isEdit ? route('admin.rooms.update', $room) : route('admin.rooms.store') }}" method="POST">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="card card-border">
                    <div class="card-header"><h6 class="mb-0">Data Kamar</h6></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="room_type_id">Tipe kamar <span class="text-danger">*</span></label>
                                <select class="form-select @error('room_type_id') is-invalid @enderror" id="room_type_id"
                                    name="room_type_id" required>
                                    <option value="">Pilih tipe</option>
                                    @foreach ($roomTypes as $type)
                                        <option value="{{ $type->id }}" @selected((string) old('room_type_id', $room->room_type_id) === (string) $type->id)>
                                            {{ $type->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('room_type_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="room_number">Nomor kamar <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('room_number') is-invalid @enderror"
                                    id="room_number" name="room_number" value="{{ old('room_number', $room->room_number) }}" required>
                                @error('room_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="floor">Lantai <span class="text-danger">*</span></label>
                                <input type="number" min="0" max="99" class="form-control @error('floor') is-invalid @enderror"
                                    id="floor" name="floor" value="{{ old('floor', $room->floor) }}" required>
                                @error('floor')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="status">Status kamar <span class="text-danger">*</span></label>
                                <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status }}" @selected(old('status', $room->status) === $status)>
                                            {{ $statusLabels[$status] ?? $status }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-8">
                                <label class="form-label" for="notes">Catatan</label>
                                <input type="text" class="form-control @error('notes') is-invalid @enderror"
                                    id="notes" name="notes" value="{{ old('notes', $room->notes) }}"
                                    placeholder="mis. dekat lift, perlu perbaikan AC">
                                @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex gap-2">
                        <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Kamar' }}</button>
                        <a href="{{ route('admin.rooms.index') }}" class="btn btn-light">Batal</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
