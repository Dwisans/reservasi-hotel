@extends('landing.layouts.app')

@section('title', 'The Manuk — Menginap Nyaman, Pesan Langsung')

@section('content')
    @php
        $publicFacilities = [
            [
                'img' => 'landing/images/hotel/indoor/indoor-02.webp',
                'badge' => 'Indoor',
                'icon' => 'fas fa-utensils',
                'title' => 'The Manuk Café & Resto',
                'desc' => 'Sajian sarapan pilihan, kopi spesialti, dan hidangan hangat sepanjang hari.',
            ],
            [
                'img' => 'landing/images/hotel/outdoor/outdoor-09.webp',
                'badge' => 'Outdoor',
                'icon' => 'fas fa-water-ladder',
                'title' => 'Kolam Renang Outdoor',
                'desc' => 'Area kolam renang terbuka dengan kursi santai tropis yang bersih dan nyaman.',
            ],
            [
                'img' => 'landing/images/hotel/indoor/indoor-03.webp',
                'badge' => 'Indoor',
                'icon' => 'fas fa-dumbbell',
                'title' => 'Fitness Center 24 Jam',
                'desc' => 'Fasilitas kebugaran modern lengkap untuk menjaga rutinitas olahraga Anda.',
            ],
            [
                'img' => 'landing/images/hotel/outdoor/outdoor-06.webp',
                'badge' => 'Outdoor',
                'icon' => 'fas fa-martini-glass-citrus',
                'title' => 'The Manuk Rooftop Lounge',
                'desc' => 'Area santai terbuka untuk menikmati udara sore dan suasana malam yang tenang.',
            ],
            [
                'img' => 'landing/images/hotel/indoor/indoor-07.webp',
                'badge' => 'Indoor',
                'icon' => 'fas fa-couch',
                'title' => 'Executive Lounge',
                'desc' => 'Ruang bersantai elegan dan tenang untuk bekerja maupun menjamu kolega.',
            ],
            [
                'img' => 'landing/images/hotel/outdoor/outdoor-04.webp',
                'badge' => 'Outdoor',
                'icon' => 'fas fa-spa',
                'title' => 'Taman & Wellness Area',
                'desc' => 'Ruang hijau terbuka yang sejuk untuk yoga pagi dan relaksasi pikiran.',
            ],
        ];

        $galleryHighlights = [
            [
                'img' => 'landing/images/hotel/outdoor/outdoor-09.webp',
                'tag' => 'Outdoor',
                'title' => 'Kolam Renang & Fasad The Manuk',
                'url' => route('home') . '#fasilitas',
            ],
            [
                'img' => 'landing/images/hotel/indoor/indoor-01.webp',
                'tag' => 'Indoor',
                'title' => 'Lobi & Akses Lift Eksekutif',
                'url' => route('home') . '#fasilitas',
            ],
            [
                'img' => 'landing/images/hotel/indoor/indoor-10.webp',
                'tag' => 'Indoor',
                'title' => 'The Manuk Bar & Lounge',
                'url' => route('home') . '#fasilitas',
            ],
            [
                'img' => 'landing/images/hotel/outdoor/outdoor-01.webp',
                'tag' => 'Outdoor',
                'title' => 'Teras Santap Luar Ruangan',
                'url' => route('home') . '#fasilitas',
            ],
            [
                'img' => 'landing/images/hotel/indoor/indoor-08.webp',
                'tag' => 'Indoor',
                'title' => 'The Manuk Butik & Suvenir',
                'url' => route('home') . '#fasilitas',
            ],
            [
                'img' => 'landing/images/hotel/outdoor/outdoor-07.webp',
                'tag' => 'Outdoor',
                'title' => 'Jalur Taman Tropis',
                'url' => route('home') . '#fasilitas',
            ],
            [
                'img' => 'landing/images/hotel/suite-room/kamar-1-utama.webp',
                'tag' => 'Suite Room',
                'title' => 'Ruang Tidur & Living Premium',
                'url' => route('rooms.index'),
            ],
            [
                'img' => 'landing/images/hotel/deluxe-room/kamar-2-utama.webp',
                'tag' => 'Deluxe Room',
                'title' => 'Interior Hangat Berbalkon',
                'url' => route('rooms.index'),
            ],
        ];
    @endphp

    <main>
        <div id="top"></div>

        {{-- Hero & Pencarian Ketersediaan --}}
        <section class="jarallax relative">
            <img src="{{ asset('landing/images/hotel/outdoor/outdoor-09.webp') }}" class="jarallax-img"
                alt="Kolam Renang dan Fasad The Manuk">

            <div class="container relative z-2">
                <div class="spacer-single"></div>
                <div class="row g-4 align-items-center">
                    <div class="col-lg-7 text-light">
                        <div class="subtitle wow fadeInUp mb-3">The Manuk · Reservasi Langsung &amp; Harga Resmi</div>
                        <h1 class="split">Menginap Nyaman, Pesan Langsung Tanpa Perantara</h1>
                        <div class="spacer-single"></div>
                        <p class="mb-0 lead fs-16 wow fadeInUp" data-wow-delay=".2s">Nikmati pengalaman menginap terbaik di
                            The Manuk dengan pilihan kamar elegan, fasilitas indoor &amp; outdoor lengkap, tarif transparan,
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
                                <span class="badge bg-color text-white px-3 py-2">The Manuk</span>
                                <span class="fs-14">
                                    <i class="fa fa-star text-warning me-1"></i><strong>4.8</strong> / 5.0
                                </span>
                            </div>
                            <div class="row g-3 text-center">
                                <div class="col-4">
                                    <div class="p-3 rounded-1" style="background: rgba(255,255,255,0.12);">
                                        <h3 class="fs-28 mb-0 text-white">{{ $totalRoomTypesCount ?? $featuredRoomTypes->count() }}</h3>
                                        <small class="d-block op-8">Tipe Kamar</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-3 rounded-1" style="background: rgba(255,255,255,0.12);">
                                        <h3 class="fs-28 mb-0 text-white">{{ $totalUnitsCount ?? $featuredRoomTypes->sum('total_units') }}</h3>
                                        <small class="d-block op-8">Unit Kamar</small>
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
                            <div class="col-md-6 wow fadeInUp" data-wow-delay="{{ $loop->index * 0.1 }}s">
                                <x-room-card :room-type="$roomType" :index="$loop->index" />
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- Fasilitas Umum Hotel (Indoor & Outdoor) --}}
        <section id="fasilitas" class="bg-color-op-2 relative">
            <div class="gradient-edge-top color op-8 h-100"></div>
            <div class="container relative z-2">
                <div class="row g-4 mb-4 justify-content-center">
                    <div class="col-lg-8 text-center text-light">
                        <div class="uptitle wow fadeInUp">Fasilitas Umum</div>
                        <h2 class="split" data-wow-delay=".2s">Ruang Indoor &amp; Outdoor untuk Kenyamanan Tamu</h2>
                        <p class="mb-0 op-9">Nikmati fasilitas publik terawat di The Manuk, mulai dari kafe, lounge,
                            fitness center hingga kolam renang terbuka.</p>
                    </div>
                </div>

                <div class="row g-4">
                    @foreach ($publicFacilities as $facility)
                        <div class="col-lg-4 col-md-6 wow fadeInUp" data-wow-delay="{{ ($loop->index % 3) * 0.1 }}s">
                            <div class="bg-white text-dark rounded-1 overflow-hidden shadow-soft h-100 d-flex flex-column">
                                <div class="relative overflow-hidden">
                                    <img src="{{ asset($facility['img']) }}" alt="{{ $facility['title'] }}"
                                        loading="lazy" decoding="async"
                                        class="w-100 hover-scale-1-1" style="height: 205px; object-fit: cover;">
                                    <span class="badge {{ $facility['badge'] === 'Outdoor' ? 'bg-success' : 'bg-color' }} text-white position-absolute top-0 end-0 m-3 px-3 py-2 fs-12">
                                        {{ $facility['badge'] }}
                                    </span>
                                </div>
                                <div class="p-4 flex-grow-1" style="min-width: 0;">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <span class="id-color fs-18 flex-shrink-0"><i class="{{ $facility['icon'] }}"></i></span>
                                        <h5 class="fw-bold text-dark mb-0">{{ $facility['title'] }}</h5>
                                    </div>
                                    <p class="text-muted fs-14 mb-0">{{ $facility['desc'] }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @php
                    $facilityHighlights = [
                        ['icon' => 'fas fa-wifi', 'title' => 'Wi-Fi Cepat', 'desc' => 'Seluruh area hotel'],
                        ['icon' => 'fas fa-bell-concierge', 'title' => 'Resepsionis 24 Jam', 'desc' => 'Check-in & bantuan cepat'],
                        ['icon' => 'fas fa-square-parking', 'title' => 'Parkir Aman', 'desc' => 'Pengawasan 24 jam'],
                        ['icon' => 'fas fa-wheelchair', 'title' => 'Akses Ramah Tamu', 'desc' => 'Lift & jalur landai tersedia'],
                    ];
                @endphp

                <div class="row g-3 mt-4">
                    @foreach ($facilityHighlights as $highlight)
                        <div class="col-6 col-md-3 wow fadeInUp" data-wow-delay="{{ $loop->index * 0.08 }}s">
                            <div class="bg-white text-dark rounded-1 p-3 p-md-4 shadow-soft h-100 d-flex flex-column align-items-center text-center">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2"
                                    style="width:46px;height:46px;background:rgba(var(--primary-color-rgb),0.12);color:var(--primary-color);">
                                    <i class="{{ $highlight['icon'] }} fs-20"></i>
                                </span>
                                <div class="fw-bold fs-15 text-dark mb-1">{{ $highlight['title'] }}</div>
                                <small class="text-muted fs-13">{{ $highlight['desc'] }}</small>
                            </div>
                        </div>
                    @endforeach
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
                            <p class="wow fadeInUp" data-wow-delay=".3s">Pemesanan melalui website resmi The Manuk memberi Anda
                                akses ke tarif terbaik, ketersediaan kamar real-time, pilihan DP 50% atau lunas, serta
                                layanan resepsionis yang siap membantu sebelum dan selama menginap.</p>
                            <ul class="ul-check text-dark cols-2 fw-600 mb-4 wow fadeInUp" data-wow-delay=".4s">
                                <li>Harga resmi langsung dari hotel</li>
                                <li>Konfirmasi &amp; Invoice instan</li>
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
                                    loading="lazy" decoding="async"
                                    class="w-100 wow scaleIn" alt="Interior Deluxe Room The Manuk"
                                    style="height: 360px; object-fit: cover;">
                            </div>
                            <div class="rounded-1 w-50 abs end-0 bottom-0 z-2 overflow-hidden shadow-soft border border-3 border-white wow zoomIn"
                                data-wow-delay=".2s">
                                <img src="{{ asset('landing/images/hotel/suite-room/kamar-1-balkon.webp') }}"
                                    loading="lazy" decoding="async"
                                    class="w-100 wow scaleIn" data-wow-delay=".2s"
                                    alt="Balkon Suite Room The Manuk"
                                    style="height: 200px; object-fit: cover;">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Galeri Suasana Indoor, Outdoor & Kamar --}}
        <section id="galeri" class="relative">
            <div class="container relative z-2">
                <div class="row g-4 mb-4 align-items-end">
                    <div class="col-lg-8">
                        <div class="subtitle s2 mb-2 wow fadeInUp">Galeri The Manuk</div>
                        <h2 class="split mb-1">Suasana Indoor, Outdoor &amp; Kamar Kami</h2>
                        <p class="text-muted mb-0">Lihat suasana asli area lobi, kafe, ruang santai outdoor, kolam renang,
                            hingga interior kamar The Manuk.</p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a class="btn-main btn-line fx-slide" href="{{ route('rooms.index') }}">
                            <span>Jelajahi Katalog</span>
                        </a>
                    </div>
                </div>

                <div class="row g-4">
                    @foreach ($galleryHighlights as $item)
                        <div class="col-lg-3 col-sm-6 wow fadeInUp" data-wow-delay="{{ ($loop->index % 4) * 0.1 }}s">
                            <a href="{{ $item['url'] }}"
                                class="d-block relative hover overflow-hidden rounded-1 shadow-soft text-decoration-none">
                                <img src="{{ asset($item['img']) }}" class="w-100 hover-scale-1-1"
                                    loading="lazy" decoding="async"
                                    alt="{{ $item['title'] }}" style="height: 235px; object-fit: cover;">
                                <div class="abs bottom-0 start-0 w-100 p-3 text-light"
                                    style="background: linear-gradient(to top, rgba(0,0,0,.78), rgba(0,0,0,0));">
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
                <div class="row mb-3 g-4 align-items-end justify-content-between">
                    <div class="col-lg-7 text-light">
                        <div class="uptitle wow fadeInUp">Ulasan Tamu &amp; Pengunjung</div>
                        <h2 class="split mb-2">Cerita Tamu yang Menginap Bersama Kami</h2>
                        <p class="mb-2">Kepuasan tamu adalah prioritas kami. Berikut sebagian pengalaman nyata mereka selama menginap di The Manuk.</p>
                        @if (($reviewStats['total'] ?? 0) > 0)
                            <div class="d-inline-flex align-items-center gap-2 bg-white text-dark rounded-pill px-3 py-1 fs-14 fw-600 shadow-sm">
                                <i class="fa fa-star text-warning"></i>
                                <span>{{ number_format($reviewStats['average'], 1) }} / 5.0</span>
                                <span class="text-muted fw-normal">&middot; {{ $reviewStats['total'] }} ulasan terpublikasi</span>
                            </div>
                        @endif
                    </div>
                    <div class="col-lg-5">
                        <div class="d-flex flex-wrap align-items-center justify-content-lg-end gap-3">
                            <button type="button" class="btn-main bg-white text-dark fx-slide"
                                data-bs-toggle="modal" data-bs-target="#publicReviewModal">
                                <span><i class="bi bi-pencil-square me-1"></i> Tulis Ulasan</span>
                            </button>
                            @if ($reviews->isNotEmpty())
                                <div class="de-custom-nav d-flex" data-target="#testimonial-carousel">
                                    <div class="d-prev circle"></div>
                                    <div class="d-next circle"></div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            <div class="container relative z-2">
                @if (session('review_success'))
                    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>{{ session('review_success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif

                <div class="row g-4 align-items-center">
                    <div class="col-lg-12">
                        {{-- Ulasan asli & dummy dari tabel reviews; kosong = tampilkan empty state. --}}
                        @if ($reviews->isEmpty())
                            <x-empty-state title="Belum ada ulasan"
                                message="Jadilah yang pertama membagikan pengalaman Anda menginap atau berkunjung ke The Manuk." />
                        @else
                            <div id="testimonial-carousel" class="owl-carousel owl-theme owl-2-dots">
                                @foreach ($reviews as $review)
                                    @php
                                        $reviewerName = $review->user?->name ?? $review->guest_name ?? 'Tamu The Manuk';
                                        $stayLabel = $review->stay_info ?: $review->booking?->details?->first()?->roomType?->name;
                                    @endphp
                                    <div class="item">
                                        <div class="bg-white relative rounded-1 p-40 shadow-soft tm-review-card">
                                            <i class="fs-32 icofont-quote-left absolute start-40px id-color"></i>
                                            <div class="ps-5 flex-grow-1 d-flex flex-column justify-content-between">
                                                <p class="text-dark mb-3">
                                                    "{{ $review->comment ?: 'Pengalaman menginap yang menyenangkan dan kamar bersih.' }}"
                                                </p>
                                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2">
                                                    <div class="de-rating-ext mb-0">
                                                        <span class="d-stars">
                                                            @for ($star = 1; $star <= 5; $star++)
                                                                <i class="fa fa-star {{ $star <= $review->rating ? '' : 'op-3' }}"></i>
                                                            @endfor
                                                        </span>
                                                        <span class="ms-2 text-dark fw-bold">{{ number_format($review->rating, 1) }}</span>
                                                    </div>
                                                    @if (filled($stayLabel))
                                                        <span class="badge bg-light text-dark border fw-normal">{{ $stayLabel }}</span>
                                                    @endif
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

    {{-- Modal Tulis Ulasan Pengunjung --}}
    <div class="modal fade" id="publicReviewModal" tabindex="-1" aria-labelledby="publicReviewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('reviews.store') }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title mb-0" id="publicReviewModalLabel">Tulis Ulasan Anda</h5>
                            <small class="text-muted">Bagikan pengalaman Anda di The Manuk.</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        @if ($errors->hasAny(['guest_name', 'stay_info', 'rating', 'comment']))
                            <div class="alert alert-danger py-2 fs-14">
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="mb-3">
                            <label for="review_guest_name" class="fw-600 fs-14 mb-1 d-block">
                                Nama Anda <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control @error('guest_name') is-invalid @enderror"
                                id="review_guest_name" name="guest_name" maxlength="100"
                                value="{{ old('guest_name', auth()->user()?->name) }}"
                                placeholder="Contoh: Andi Pratama" required>
                        </div>

                        <div class="mb-3">
                            <label for="review_stay_info" class="fw-600 fs-14 mb-1 d-block">Tipe Kamar / Pengalaman (opsional)</label>
                            <select class="form-select" id="review_stay_info" name="stay_info">
                                <option value="Pengunjung The Manuk">Pengunjung The Manuk</option>
                                @foreach ($featuredRoomTypes as $rt)
                                    <option value="{{ $rt->name }}" @selected(old('stay_info') === $rt->name)>{{ $rt->name }}</option>
                                @endforeach
                                <option value="Fasilitas Kafe & Kolam Renang" @selected(old('stay_info') === 'Fasilitas Kafe & Kolam Renang')>Fasilitas Kafe &amp; Kolam Renang</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="fw-600 fs-14 mb-1 d-block">Rating <span class="text-danger">*</span></label>
                            <div class="tm-star-rating">
                                @for ($i = 5; $i >= 1; $i--)
                                    <input type="radio" id="pub_star{{ $i }}" name="rating" value="{{ $i }}"
                                        @checked((int) old('rating', 5) === $i)>
                                    <label for="pub_star{{ $i }}" title="{{ $i }} bintang">&#9733;</label>
                                @endfor
                            </div>
                        </div>

                        <div class="mb-0">
                            <label for="review_comment" class="fw-600 fs-14 mb-1 d-block">
                                Ulasan / Komentar <span class="text-danger">*</span>
                            </label>
                            <textarea id="review_comment" name="comment" rows="3"
                                class="form-control @error('comment') is-invalid @enderror"
                                placeholder="Ceritakan pengalaman menginap atau kesan Anda terhadap fasilitas The Manuk..."
                                minlength="5" maxlength="1000" required>{{ old('comment') }}</textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-main btn-line fx-slide" data-bs-dismiss="modal">
                            <span>Batal</span>
                        </button>
                        <button type="submit" class="btn-main fx-slide">
                            <span>Kirim Ulasan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .tm-star-rating {
            direction: rtl;
            display: inline-block;
            font-size: 1.85rem;
            line-height: 1;
        }
        .tm-star-rating input { display: none; }
        .tm-star-rating label {
            color: #ced4da;
            cursor: pointer;
            padding: 0 3px;
            transition: color .15s ease;
        }
        .tm-star-rating label:hover,
        .tm-star-rating label:hover ~ label,
        .tm-star-rating input:checked ~ label {
            color: #ffc107;
        }
        #testimonial-carousel .owl-stage {
            display: flex;
            align-items: stretch;
        }
        #testimonial-carousel .owl-item {
            display: flex;
            flex: 0 0 auto;
            height: auto;
            min-width: 0;
        }
        #testimonial-carousel .owl-item > .item {
            display: flex;
            flex-direction: column;
            width: 100%;
            min-width: 0;
        }
        #testimonial-carousel .tm-review-card {
            flex: 1 1 auto;
            min-height: 220px;
            min-width: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            white-space: normal !important;
        }
        #testimonial-carousel .tm-review-card > div,
        #testimonial-carousel .tm-review-card p {
            min-width: 0;
            white-space: normal !important;
            overflow-wrap: break-word;
            word-wrap: break-word;
        }
    </style>
@endpush

@if ($errors->hasAny(['guest_name', 'stay_info', 'rating', 'comment']))
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var modalEl = document.getElementById('publicReviewModal');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    new bootstrap.Modal(modalEl).show();
                }
            });
        </script>
    @endpush
@endif
