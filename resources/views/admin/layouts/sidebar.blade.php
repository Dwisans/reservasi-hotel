@php
    $role = auth()->user()?->role;
    $isAdmin = $role === 'admin';
    $isReceptionist = $role === 'receptionist';
    $isHousekeeping = $role === 'housekeeping';
@endphp

<div class="hk-menu">
    <!-- Brand -->
    <div class="menu-header">
        <span>
            <a class="navbar-brand" href="{{ route('admin.dashboard') }}">
                <span class="brand-img d-inline-flex align-items-center gap-2">
                    <img src="{{ asset('landing/images/logo-the-manuk-biru.webp') }}" alt="The Manuk"
                        style="height: 30px; width: auto; object-fit: contain;">
                    <span class="lh-1 text-nowrap">
                        <span class="d-block fs-6 fw-bold text-dark">The&nbsp;Manuk</span>
                        <small class="fs-8 text-muted fw-normal">Panel Operasional</small>
                    </span>
                </span>
            </a>
            <button class="btn btn-icon btn-rounded btn-flush-dark flush-soft-hover navbar-toggle"
                title="Buka / Tutup Sidebar" aria-label="Buka / Tutup Sidebar">
                <span class="icon">
                    <span class="svg-icon fs-5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-arrow-bar-to-left" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="10" y1="12" x2="20" y2="12"></line>
                            <line x1="10" y1="12" x2="14" y2="16"></line>
                            <line x1="10" y1="12" x2="14" y2="8"></line>
                            <line x1="4" y1="4" x2="4" y2="20"></line>
                        </svg>
                    </span>
                </span>
            </button>
        </span>
    </div>
    <!-- /Brand -->

    <div data-simplebar class="nicescroll-bar">
        <div class="menu-content-wrap">
            <div class="menu-group">
                <div class="nav-header"><span>Utama</span></div>
                <ul class="navbar-nav flex-column">
                    <li class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.dashboard') }}">
                            <span class="nav-icon-wrap">
                                <span class="svg-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-layout-dashboard" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="4" y="4" width="6" height="8" rx="1" />
                                        <rect x="4" y="16" width="6" height="4" rx="1" />
                                        <rect x="14" y="4" width="6" height="4" rx="1" />
                                        <rect x="14" y="12" width="6" height="8" rx="1" />
                                    </svg>
                                </span>
                            </span>
                            <span class="nav-link-text">Dashboard</span>
                        </a>
                    </li>
                </ul>
            </div>

            @if ($isAdmin || $isReceptionist)
                <div class="menu-gap"></div>
                <div class="menu-group">
                    <div class="nav-header"><span>Operasional Resepsionis</span></div>
                    <ul class="navbar-nav flex-column">
                        <li class="nav-item {{ request()->routeIs('staff.front-desk.*') ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('staff.front-desk.index') }}">
                                <span class="nav-icon-wrap"><span class="svg-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-door-enter" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M13 12v.01" />
                                        <path d="M3 21h18" />
                                        <path d="M5 21v-16a2 2 0 0 1 2 -2h6m4 0h2a2 2 0 0 1 2 2v16" />
                                        <path d="M17 13h4m-2 -2l2 2l-2 2" />
                                    </svg>
                                </span></span>
                                <span class="nav-link-text">Front Desk</span>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('staff.tape-chart') ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('staff.tape-chart') }}">
                                <span class="nav-icon-wrap"><span class="svg-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-calendar-time" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M11.795 21h-6.795a2 2 0 0 1 -2 -2v-12a2 2 0 0 1 2 -2h12a2 2 0 0 1 2 2v4" />
                                        <circle cx="18" cy="18" r="4" />
                                        <path d="M15 3v4" /><path d="M7 3v4" /><path d="M3 11h16" />
                                    </svg>
                                </span></span>
                                <span class="nav-link-text">Tape Chart</span>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('staff.walk-in.*') ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('staff.walk-in.create') }}">
                                <span class="nav-icon-wrap"><span class="svg-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-user-plus" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="9" cy="7" r="4" />
                                        <path d="M3 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2" />
                                        <path d="M16 11h6m-3 -3v6" />
                                    </svg>
                                </span></span>
                                <span class="nav-link-text">Walk-in Booking</span>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('staff.payments.*') ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('staff.payments.index') }}">
                                <span class="nav-icon-wrap"><span class="svg-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-receipt" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M5 21v-16a2 2 0 0 1 2 -2h10a2 2 0 0 1 2 2v16l-3 -2l-2 2l-2 -2l-2 2l-2 -2l-3 2" />
                                        <path d="M14 8h-2.5a1.5 1.5 0 0 0 0 3h1a1.5 1.5 0 0 1 0 3h-2.5" />
                                    </svg>
                                </span></span>
                                <span class="nav-link-text">Transaksi</span>
                            </a>
                        </li>
                        @php($pendingCancellations = \App\Models\Cancellation::where('status', 'pending')->count())
                        <li class="nav-item {{ request()->routeIs('staff.cancellations.*') ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('staff.cancellations.index') }}">
                                <span class="nav-icon-wrap"><span class="svg-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-calendar-off" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4 7a2 2 0 0 1 2 -2h12a2 2 0 0 1 2 2v12a2 2 0 0 1 -2 2h-12a2 2 0 0 1 -2 -2v-12z" />
                                        <path d="M16 3v4" /><path d="M8 3v4" /><path d="M4 11h16" />
                                        <path d="M10 16l4 0" />
                                    </svg>
                                </span></span>
                                <span class="nav-link-text">Penanganan Pembatalan</span>
                                @if ($pendingCancellations > 0)
                                    <span class="badge badge-sm badge-danger ms-auto">{{ $pendingCancellations }}</span>
                                @endif
                            </a>
                        </li>
                    </ul>
                </div>
            @endif

            @if ($isAdmin || $isHousekeeping || $isReceptionist)
                @php($attentionRooms = \App\Models\Room::whereIn('status', [\App\Models\Room::STATUS_DIRTY, \App\Models\Room::STATUS_MAINTENANCE])->count())
                <div class="menu-gap"></div>
                <div class="menu-group">
                    <div class="nav-header"><span>Housekeeping</span></div>
                    <ul class="navbar-nav flex-column">
                        <li class="nav-item {{ request()->routeIs('staff.housekeeping.*') ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('staff.housekeeping.index') }}">
                                <span class="nav-icon-wrap"><span class="svg-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-bed" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M5 9h14" />
                                        <path d="M5 18v-10a2 2 0 0 1 2 -2h10a2 2 0 0 1 2 2v10" />
                                        <path d="M3 18h18" />
                                    </svg>
                                </span></span>
                                <span class="nav-link-text">Papan Status Kamar</span>
                                @if ($attentionRooms > 0)
                                    <span class="badge badge-sm badge-soft-warning ms-auto">{{ $attentionRooms }}</span>
                                @endif
                            </a>
                        </li>
                    </ul>
                </div>
            @endif

            @if ($isAdmin)
                <div class="menu-gap"></div>
                <div class="menu-group">
                    <div class="nav-header"><span>Manajemen Admin</span></div>
                    <ul class="navbar-nav flex-column">
                        <li class="nav-item {{ request()->routeIs('admin.room-types.*', 'admin.rooms.*', 'admin.amenities.*', 'admin.addons.*') ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('admin.room-types.index') }}">
                                <span class="nav-icon-wrap"><span class="svg-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-box" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="12 3 20 7.5 20 16.5 12 21 4 16.5 4 7.5 12 3" />
                                        <polyline points="12 12 20 7.5" /><polyline points="12 12 12 21" /><polyline points="12 12 4 7.5" />
                                    </svg>
                                </span></span>
                                <span class="nav-link-text">Master Data</span>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('admin.pricing.*', 'admin.vouchers.*') ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('admin.pricing.index') }}">
                                <span class="nav-icon-wrap"><span class="svg-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-tag" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M7.5 7.5m-1 0a1 1 0 1 0 2 0a1 1 0 1 0 -2 0" />
                                        <path d="M3 6v5.172a2 2 0 0 0 .586 1.414l7.71 7.71a2.41 2.41 0 0 0 3.408 0l5.592 -5.592a2.41 2.41 0 0 0 0 -3.408l-7.71 -7.71a2 2 0 0 0 -1.414 -.586h-5.172a3 3 0 0 0 -3 3z" />
                                    </svg>
                                </span></span>
                                <span class="nav-link-text">Tarif &amp; Promo</span>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('admin.users.index') }}">
                                <span class="nav-icon-wrap"><span class="svg-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-users" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="9" cy="7" r="4" />
                                        <path d="M3 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2" />
                                        <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                        <path d="M21 21v-2a4 4 0 0 0 -3 -3.85" />
                                    </svg>
                                </span></span>
                                <span class="nav-link-text">Pengguna &amp; Role</span>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('admin.reports.index') }}">
                                <span class="nav-icon-wrap"><span class="svg-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-chart-bar" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="12" width="6" height="8" rx="1" />
                                        <rect x="9" y="8" width="6" height="12" rx="1" />
                                        <rect x="15" y="4" width="6" height="16" rx="1" />
                                    </svg>
                                </span></span>
                                <span class="nav-link-text">Laporan</span>
                            </a>
                        </li>
                    </ul>
                </div>
            @endif

            {{-- Callout jam operasional khas Jampack --}}
            <div class="callout card card-flush bg-primary-light-5 text-center mt-5 w-220p mx-auto">
                <div class="card-body py-3">
                    <div class="fs-7 fw-bold text-dark mb-1">Jam Operasional</div>
                    <p class="fs-8 text-muted mb-2">Check-in 14.00 · Check-out 12.00 WIB</p>
                    <a href="{{ route('home') }}" target="_blank" class="btn btn-sm btn-primary btn-block">
                        Lihat Katalog Publik
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<div id="hk_menu_backdrop" class="hk-menu-backdrop"></div>
