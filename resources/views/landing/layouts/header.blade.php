<header class="transparent header-light header-float">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="header-inner">
                    <div class="de-flex">
                        <div class="de-flex-col">
                            <!-- logo begin -->
                            <div id="logo">
                                <a href="{{ route('home') }}">
                                    <img class="logo-main" src="{{ asset('landing/images/logo-dark.webp') }}" alt="Hotel Nusantara">
                                    <img class="logo-scroll" src="{{ asset('landing/images/logo-dark.webp') }}" alt="Hotel Nusantara">
                                    <img class="logo-mobile" src="{{ asset('landing/images/logo-dark.webp') }}" alt="Hotel Nusantara">
                                </a>
                            </div>
                            <!-- logo close -->
                        </div>

                        <div class="de-flex-col">
                            <div class="de-flex-col header-col-mid">
                                <ul id="mainmenu">
                                    <li><a class="menu-item" href="{{ route('home') }}">Beranda</a></li>
                                    <li><a class="menu-item" href="{{ route('rooms.index') }}">Kamar</a></li>
                                    @auth
                                        <li><a class="menu-item" href="{{ route('my.bookings.index') }}">Reservasi Saya</a></li>
                                        <li><a class="menu-item" href="{{ route('my.profile.edit') }}">Profil</a></li>
                                    @endauth
                                    <li><a class="menu-item" href="{{ route('home') }}#kontak">Kontak</a></li>
                                </ul>
                            </div>
                        </div>

                        <div class="de-flex-col">
                            @guest
                                <div class="d-flex align-items-center gap-3">
                                    <a class="fw-600" href="{{ route('login') }}">Masuk</a>
                                    <a class="btn-main fx-slide" href="{{ route('register') }}"><span>Daftar</span></a>
                                </div>
                            @else
                                <div class="d-flex align-items-center gap-3">
                                    <a class="fw-600 d-none d-md-inline" href="{{ route('my.bookings.index') }}">
                                        <i class="icofont-user-alt-3 me-1 id-color"></i>{{ auth()->user()->name }}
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
