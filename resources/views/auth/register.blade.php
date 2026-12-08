@extends('landing.layouts.app')

@section('content')
    <main>
        <section class="relative pt-100 pb-50">
            <div class="gradient-edge-bottom color op-3"></div>

            <div class="container relative z-2">
                <div class="row justify-content-center">
                    <div class="col-lg-6 col-md-9">
                        <div class="text-center mb-4">
                            <div class="subtitle s2 mb-2">Akun Tamu</div>
                            <h1 class="mb-0">Daftar</h1>
                        </div>

                        @if ($errors->any())
                            <div class="alert alert-danger fs-14">{{ $errors->first() }}</div>
                        @endif

                        <div class="bg-white rounded-1 p-4 shadow-soft">
                            <form action="{{ route('register.store') }}" method="POST">
                                @csrf

                                <div class="row g-3">
                                    <div class="col-12">
                                        <label for="name" class="fw-600 fs-14 mb-1 d-block">Nama lengkap</label>
                                        <input type="text" id="name" name="name" value="{{ old('name') }}"
                                            class="form-control @error('name') is-invalid @enderror"
                                            autocomplete="name" maxlength="100" required autofocus>
                                        @error('name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-md-6">
                                        <label for="email" class="fw-600 fs-14 mb-1 d-block">Email</label>
                                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                                            class="form-control @error('email') is-invalid @enderror"
                                            autocomplete="email" maxlength="150" required>
                                        @error('email')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-md-6">
                                        <label for="phone" class="fw-600 fs-14 mb-1 d-block">Nomor WhatsApp</label>
                                        <input type="text" id="phone" name="phone" value="{{ old('phone') }}"
                                            class="form-control @error('phone') is-invalid @enderror"
                                            autocomplete="tel" maxlength="20" required>
                                        @error('phone')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-md-6">
                                        <label for="password" class="fw-600 fs-14 mb-1 d-block">Kata sandi</label>
                                        <input type="password" id="password" name="password"
                                            class="form-control @error('password') is-invalid @enderror"
                                            autocomplete="new-password" minlength="8" required>
                                        @error('password')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-md-6">
                                        <label for="password_confirmation" class="fw-600 fs-14 mb-1 d-block">
                                            Konfirmasi kata sandi
                                        </label>
                                        <input type="password" id="password_confirmation" name="password_confirmation"
                                            class="form-control" autocomplete="new-password" minlength="8" required>
                                    </div>
                                </div>

                                <button type="submit" class="btn-main fx-slide w-100 mt-4">
                                    <span>Buat Akun</span>
                                </button>
                            </form>

                            <p class="fs-14 text-center mt-3 mb-0">
                                Sudah punya akun?
                                <a href="{{ route('login') }}" class="fw-600">Masuk</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
@endsection
