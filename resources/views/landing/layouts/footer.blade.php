<footer class="section-dark" id="kontak">
            <div class="container">
                <div class="row gx-5">
                    <div class="col-lg-4 col-sm-6">
                        <img src="{{ asset('landing/images/logo-white.webp') }}" class="logo-footer" alt="Hotel Nusantara">
                        <div class="spacer-20"></div>
                        <p>Hotel Nusantara menghadirkan kamar nyaman dengan tarif transparan, proses pemesanan online
                            yang cepat, dan pelayanan resepsionis 24 jam untuk perjalanan bisnis maupun liburan Anda.</p>

                        <div class="social-icons mb-sm-30">
                            <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
                            <a href="#"><i class="fa-brands fa-x-twitter"></i></a>
                            <a href="#"><i class="fa-brands fa-whatsapp"></i></a>
                            <a href="#"><i class="fa-brands fa-instagram"></i></a>
                            <a href="#"><i class="fa-brands fa-youtube"></i></a>
                        </div>
                    </div>
                    <div class="col-lg-4 col-sm-12 order-lg-1 order-sm-2">
                        <div class="row">
                            <div class="col-md-7">
                                <div class="widget">
                                    <h5>Navigasi</h5>
                                    <ul>
                                        <li><a href="{{ route('home') }}">Beranda</a></li>
                                        <li><a href="{{ route('rooms.index') }}">Katalog Kamar</a></li>
                                        @auth
                                            <li><a href="{{ route('my.bookings.index') }}">Reservasi Saya</a></li>
                                            <li><a href="{{ route('my.profile.edit') }}">Profil</a></li>
                                        @else
                                            <li><a href="{{ route('login') }}">Masuk</a></li>
                                            <li><a href="{{ route('register') }}">Daftar</a></li>
                                        @endauth
                                    </ul>
                                </div>
                            </div>
                            <div class="col-lg-5">
                                <div class="widget">
                                    <h5>Informasi</h5>
                                    <ul>
                                        <li>Check-in 14.00 WIB</li>
                                        <li>Check-out 12.00 WIB</li>
                                        <li>Reschedule maks. 1× (H-3)</li>
                                        <li>Refund diproses manual</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-sm-6 order-lg-2 order-sm-1">
                        <div class="widget">
                            <h5>Hubungi Kami</h5>
                            <div class="fw-bold text-white"><i class="icofont-location-pin me-2 id-color"></i>Lokasi Hotel</div>
                            Jl. Contoh No. 1, Jakarta

                            <div class="spacer-20"></div>

                            <div class="fw-bold text-white"><i class="icofont-phone me-2 id-color"></i>Telepon</div>
                            (021) 123-4567

                            <div class="spacer-20"></div>

                            <div class="fw-bold text-white"><i class="icofont-envelope me-2 id-color"></i>Email</div>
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
                                    &copy; {{ date('Y') }} Hotel Nusantara
                                </div>
                                <ul class="menu-simple">
                                    <li><a href="#">Syarat &amp; Ketentuan</a></li>
                                    <li><a href="#">Kebijakan Privasi</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </footer>
