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
                            <h1 class="mb-0">Lupa Password</h1>
                        </div>

                        @if (session('status'))
                            <div class="alert alert-success">{{ session('status') }}</div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger fs-14">{{ $errors->first() }}</div>
                        @endif

                        <div class="bg-white rounded-1 p-4 shadow-soft">
                            <p class="fs-14 text-muted">
                                Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat password baru.
                            </p>

                            <form action="{{ route('password.email') }}" method="POST">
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

                                <button type="submit" class="btn-main fx-slide w-100"><span>Kirim Tautan</span></button>
                            </form>

                            <p class="fs-14 text-center mt-3 mb-0">
                                Ingat password?
                                <a href="{{ route('login') }}" class="fw-600">Kembali ke halaman masuk</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
@endsection
