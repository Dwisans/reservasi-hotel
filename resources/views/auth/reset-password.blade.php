@extends('landing.layouts.app')

@section('title', 'Password Baru — Hotel Nusantara')

@section('content')
    <main>
        <section class="relative pt-100 pb-50">
            <div class="gradient-edge-bottom color op-3"></div>

            <div class="container relative z-2">
                <div class="row justify-content-center">
                    <div class="col-lg-5 col-md-8">
                        <div class="text-center mb-4">
                            <div class="subtitle s2 mb-2">Akun Tamu</div>
                            <h1 class="mb-1">Buat Password Baru</h1>
                            <p class="text-muted fs-14 mb-0">Gunakan minimal 8 karakter untuk keamanan akun Anda.</p>
                        </div>

                        @if ($errors->any())
                            <div class="alert alert-danger fs-14">{{ $errors->first() }}</div>
                        @endif

                        <div class="bg-white rounded-1 p-4 p-md-5 shadow-soft">
                            <form action="{{ route('password.update') }}" method="POST">
                                @csrf
                                <input type="hidden" name="token" value="{{ $token }}">

                                <div class="mb-3">
                                    <label for="email" class="fw-600 fs-14 mb-1 d-block">Email</label>
                                    <input type="email" id="email" name="email" value="{{ old('email', $email) }}"
                                        class="form-control @error('email') is-invalid @enderror"
                                        autocomplete="email" required>
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="password" class="fw-600 fs-14 mb-1 d-block">Password baru</label>
                                    <input type="password" id="password" name="password"
                                        class="form-control @error('password') is-invalid @enderror"
                                        placeholder="Min. 8 karakter" autocomplete="new-password" minlength="8" required
                                        autofocus>
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-4">
                                    <label for="password_confirmation" class="fw-600 fs-14 mb-1 d-block">
                                        Konfirmasi password baru
                                    </label>
                                    <input type="password" id="password_confirmation" name="password_confirmation"
                                        class="form-control" placeholder="Ulangi password baru"
                                        autocomplete="new-password" minlength="8" required>
                                </div>

                                <button type="submit" class="btn-main fx-slide w-100"><span>Simpan Password</span></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
@endsection
