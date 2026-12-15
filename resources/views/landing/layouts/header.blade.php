@php
    $isStaff = auth()->check() && in_array(auth()->user()->role, ['admin', 'receptionist', 'housekeeping'], true);
@endphp

<header class="transparent header-light header-float">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="header-inner">
                    <div class="de-flex">
                        <div class="de-flex-col">
                            <!-- logo begin -->
                            <div id="logo">
                                <a href="{{ route('home') }}" class="hn-brand">
                                    <span class="hn-brand-mark">
                                        <i class="fa-solid fa-hotel"></i>
                                    </span>
                                    <span class="hn-brand-text">
                                        <span class="hn-brand-title">Hotel Nusantara</span>
                                        <span class="hn-brand-sub">Official Booking</span>
                                    </span>
                                </a>
                            </div>
                            <!-- logo close -->
                        </div>

                        <div class="de-flex-col">
                            <div class="de-flex-col header-col-mid">
                                <ul id="mainmenu">
                                    <li>
                                        <a class="menu-item {{ request()->routeIs('home') ? 'active' : '' }}"
                                            href="{{ route('home') }}">Beranda</a>
                                    </li>
                                    <li>
                                        <a class="menu-item {{ request()->routeIs('rooms.*') ? 'active' : '' }}"
                                            href="{{ route('rooms.index') }}">Kamar</a>
                                    </li>
                                    @auth
                                        <li>
                                            <a class="menu-item {{ request()->routeIs('my.bookings.*') ? 'active' : '' }}"
                                                href="{{ route('my.bookings.index') }}">Reservasi Saya</a>
                                        </li>
                                        <li>
                                            <a class="menu-item {{ request()->routeIs('my.profile.*') ? 'active' : '' }}"
                                                href="{{ route('my.profile.edit') }}">Profil</a>
                                        </li>
                                        @if ($isStaff && Route::has('admin.dashboard'))
                                            <li>
                                                <a class="menu-item" href="{{ route('admin.dashboard') }}">Panel Staf</a>
                                            </li>
                                        @endif
                                    @endauth
                                    <li><a class="menu-item" href="{{ route('home') }}#galeri">Galeri</a></li>
                                    <li><a class="menu-item" href="{{ route('home') }}#kontak">Kontak</a></li>
                                </ul>
                            </div>
                        </div>

                        <div class="de-flex-col">
                            @guest
                                <div class="d-flex align-items-center gap-3">
                                    <a class="fw-600 text-dark" href="{{ route('login') }}">Masuk</a>
                                    <a class="btn-main fx-slide" href="{{ route('register') }}"><span>Daftar</span></a>
                                </div>
                            @else
                                <div class="d-flex align-items-center gap-3">
                                    <a class="fw-600 text-dark d-none d-md-inline-flex align-items-center gap-2"
                                        href="{{ $isStaff && Route::has('admin.dashboard') ? route('admin.dashboard') : route('my.bookings.index') }}">
                                        <span class="circle bg-color text-white d-inline-flex align-items-center justify-content-center fs-12 fw-bold"
                                            style="width:30px;height:30px;">
                                            {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                                        </span>
                                        <span>{{ \Illuminate\Support\Str::limit(auth()->user()->name, 16) }}</span>
                                    </a>
                                    <form action="{{ route('logout') }}" method="POST" class="m-0">
                                        @csrf
                                        <button type="submit" class="btn-main btn-line fx-slide">
                                            <span>Keluar</span>
                                        </button>
                                    </form>
                                </div>
                            @endguest
                            <div class="menu_side_area">
                                <span id="menu-btn"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
