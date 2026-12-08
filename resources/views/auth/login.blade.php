@extends('landing.layouts.app')

@section('content')
    <main>
        <section class="relative pt-100 pb-50">
            <div class="gradient-edge-bottom color op-3"></div>

            <div class="container relative z-2">
                <div class="row justify-content-center">
                    <div class="col-lg-5 col-md-8">
                        <div class="text-center mb-4">
                            <div class="subtitle s2 mb-2">Akun Tamu</div>
                            <h1 class="mb-0">Masuk</h1>
                        </div>

                        @if (session('status'))
                            <div class="alert alert-success">{{ session('status') }}</div>
                        @endif

                        @if (session('url.intended') && str_contains(session('url.intended'), 'booking'))
                            <div class="alert alert-info fs-14">
                                Silakan masuk untuk melanjutkan pemesanan.
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger fs-14">
                                {{ $errors->first() }}
                            </div>
                        @endif

                        <div class="bg-white rounded-1 p-4 shadow-soft">
                            <form action="{{ route('login.store') }}" method="POST">
                                @csrf

                                <div class="mb-3">
                                    <label for="email" class="fw-600 fs-14 mb-1 d-block">Email</label>
                                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                                        class="form-control @error('email') is-invalid @enderror"
                                        autocomplete="email" required autofocus>
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="password" class="fw-600 fs-14 mb-1 d-block">Kata sandi</label>
                                    <input type="password" id="password" name="password"
                                        class="form-control @error('password') is-invalid @enderror"
                                        autocomplete="current-password" required>
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="remember" id="remember"
                                            value="1" @checked(old('remember'))>
                                        <label class="form-check-label fs-14" for="remember">Ingat saya</label>
                                    </div>
                                    <a href="{{ route('password.request') }}" class="fs-14 fw-600">
                                        Lupa password?
                                    </a>
                                </div>

                                <button type="submit" class="btn-main fx-slide w-100"><span>Masuk</span></button>
                            </form>

                            <p class="fs-14 text-center mt-3 mb-0">
                                Belum punya akun?
                                <a href="{{ route('register') }}" class="fw-600">Daftar sekarang</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
@endsection
