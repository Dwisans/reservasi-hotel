<footer class="section-dark" id="kontak">
    <div class="container">
        <div class="row gx-5 gy-4">
            <div class="col-lg-4 col-sm-6">
                <a href="{{ route('home') }}" class="hn-brand">
                    <span class="hn-brand-mark">
                        <i class="fa-solid fa-hotel"></i>
                    </span>
                    <span class="hn-brand-text">
                        <span class="hn-brand-title">Hotel Nusantara</span>
                        <span class="hn-brand-sub">Official Booking</span>
                    </span>
                </a>
                <div class="spacer-20"></div>
                <p>Hotel Nusantara menghadirkan kamar modern yang nyaman dengan tarif resmi transparan, proses
                    pemesanan online cepat, dan pelayanan resepsionis 24 jam untuk perjalanan bisnis maupun liburan Anda.</p>

                <div class="social-icons mb-sm-30">
                    <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="#" aria-label="X"><i class="fa-brands fa-x-twitter"></i></a>
                    <a href="#" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                    <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a>
                </div>
            </div>

            <div class="col-lg-4 col-sm-12 order-lg-1 order-sm-2">
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="widget">
                            <h5>Navigasi</h5>
                            <ul>
                                <li><a href="{{ route('home') }}">Beranda</a></li>
                                <li><a href="{{ route('rooms.index') }}">Katalog Kamar</a></li>
                                <li><a href="{{ route('home') }}#fasilitas">Fasilitas Hotel</a></li>
                                <li><a href="{{ route('home') }}#galeri">Galeri Kamar</a></li>
                                @auth
                                    <li><a href="{{ route('my.bookings.index') }}">Reservasi Saya</a></li>
                                    <li><a href="{{ route('my.profile.edit') }}">Profil Saya</a></li>
                                @else
                                    <li><a href="{{ route('login') }}">Masuk</a></li>
                                    <li><a href="{{ route('register') }}">Daftar Akun</a></li>
                                @endauth
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="widget">
                            <h5>Kebijakan Menginap</h5>
                            <ul>
                                <li><i class="icofont-clock-time me-2 id-color"></i>Check-in 14.00 WIB</li>
                                <li><i class="icofont-clock-time me-2 id-color"></i>Check-out 12.00 WIB</li>
                                <li><i class="icofont-calendar me-2 id-color"></i>Reschedule maks. 1× (H-3)</li>
                                <li><i class="icofont-shield-alt me-2 id-color"></i>Pembayaran aman &amp; resmi</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-sm-6 order-lg-2 order-sm-1">
                <div class="widget">
                    <h5>Hubungi Kami</h5>
                    <div class="fw-bold text-white"><i class="icofont-location-pin me-2 id-color"></i>Lokasi Hotel</div>
                    Jl. Nusantara Raya No. 88, Jakarta Pusat

                    <div class="spacer-20"></div>

                    <div class="fw-bold text-white"><i class="icofont-phone me-2 id-color"></i>Telepon &amp; WhatsApp</div>
                    (021) 123-4567 · 24 Jam

                    <div class="spacer-20"></div>

                    <div class="fw-bold text-white"><i class="icofont-envelope me-2 id-color"></i>Email Reservasi</div>
                    reservasi@hotelnusantara.test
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
                            &copy; {{ date('Y') }} Hotel Nusantara. Seluruh hak cipta dilindungi.
                        </div>
                        <ul class="menu-simple">
                            <li><a href="{{ route('rooms.index') }}">Katalog Kamar</a></li>
                            <li><a href="{{ route('home') }}#ulasan">Ulasan Tamu</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>
