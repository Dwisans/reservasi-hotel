<footer class="section-dark">
            <div class="container">
                <div class="row gx-5">
                    <div class="col-lg-4 col-sm-6">
                        <img src="{{ asset('landing/images/logo-white.webp') }}" class="logo-footer" alt="">
                        <div class="spacer-20"></div>
                        <p>Kami menghadirkan kamar yang nyaman, layanan resepsionis 24 jam, dan fasilitas lengkap untuk
                            perjalanan bisnis maupun liburan keluarga. Pesan langsung melalui website resmi untuk
                            mendapatkan harga terbaik.</p>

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
                                    <h5>Tipe Kamar</h5>
                                    <ul>
                                        <li><a href="{{ route('rooms.index') }}">Deluxe Room</a></li>
                                        <li><a href="{{ route('rooms.index') }}">Executive Room</a></li>
                                        <li><a href="{{ route('rooms.index') }}">Family Suite</a></li>
                                        <li><a href="{{ route('home') }}#fasilitas">Fasilitas Hotel</a></li>
                                        <li><a href="{{ route('home') }}#cek-ketersediaan">Cek Ketersediaan</a></li>
                                    </ul>
                                </div>
                            </div>
                            <div class="col-lg-5">
                                <div class="widget">
                                    <h5>Informasi</h5>
                                    <ul>
                                        <li><a href="{{ route('home') }}">Beranda</a></li>
                                        <li><a href="{{ route('rooms.index') }}">Katalog Kamar</a></li>
                                        <li><a href="{{ route('home') }}#ulasan">Ulasan Tamu</a></li>
                                        <li><a href="{{ url('/my/bookings') }}">Reservasi Saya</a></li>
                                        <li><a href="{{ url('/login') }}">Masuk</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-sm-6 order-lg-2 order-sm-1">
                        <div class="widget">
                            <h5>Hubungi Kami</h5>
                            <div class="fw-bold text-white"><i class="icofont-location-pin me-2 id-color"></i>Alamat Hotel</div>
                            Jl. Contoh No. 123, Kota Anda

                            <div class="spacer-20"></div>

                            <div class="fw-bold text-white"><i class="icofont-phone me-2 id-color"></i>Telepon</div>
                            +62 812 3456 7890

                            <div class="spacer-20"></div>

                            <div class="fw-bold text-white"><i class="icofont-envelope me-2 id-color"></i>Email</div>
                            info@hotelanda.com

                            <div class="spacer-20"></div>

                            <div class="fw-bold text-white"><i class="icofont-clock-time me-2 id-color"></i>Waktu Operasional</div>
                            Check-in 14.00 · Check-out 12.00<br>
                            Resepsionis 24 jam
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
                                    Copyright 2026 - Hotel Anda. All rights reserved.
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
