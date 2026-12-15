@extends('landing.layouts.app')

@section('title', 'Masuk — Hotel Nusantara')

@section('content')
    <main>
        <section class="relative pt-100 pb-50">
            <div class="gradient-edge-bottom color op-3"></div>

            <div class="container relative z-2">
                <div class="row justify-content-center">
                    <div class="col-lg-10 col-xl-9">
                        <div class="bg-white rounded-1 shadow-soft overflow-hidden">
                            <div class="row g-0">
                                <div class="col-lg-5 d-none d-lg-block relative">
                                    <img src="{{ asset('landing/images/hotel/suite-room/kamar-2-utama.webp') }}"
                                        alt="Hotel Nusantara" class="w-100 h-100"
                                        style="object-fit: cover; min-height: 460px;">
                                    <div class="abs bottom-0 start-0 w-100 p-4 text-light"
                                        style="background: linear-gradient(to top, rgba(0,0,0,.82), rgba(0,0,0,0));">
                                        <span class="badge bg-color text-white mb-2">Hotel Nusantara</span>
                                        <h4 class="text-white mb-1">Selamat Datang Kembali</h4>
                                        <p class="fs-13 mb-0 op-9">Kelola reservasi, unduh E-Voucher, dan ajukan
                                            reschedule kapan saja dengan mudah.</p>
                                    </div>
                                </div>

                                <div class="col-lg-7 p-4 p-md-5">
                                    <div class="mb-4">
                                        <div class="subtitle s2 mb-2">Akun Tamu</div>
                                        <h2 class="mb-1">Masuk ke Akun Anda</h2>
                                        <p class="text-muted fs-14 mb-0">Masukkan email dan kata sandi yang terdaftar.</p>
                                    </div>

                                    @if (session('status'))
                                        <div class="alert alert-success fs-14">{{ session('status') }}</div>
                                    @endif

                                    @if (session('url.intended') && str_contains(session('url.intended'), 'booking'))
                                        <div class="alert alert-info fs-14">
                                            <i class="icofont-info-circle me-1"></i>
                                            Silakan masuk untuk melanjutkan pemesanan.
                                        </div>
                                    @endif

                                    @if ($errors->any())
                                        <div class="alert alert-danger fs-14">
                                            {{ $errors->first() }}
                                        </div>
                                    @endif

                                    <form action="{{ route('login.store') }}" method="POST">
                                        @csrf

                                        <div class="mb-3">
                                            <label for="email" class="fw-600 fs-14 mb-1 d-block">Email</label>
                                            <input type="email" id="email" name="email" value="{{ old('email') }}"
                                                class="form-control @error('email') is-invalid @enderror"
                                                placeholder="nama@email.com" autocomplete="email" required autofocus>
                                            @error('email')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="mb-3">
                                            <label for="password" class="fw-600 fs-14 mb-1 d-block">Kata sandi</label>
                                            <input type="password" id="password" name="password"
                                                class="form-control @error('password') is-invalid @enderror"
                                                placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                                            @error('password')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="d-flex justify-content-between align-items-center mb-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="remember" id="remember"
                                                    value="1" @checked(old('remember'))>
                                                <label class="form-check-label fs-14" for="remember">Ingat saya</label>
                                            </div>
                                            <a href="{{ route('password.request') }}" class="fs-14 fw-600 id-color">
                                                Lupa password?
                                            </a>
                                        </div>

                                        <button type="submit" class="btn-main fx-slide w-100"><span>Masuk</span></button>
                                    </form>

                                    <p class="fs-14 text-center text-muted mt-4 mb-0">
                                        Belum punya akun?
                                        <a href="{{ route('register') }}" class="fw-600 id-color">Daftar sekarang</a>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
@endsection
