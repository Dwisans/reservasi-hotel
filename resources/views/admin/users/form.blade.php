@extends('admin.layouts.app')

@section('content')
    @php($isEdit = $user->exists)

    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">{{ $isEdit ? 'Ubah Pengguna' : 'Tambah Pengguna' }}</h1>
                    <p>{{ $isEdit ? $user->name : 'Buat akun staf baru beserta rolenya.' }}</p>
                </div>
                <a href="{{ route('admin.users.index') }}" class="btn btn-light btn-sm">&larr; Kembali</a>
            </div>
        </div>

        <div class="hk-pg-body">
            @include('admin.partials.errors')

            <form action="{{ $isEdit ? route('admin.users.update', $user) : route('admin.users.store') }}" method="POST">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-xl-8">
                        <div class="card card-border">
                            <div class="card-header"><h6 class="mb-0">Data Pengguna</h6></div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="name">Nama lengkap <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('name') is-invalid @enderror"
                                            id="name" name="name" value="{{ old('name', $user->name) }}" required>
                                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="email">Email <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control @error('email') is-invalid @enderror"
                                            id="email" name="email" value="{{ old('email', $user->email) }}" required>
                                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="phone">Telepon</label>
                                        <input type="text" class="form-control @error('phone') is-invalid @enderror"
                                            id="phone" name="phone" value="{{ old('phone', $user->phone) }}">
                                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="role">Role <span class="text-danger">*</span></label>
                                        <select class="form-select @error('role') is-invalid @enderror" id="role" name="role" required>
                                            @foreach ($roles as $value => $label)
                                                <option value="{{ $value }}" @selected(old('role', $user->role) === $value)>
                                                    {{ $label }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-4">
                        <div class="card card-border mb-3">
                            <div class="card-header"><h6 class="mb-0">Keamanan</h6></div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label" for="password">
                                        Password {{ $isEdit ? '' : '*' }}
                                    </label>
                                    <input type="password" class="form-control @error('password') is-invalid @enderror"
                                        id="password" name="password" autocomplete="new-password"
                                        {{ $isEdit ? '' : 'required' }}>
                                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <div class="form-text">
                                        {{ $isEdit ? 'Kosongkan jika tidak ingin mengganti password.' : 'Minimal 8 karakter.' }}
                                    </div>
                                </div>
                                <div>
                                    <label class="form-label" for="password_confirmation">Ulangi password</label>
                                    <input type="password" class="form-control" id="password_confirmation"
                                        name="password_confirmation" autocomplete="new-password">
                                </div>
                            </div>
                        </div>

                        <div class="card card-border mb-3">
                            <div class="card-header"><h6 class="mb-0">Akses</h6></div>
                            <div class="card-body">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                                        @checked(old('is_active', $user->is_active))>
                                    <label class="form-check-label" for="is_active">Akun aktif (bisa masuk panel)</label>
                                </div>
                            </div>
                        </div>

                        <div class="card card-border">
                            <div class="card-body d-flex gap-2">
                                <button type="submit" class="btn btn-primary flex-fill">
                                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pengguna' }}
                                </button>
                                <a href="{{ route('admin.users.index') }}" class="btn btn-light">Batal</a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
