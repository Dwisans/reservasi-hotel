@extends('landing.layouts.app')

@section('title', 'Lupa Password — Hotel Nusantara')

@section('content')
    <main>
        <section class="relative pt-100 pb-50">
            <div class="gradient-edge-bottom color op-3"></div>

            <div class="container relative z-2">
                <div class="row justify-content-center">
                    <div class="col-lg-5 col-md-8">
                        <div class="text-center mb-4">
                            <div class="subtitle s2 mb-2">Akun Tamu</div>
                            <h1 class="mb-1">Lupa Password</h1>
                            <p class="text-muted fs-14 mb-0">Kami akan mengirimkan tautan reset ke email terdaftar Anda.</p>
                        </div>

                        @if (session('status'))
                            <div class="alert alert-success fs-14">{{ session('status') }}</div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger fs-14">{{ $errors->first() }}</div>
                        @endif

                        <div class="bg-white rounded-1 p-4 p-md-5 shadow-soft">
                            <form action="{{ route('password.email') }}" method="POST">
                                @csrf

                                <div class="mb-4">
                                    <label for="email" class="fw-600 fs-14 mb-1 d-block">Email</label>
                                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                                        class="form-control @error('email') is-invalid @enderror"
                                        placeholder="nama@email.com" autocomplete="email" required autofocus>
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <button type="submit" class="btn-main fx-slide w-100"><span>Kirim Tautan</span></button>
                            </form>

                            <p class="fs-14 text-center text-muted mt-4 mb-0">
                                Ingat password?
                                <a href="{{ route('login') }}" class="fw-600 id-color">Kembali ke halaman masuk</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
@endsection
