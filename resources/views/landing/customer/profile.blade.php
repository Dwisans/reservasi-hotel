@extends('landing.layouts.app')

@section('content')
    <main>
        <section class="relative pt-100 pb-50">
            <div class="gradient-edge-bottom color op-3"></div>

            <div class="container relative z-2">
                <div class="row justify-content-center">
                    <div class="col-lg-6 col-md-8">
                        <div class="mb-4">
                            <div class="subtitle s2 mb-2">Dasbor Tamu</div>
                            <h1 class="mb-0">Profil Saya</h1>
                        </div>

                        @if (session('success'))
                            <div class="alert alert-success">{{ session('success') }}</div>
                        @endif
                        @if (session('error'))
                            <div class="alert alert-danger">{{ session('error') }}</div>
                        @endif

                        <div class="bg-white rounded-1 p-4 shadow-soft mb-4">
                            <h5 class="mb-3">Data Diri</h5>
                            <form action="{{ route('my.profile.update') }}" method="POST">
                                @csrf
                                @method('PUT')

                                <div class="row g-3">
                                    <div class="col-12">
                                        <label for="name" class="fw-600 fs-14 mb-1 d-block">Nama lengkap</label>
                                        <input type="text" id="name" name="name"
                                            class="form-control @error('name') is-invalid @enderror"
                                            value="{{ old('name', $user->name) }}" maxlength="100" required>
                                        @error('name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-md-6">
                                        <label for="email" class="fw-600 fs-14 mb-1 d-block">Email</label>
                                        <input type="email" id="email" name="email"
                                            class="form-control @error('email') is-invalid @enderror"
                                            value="{{ old('email', $user->email) }}" maxlength="150" required>
                                        @error('email')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-md-6">
                                        <label for="phone" class="fw-600 fs-14 mb-1 d-block">Nomor WhatsApp</label>
                                        <input type="text" id="phone" name="phone"
                                            class="form-control @error('phone') is-invalid @enderror"
                                            value="{{ old('phone', $user->phone) }}" maxlength="20">
                                        @error('phone')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <button type="submit" class="btn-main fx-slide w-100 mt-3">
                                    <span>Simpan Perubahan</span>
                                </button>
                            </form>
                        </div>

                        <div class="bg-white rounded-1 p-4 shadow-soft">
                            <h5 class="mb-3">Ganti Password</h5>
                            <form action="{{ route('my.profile.password') }}" method="POST">
                                @csrf
                                @method('PUT')

                                <div class="mb-3">
                                    <label for="current_password" class="fw-600 fs-14 mb-1 d-block">
                                        Password saat ini
                                    </label>
                                    <input type="password" id="current_password" name="current_password"
                                        class="form-control @error('current_password') is-invalid @enderror"
                                        autocomplete="current-password" required>
                                    @error('current_password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="password" class="fw-600 fs-14 mb-1 d-block">
                                        Password baru
                                    </label>
                                    <input type="password" id="password" name="password"
                                        class="form-control @error('password') is-invalid @enderror"
                                        autocomplete="new-password" minlength="8" required>
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="password_confirmation" class="fw-600 fs-14 mb-1 d-block">
                                        Konfirmasi password baru
                                    </label>
                                    <input type="password" id="password_confirmation" name="password_confirmation"
                                        class="form-control" autocomplete="new-password" minlength="8" required>
                                </div>

                                <button type="submit" class="btn-main fx-slide w-100 mt-3">
                                    <span>Ubah Password</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
@endsection
