@extends('landing.layouts.app')

@section('title', 'Daftar Akun — Hotel Nusantara')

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
                                    <img src="{{ asset('landing/images/hotel/deluxe-room/kamar-3-utama.webp') }}"
                                        alt="Hotel Nusantara" class="w-100 h-100"
                                        style="object-fit: cover; min-height: 520px;">
                                    <div class="abs bottom-0 start-0 w-100 p-4 text-light"
                                        style="background: linear-gradient(to top, rgba(0,0,0,.82), rgba(0,0,0,0));">
                                        <span class="badge bg-color text-white mb-2">Keuntungan Anggota</span>
                                        <h4 class="text-white mb-2">Pesan Lebih Cepat &amp; Praktis</h4>
                                        <ul class="list-unstyled fs-13 mb-0 op-9">
                                            <li class="mb-1"><i class="icofont-check me-2"></i>Akses riwayat &amp; E-Voucher instan</li>
                                            <li class="mb-1"><i class="icofont-check me-2"></i>Pengajuan reschedule langsung online</li>
                                            <li><i class="icofont-check me-2"></i>Promo kode diskon khusus website</li>
                                        </ul>
                                    </div>
                                </div>

                                <div class="col-lg-7 p-4 p-md-5">
                                    <div class="mb-4">
                                        <div class="subtitle s2 mb-2">Akun Tamu</div>
                                        <h2 class="mb-1">Buat Akun Baru</h2>
                                        <p class="text-muted fs-14 mb-0">Lengkapi data diri Anda untuk mulai memesan kamar.</p>
                                    </div>

                                    @if ($errors->any())
                                        <div class="alert alert-danger fs-14">{{ $errors->first() }}</div>
                                    @endif

                                    <form action="{{ route('register.store') }}" method="POST">
                                        @csrf

                                        <div class="row g-3">
                                            <div class="col-12">
                                                <label for="name" class="fw-600 fs-14 mb-1 d-block">Nama lengkap</label>
                                                <input type="text" id="name" name="name" value="{{ old('name') }}"
                                                    class="form-control @error('name') is-invalid @enderror"
                                                    placeholder="Nama sesuai identitas" autocomplete="name" maxlength="100"
                                                    required autofocus>
                                                @error('name')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-md-6">
                                                <label for="email" class="fw-600 fs-14 mb-1 d-block">Email</label>
                                                <input type="email" id="email" name="email" value="{{ old('email') }}"
                                                    class="form-control @error('email') is-invalid @enderror"
                                                    placeholder="nama@email.com" autocomplete="email" maxlength="150" required>
                                                @error('email')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-md-6">
                                                <label for="phone" class="fw-600 fs-14 mb-1 d-block">Nomor WhatsApp</label>
                                                <input type="text" id="phone" name="phone" value="{{ old('phone') }}"
                                                    class="form-control @error('phone') is-invalid @enderror"
                                                    placeholder="08xxxxxxxxxx" autocomplete="tel" maxlength="20" required>
                                                @error('phone')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-md-6">
                                                <label for="password" class="fw-600 fs-14 mb-1 d-block">Kata sandi</label>
                                                <input type="password" id="password" name="password"
                                                    class="form-control @error('password') is-invalid @enderror"
                                                    placeholder="Min. 8 karakter" autocomplete="new-password" minlength="8"
                                                    required>
                                                @error('password')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-md-6">
                                                <label for="password_confirmation" class="fw-600 fs-14 mb-1 d-block">
                                                    Konfirmasi kata sandi
                                                </label>
                                                <input type="password" id="password_confirmation"
                                                    name="password_confirmation" class="form-control"
                                                    placeholder="Ulangi kata sandi" autocomplete="new-password" minlength="8"
                                                    required>
                                            </div>
                                        </div>

                                        <button type="submit" class="btn-main fx-slide w-100 mt-4">
                                            <span>Buat Akun</span>
                                        </button>
                                    </form>

                                    <p class="fs-14 text-center text-muted mt-4 mb-0">
                                        Sudah punya akun?
                                        <a href="{{ route('login') }}" class="fw-600 id-color">Masuk</a>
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
