@php
    $isStaff = auth()->check() && in_array(auth()->user()->role, ['admin', 'receptionist', 'housekeeping'], true);
@endphp

<footer class="section-dark" id="kontak">
    <div class="container">
        <div class="row gx-5 gy-4">
            <div class="col-lg-4 col-md-12">
                <a href="{{ route('home') }}" class="d-inline-block" aria-label="The Manuk — Beranda">
                    <img src="{{ asset('landing/images/logo-the-manuk-putih.webp') }}"
                        alt="The Manuk" class="tm-footer-logo">
                </a>
                <div class="spacer-20"></div>
                <p class="mb-3">The Manuk menghadirkan kenyamanan menginap modern dengan fasilitas indoor dan outdoor
                    terbaik, tarif resmi transparan, pemesanan online cepat, serta layanan resepsionis 24 jam.</p>

                <div class="social-icons mb-sm-30">
                    <a href="https://instagram.com" target="_blank" rel="noopener" aria-label="Instagram The Manuk"><i class="fa-brands fa-instagram"></i></a>
                    <a href="https://wa.me/628111234567" target="_blank" rel="noopener" aria-label="WhatsApp The Manuk"><i class="fa-brands fa-whatsapp"></i></a>
                    <a href="https://facebook.com" target="_blank" rel="noopener" aria-label="Facebook The Manuk"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="https://youtube.com" target="_blank" rel="noopener" aria-label="YouTube The Manuk"><i class="fa-brands fa-youtube"></i></a>
                </div>
            </div>

            <div class="col-lg-2 col-sm-6">
                <div class="widget">
                    <h5>Jelajahi</h5>
                    <ul>
                        <li><a href="{{ route('home') }}">Beranda</a></li>
                        <li><a href="{{ route('rooms.index') }}">Katalog Kamar</a></li>
                        <li><a href="{{ route('home') }}#fasilitas">Fasilitas Umum</a></li>
                        <li><a href="{{ route('home') }}#galeri">Galeri Hotel</a></li>
                        <li><a href="{{ route('home') }}#ulasan">Ulasan Tamu</a></li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-3 col-sm-6">
                <div class="widget">
                    <h5>Layanan &amp; Akun</h5>
                    <ul>
                        @auth
                            @if (! $isStaff)
                                <li><a href="{{ route('my.bookings.index') }}">Reservasi Saya</a></li>
                                <li><a href="{{ route('my.profile.edit') }}">Profil Saya</a></li>
                            @elseif (Route::has('admin.dashboard'))
                                <li><a href="{{ route('admin.dashboard') }}">Panel Staf</a></li>
                            @endif
                        @else
                            <li><a href="{{ route('login') }}">Masuk</a></li>
                            <li><a href="{{ route('register') }}">Daftar Akun</a></li>
                        @endauth
                        <li><i class="icofont-clock-time me-2 id-color"></i>Check-in 14.00 · Check-out 12.00 WIB</li>
                        <li><i class="icofont-calendar me-2 id-color"></i>Reschedule maks. 1&times; (H-3)</li>
                        <li><i class="icofont-shield-alt me-2 id-color"></i>Pembayaran resmi terverifikasi</li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-3 col-md-12">
                <div class="widget">
                    <h5>Hubungi Kami</h5>
                    <div class="mb-3">
                        <div class="fw-bold text-white"><i class="icofont-location-pin me-2 id-color"></i>Alamat Hotel</div>
                        Jl. Manuk Raya No. 88, Jakarta Pusat 10110
                    </div>
                    <div class="mb-3">
                        <div class="fw-bold text-white"><i class="icofont-phone me-2 id-color"></i>Telepon &amp; WhatsApp</div>
                        (021) 550-8899 · Layanan 24 Jam
                    </div>
                    <div>
                        <div class="fw-bold text-white"><i class="icofont-envelope me-2 id-color"></i>Email Resmi</div>
                        reservasi@themanuk.id
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="subfooter">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <div class="de-flex">
                        <div class="de-flex-col">
                            &copy; {{ date('Y') }} The Manuk. Seluruh hak cipta dilindungi.
                        </div>
                        <ul class="menu-simple">
                            <li><a href="{{ route('rooms.index') }}">Pesan Kamar</a></li>
                            <li><a href="{{ route('home') }}#fasilitas">Fasilitas</a></li>
                            <li><a href="{{ route('home') }}#ulasan">Ulasan Tamu</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>
