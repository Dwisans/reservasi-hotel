@extends('landing.layouts.app')

@section('title', 'Hotel Nusantara — Menginap Nyaman, Pesan Langsung')

@section('content')
    @php
        $galleryHighlights = [
            [
                'img' => 'landing/images/hotel/suite-room/kamar-1-utama.webp',
                'tag' => 'Suite Room',
                'title' => 'Ruang Tidur & Living Premium',
                'slug' => 'suite-room',
            ],
            [
                'img' => 'landing/images/hotel/deluxe-room/kamar-2-utama.webp',
                'tag' => 'Deluxe Room',
                'title' => 'Interior Hangat Berbalkon',
                'slug' => 'deluxe-room',
            ],
            [
                'img' => 'landing/images/hotel/family-room/kamar-1-utama.webp',
                'tag' => 'Family Room',
                'title' => 'Lega untuk Liburan Keluarga',
                'slug' => 'family-room',
            ],
            [
                'img' => 'landing/images/hotel/suite-room/kamar-1-mandi.webp',
                'tag' => 'Kamar Mandi',
                'title' => 'Bathtub & Amenitas Modern',
                'slug' => 'suite-room',
            ],
        ];
    @endphp

    <main>
        <div id="top"></div>

        {{-- Hero & Pencarian Ketersediaan --}}
        <section class="jarallax relative">
            <img src="{{ asset('landing/images/hotel/suite-room/kamar-1-utama.webp') }}" class="jarallax-img"
                alt="Suite Room Hotel Nusantara">

            <div class="container relative z-2">
                <div class="spacer-single"></div>
                <div class="row g-4 align-items-center">
                    <div class="col-lg-7 text-light">
                        <div class="subtitle wow fadeInUp mb-3">Reservasi Langsung · Harga Resmi Hotel</div>
                        <h1 class="split">Menginap Nyaman, Pesan Langsung Tanpa Perantara</h1>
                        <div class="spacer-single"></div>
                        <p class="mb-0 lead fs-16 wow fadeInUp" data-wow-delay=".2s">Pilih kamar terbaik untuk perjalanan
                            bisnis maupun liburan keluarga Anda. Ketersediaan real-time, tarif transparan, pembayaran aman,
                            dan konfirmasi instan.</p>
                        <div class="spacer-single"></div>
                        <div class="d-flex flex-wrap gap-3 align-items-center">
                            <a class="btn-main fx-slide wow fadeInUp" data-wow-delay=".3s" href="#cek-ketersediaan">
                                <span>Cek Ketersediaan</span>
                            </a>
                            <a class="btn-main btn-line fx-slide wow fadeInUp" data-wow-delay=".4s" href="#kamar">
                                <span>Lihat Kamar</span>
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-5 d-none d-lg-block">
                        <div class="bg-blur p-4 rounded-1 text-light wow fadeInUp" data-wow-delay=".3s">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <span class="badge bg-color text-white px-3 py-2">Hotel Nusantara</span>
                                <span class="fs-14">
                                    <i class="fa fa-star text-warning me-1"></i><strong>4.8</strong> / 5.0
                                </span>
                            </div>
                            <div class="row g-3 text-center">
                                <div class="col-4">
                                    <div class="p-3 rounded-1" style="background: rgba(255,255,255,0.12);">
                                        <h3 class="fs-28 mb-0 text-white">4</h3>
                                        <small class="d-block op-8">Tipe Kamar</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-3 rounded-1" style="background: rgba(255,255,255,0.12);">
                                        <h3 class="fs-28 mb-0 text-white">50+</h3>
                                        <small class="d-block op-8">Unit Siap Huni</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-3 rounded-1" style="background: rgba(255,255,255,0.12);">
                                        <h3 class="fs-28 mb-0 text-white">24 Jam</h3>
                                        <small class="d-block op-8">Resepsionis</small>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-3 pt-3 border-top border-light border-opacity-25 d-flex justify-content-between fs-13">
                                <span><i class="icofont-clock-time me-1"></i>Check-in 14.00 WIB</span>
                                <span><i class="icofont-clock-time me-1"></i>Check-out 12.00 WIB</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="spacer-double"></div>

                {{-- Widget Pencarian --}}
                <div id="cek-ketersediaan" class="bg-white text-dark p-4 p-lg-40 rounded-1 shadow-soft wow fadeInUp">
                    <div class="row g-3 align-items-end mb-3">
                        <div class="col-lg-8">
                            <div class="subtitle s2 mb-2">Cek Ketersediaan</div>
                            <h3 class="mb-0">Temukan Kamar untuk Tanggal Menginap Anda</h3>
                        </div>
                        <div class="col-lg-4 text-lg-end">
                            <small class="text-muted">
                                <i class="icofont-clock-time me-1 id-color"></i>Check-in 14.00 · Check-out 12.00 WIB
                            </small>
                        </div>
                    </div>
                    <x-search-form />
                </div>

                <div class="spacer-single"></div>
            </div>

            <div class="gradient-edge-bottom h-100 color"></div>
            <div class="sw-overlay op-5"></div>
        </section>

        {{-- Highlight Tipe Kamar --}}
        <section id="kamar" class="relative">
            <div class="container relative z-2">
                <div class="row g-4 mb-4 align-items-end">
                    <div class="col-lg-8">
                        <div class="subtitle s2 wow fadeInUp mb-2">Tipe Kamar</div>
                        <h2 class="split mb-1" data-wow-delay=".2s">Pilih Kamar Sesuai Kebutuhan Anda</h2>
                        <p class="text-muted mb-0">Setiap kamar dirancang untuk kenyamanan maksimal dengan pencahayaan
                            hangat, ruang lega, dan fasilitas lengkap.</p>
                    </div>
                    <div class="col-lg-4 text-lg-end wow fadeInUp" data-wow-delay=".3s">
                        <a class="btn-main btn-line fx-slide" href="{{ route('rooms.index') }}"><span>Lihat Semua
                                Kamar</span></a>
                    </div>
                </div>
                {{-- Data dari Public\HomeController@index: 3 tipe kamar termurah yang aktif. --}}
                @if ($featuredRoomTypes->isEmpty())
                    <x-empty-state title="Belum ada kamar unggulan"
                        message="Katalog kamar sedang kami siapkan. Silakan cek kembali nanti." />
                @else
                    <div class="row g-4">
                        @foreach ($featuredRoomTypes as $roomType)
                            <div class="col-lg-4 col-md-6 wow fadeInUp" data-wow-delay="{{ $loop->index * 0.1 }}s">
                                <x-room-card :room-type="$roomType" :index="$loop->index" />
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- Fasilitas Hotel --}}
        <section id="fasilitas" class="bg-color-op-2 relative text-light">
            <div class="gradient-edge-top color op-8 h-100"></div>
            <div class="container relative z-2">
                <div class="row g-4 mb-4 justify-content-center">
                    <div class="col-lg-7 text-center">
                        <div class="uptitle wow fadeInUp">Fasilitas Hotel</div>
                        <h2 class="split" data-wow-delay=".2s">Semua yang Anda Butuhkan untuk Menginap</h2>
                    </div>
                </div>
                <div class="row g-4 justify-content-center">
                    <div class="col-6 col-md-4 col-lg-2 de-step wow fadeInUp" data-wow-delay="0s">
                        <div class="de-step-icon bg-white id-color">
                            <i class="fas fa-wifi"></i>
                        </div>
                        <h5 class="fw-bold mb-1">Wi-Fi Gratis</h5>
                        <p class="mb-0 fs-14">Internet cepat di seluruh kamar &amp; lobi.</p>
                    </div>
                    <div class="col-6 col-md-4 col-lg-2 de-step wow fadeInUp" data-wow-delay=".1s">
                        <div class="de-step-icon bg-white id-color">
                            <i class="fas fa-water-ladder"></i>
                        </div>
                        <h5 class="fw-bold mb-1">Kolam Renang</h5>
                        <p class="mb-0 fs-14">Kolam outdoor bersih untuk dewasa &amp; anak.</p>
                    </div>
                    <div class="col-6 col-md-4 col-lg-2 de-step wow fadeInUp" data-wow-delay=".2s">
                        <div class="de-step-icon bg-white id-color">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <h5 class="fw-bold mb-1">Restoran</h5>
                        <p class="mb-0 fs-14">Sarapan dan menu Nusantara sepanjang hari.</p>
                    </div>
                    <div class="col-6 col-md-4 col-lg-2 de-step wow fadeInUp" data-wow-delay=".3s">
                        <div class="de-step-icon bg-white id-color">
                            <i class="fas fa-square-parking"></i>
                        </div>
                        <h5 class="fw-bold mb-1">Parkir Luas</h5>
                        <p class="mb-0 fs-14">Area parkir aman 24 jam bagi tamu menginap.</p>
                    </div>
                    <div class="col-6 col-md-4 col-lg-2 de-step wow fadeInUp" data-wow-delay=".4s">
                        <div class="de-step-icon bg-white id-color">
                            <i class="fas fa-bell-concierge"></i>
                        </div>
                        <h5 class="fw-bold mb-1">Resepsionis 24 Jam</h5>
                        <p class="mb-0 fs-14">Siap membantu check-in &amp; kebutuhan Anda.</p>
                    </div>
                    <div class="col-6 col-md-4 col-lg-2 de-step wow fadeInUp" data-wow-delay=".5s">
                        <div class="de-step-icon bg-white id-color">
                            <i class="fas fa-spa"></i>
                        </div>
                        <h5 class="fw-bold mb-1">Spa &amp; Relaksasi</h5>
                        <p class="mb-0 fs-14">Layanan pijat untuk tubuh yang lebih segar.</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Keunggulan Memesan Langsung --}}
        <section class="relative">
            <div class="gradient-edge-top color op-3"></div>
            <div class="gradient-edge-bottom color op-3"></div>
            <div class="container relative z-2">
                <div class="row gy-4 gx-5 align-items-center">
                    <div class="col-lg-6">
                        <div class="me-lg-3">
                            <div class="subtitle s2 mb-3 wow fadeInUp" data-wow-delay=".0s">Mengapa Memesan Langsung</div>
                            <h2 class="split" data-wow-delay=".2s">Harga Terbaik, Konfirmasi Instan, Tanpa Perantara</h2>
                            <p class="wow fadeInUp" data-wow-delay=".3s">Pemesanan melalui website resmi memberi Anda
                                akses ke tarif terbaik, ketersediaan kamar real-time, pilihan DP 50% atau lunas, serta
                                layanan resepsionis yang siap membantu sebelum dan selama menginap.</p>
                            <ul class="ul-check text-dark cols-2 fw-600 mb-4 wow fadeInUp" data-wow-delay=".4s">
                                <li>Harga resmi langsung dari hotel</li>
                                <li>Konfirmasi &amp; E-Voucher instan</li>
                                <li>Pembayaran aman via VA, QRIS &amp; E-Wallet</li>
                                <li>Fleksibel reschedule maks. 1× (H-3)</li>
                            </ul>
                            <a class="btn-main fx-slide wow fadeInUp" data-wow-delay=".5s" href="#cek-ketersediaan">
                                <span>Pesan Sekarang</span>
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="relative pb-4">
                            <div class="rounded-1 w-90 overflow-hidden shadow-soft wow zoomIn">
                                <img src="{{ asset('landing/images/hotel/deluxe-room/kamar-1-utama.webp') }}"
                                    class="w-100 wow scaleIn" alt="Interior Deluxe Room Hotel Nusantara"
                                    style="height: 360px; object-fit: cover;">
                            </div>
                            <div class="rounded-1 w-50 abs end-0 bottom-0 z-2 overflow-hidden shadow-soft border border-3 border-white wow zoomIn"
                                data-wow-delay=".2s">
                                <img src="{{ asset('landing/images/hotel/suite-room/kamar-1-balkon.webp') }}"
                                    class="w-100 wow scaleIn" data-wow-delay=".2s"
                                    alt="Balkon Suite Room Hotel Nusantara"
                                    style="height: 200px; object-fit: cover;">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Galeri Suasana Kamar --}}
        <section id="galeri" class="relative pt-0">
            <div class="container relative z-2">
                <div class="row g-4 mb-4 align-items-end">
                    <div class="col-lg-8">
                        <div class="subtitle s2 mb-2 wow fadeInUp">Galeri Hotel</div>
                        <h2 class="split mb-1">Intip Suasana Kamar Kami</h2>
                        <p class="text-muted mb-0">Foto asli setiap sudut kamar — mulai dari ruang tidur, balkon, hingga
                            kamar mandi modern.</p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a class="btn-main btn-line fx-slide" href="{{ route('rooms.index') }}">
                            <span>Jelajahi Katalog</span>
                        </a>
                    </div>
                </div>

                <div class="row g-4">
                    @foreach ($galleryHighlights as $item)
                        <div class="col-lg-3 col-sm-6 wow fadeInUp" data-wow-delay="{{ $loop->index * 0.1 }}s">
                            <a href="{{ route('rooms.index') }}"
                                class="d-block relative hover overflow-hidden rounded-1 shadow-soft text-decoration-none">
                                <img src="{{ asset($item['img']) }}" class="w-100 hover-scale-1-1"
                                    alt="{{ $item['title'] }}" style="height: 250px; object-fit: cover;">
                                <div class="abs bottom-0 start-0 w-100 p-3 text-light"
                                    style="background: linear-gradient(to top, rgba(0,0,0,.72), rgba(0,0,0,0));">
                                    <span class="badge bg-color text-white mb-1 fs-12">{{ $item['tag'] }}</span>
                                    <div class="fw-bold fs-15 text-white">{{ $item['title'] }}</div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Ulasan Tamu --}}
        <section id="ulasan" class="bg-color-op-2 relative">
            <div class="gradient-edge-top color op-8 h-100"></div>
            <div class="container relative z-2">
                <div class="row mb-3 g-4 align-items-center justify-content-between">
                    <div class="col-lg-6 text-light">
                        <div class="uptitle wow fadeInUp">Ulasan Tamu</div>
                        <h2 class="split">Cerita Tamu yang Menginap Bersama Kami</h2>
                        <p>Kepuasan tamu adalah prioritas kami. Berikut sebagian pengalaman nyata mereka selama menginap.</p>
                    </div>
                    @if ($reviews->isNotEmpty())
                        <div class="col-lg-6">
                            <div class="relative">
                                <div class="de-custom-nav d-flex flex-end" data-target="#testimonial-carousel">
                                    <div class="d-prev circle"></div>
                                    <div class="d-next circle"></div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
            <div class="container relative z-2">
                <div class="row g-4 align-items-center">
                    <div class="col-lg-12">
                        {{-- Ulasan asli dari tabel reviews; kosong = tampilkan empty state. --}}
                        @if ($reviews->isEmpty())
                            <x-empty-state title="Belum ada ulasan"
                                message="Ulasan tamu akan tampil di sini setelah mereka selesai menginap." />
                        @else
                            <div id="testimonial-carousel" class="owl-carousel owl-theme owl-2-dots wow fadeInUp">
                                @foreach ($reviews as $review)
                                    @php($reviewerName = $review->user?->name ?? 'Tamu Hotel')
                                    <div class="item">
                                        <div class="bg-white relative rounded-1 p-40 shadow-soft">
                                            <i class="fs-32 icofont-quote-left absolute start-40px id-color"></i>
                                            <div class="ps-5">
                                                <p class="text-dark mb-3">
                                                    "{{ $review->comment ?: 'Pengalaman menginap yang menyenangkan dan kamar bersih.' }}"
                                                </p>
                                                <div class="de-rating-ext mb-0">
                                                    <span class="d-stars">
                                                        @for ($star = 1; $star <= 5; $star++)
                                                            <i class="fa fa-star {{ $star <= $review->rating ? '' : 'op-3' }}"></i>
                                                        @endfor
                                                    </span>
                                                    <span class="ms-2 text-dark fw-bold">{{ number_format($review->rating, 1) }}</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="d-flex mt-3 align-items-center">
                                            <div class="w-50px h-50px circle bg-color text-white d-flex align-items-center justify-content-center fw-bold me-3 flex-shrink-0">
                                                {{ strtoupper(mb_substr($reviewerName, 0, 1)) }}
                                            </div>
                                            <div>
                                                <div class="text-dark fw-bold lh-1 mb-1">{{ $reviewerName }}</div>
                                                <small class="text-muted">
                                                    {{ $review->created_at->locale('id')->translatedFormat('d F Y') }}
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- CTA Promo --}}
        <section class="bg-color relative text-light pt-50 pb-50">
            <div class="container relative z-2">
                <div class="row g-4 align-items-center">
                    <div class="col-md-9">
                        <div class="uptitle">Promo Spesial</div>
                        <h3 class="mb-2 fs-32 split">Pesan Langsung dan Hemat dengan Kode STAYCATION10</h3>
                        <p class="mb-0">Dapatkan diskon 10% untuk pemesanan langsung melalui website. Berlaku untuk semua
                            tipe kamar selama periode promo, kuota terbatas.</p>
                    </div>
                    <div class="col-lg-3 text-lg-end">
                        <a class="btn-main btn-line fx-slide" href="#cek-ketersediaan"><span>Pesan Sekarang</span></a>
                    </div>
                </div>
            </div>
        </section>
    </main>
@endsection
