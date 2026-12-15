@extends('landing.layouts.app')

@section('title', 'Profil Saya — Hotel Nusantara')

@section('content')
    <main>
        <section class="relative pt-100 pb-50">
            <div class="gradient-edge-bottom color op-3"></div>

            <div class="container relative z-2">
                <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
                    <div>
                        <div class="subtitle s2 mb-2">Dasbor Tamu</div>
                        <h1 class="mb-0">Profil Saya</h1>
                    </div>
                    <a href="{{ route('my.bookings.index') }}" class="btn-main btn-line fx-slide">
                        <span>Lihat Reservasi Saya</span>
                    </a>
                </div>

                @if (session('success'))
                    <div class="alert alert-success fs-14">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger fs-14">{{ session('error') }}</div>
                @endif

                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="bg-white rounded-1 p-4 shadow-soft h-100">
                            <div class="d-flex align-items-center gap-3 pb-3 mb-4 border-bottom">
                                <div class="w-50px h-50px circle bg-color text-white d-flex align-items-center justify-content-center fw-bold fs-20 flex-shrink-0">
                                    {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                                </div>
                                <div>
                                    <h5 class="mb-0">{{ $user->name }}</h5>
                                    <div class="fs-13 text-muted">{{ $user->email }}</div>
                                </div>
                            </div>

                            <h5 class="mb-3"><i class="icofont-user-alt-3 me-2 id-color"></i>Data Diri</h5>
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

                                <button type="submit" class="btn-main fx-slide mt-4">
                                    <span>Simpan Perubahan</span>
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="bg-white rounded-1 p-4 shadow-soft h-100">
                            <h5 class="mb-3"><i class="icofont-lock me-2 id-color"></i>Ganti Password</h5>
                            <p class="fs-13 text-muted mb-3">Gunakan password minimal 8 karakter untuk menjaga keamanan akun Anda.</p>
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

                                <div class="mb-4">
                                    <label for="password_confirmation" class="fw-600 fs-14 mb-1 d-block">
                                        Konfirmasi password baru
                                    </label>
                                    <input type="password" id="password_confirmation" name="password_confirmation"
                                        class="form-control" autocomplete="new-password" minlength="8" required>
                                </div>

                                <button type="submit" class="btn-main btn-line fx-slide w-100">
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
