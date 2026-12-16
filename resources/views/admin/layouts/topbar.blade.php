@php
    $user = auth()->user();
    $role = $user?->role;
    $isAdmin = $role === 'admin';
    $isReceptionist = $role === 'receptionist';
    $isHousekeeping = $role === 'housekeeping';

    $roleLabel = [
        'admin' => 'Admin / Manager',
        'receptionist' => 'Resepsionis',
        'housekeeping' => 'Housekeeping',
        'guest' => 'Tamu',
    ][$role] ?? 'Staf';

    $roleBadgeClass = [
        'admin' => 'badge-soft-primary',
        'receptionist' => 'badge-soft-indigo',
        'housekeeping' => 'badge-soft-warning',
    ][$role] ?? 'badge-soft-secondary';

    $initial = strtoupper(mb_substr($user?->name ?? 'S', 0, 2));
@endphp

<nav class="hk-navbar navbar navbar-expand-xl navbar-light fixed-top">
    <div class="container-fluid">
        <!-- Start Nav -->
        <div class="nav-start-wrap">
            <button class="btn btn-icon btn-rounded btn-flush-dark flush-soft-hover navbar-toggle d-xl-none">
                <span class="icon"><span class="feather-icon"><i data-feather="align-left"></i></span></span>
            </button>
            <div class="d-flex align-items-center gap-2 ms-1 ms-md-2">
                <span class="badge {{ $roleBadgeClass }}">{{ $roleLabel }}</span>
                <span class="fs-7 text-muted d-none d-md-inline">{{ now()->translatedFormat('l, d M Y') }}</span>
            </div>
        </div>
        <!-- /Start Nav -->

        <!-- End Nav -->
        <div class="nav-end-wrap">
            <ul class="navbar-nav flex-row align-items-center gap-1">
                @if ($isAdmin || $isReceptionist)
                    <li class="nav-item d-none d-md-block">
                        <a href="{{ route('staff.front-desk.index') }}"
                            class="btn btn-sm btn-outline-light text-dark d-inline-flex align-items-center gap-1">
                            <span class="feather-icon"><i data-feather="log-in" style="width:14px;height:14px;"></i></span>
                            <span>Front Desk</span>
                        </a>
                    </li>
                    <li class="nav-item d-none d-md-block">
                        <a href="{{ route('staff.walk-in.create') }}"
                            class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1">
                            <span class="feather-icon"><i data-feather="plus" style="width:14px;height:14px;"></i></span>
                            <span>Walk-in</span>
                        </a>
                    </li>
                @elseif ($isHousekeeping)
                    <li class="nav-item d-none d-md-block">
                        <a href="{{ route('staff.housekeeping.index') }}"
                            class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1">
                            <span class="feather-icon"><i data-feather="grid" style="width:14px;height:14px;"></i></span>
                            <span>Papan Kamar</span>
                        </a>
                    </li>
                @endif

                <li class="nav-item">
                    <a href="{{ route('home') }}" target="_blank"
                        class="btn btn-icon btn-rounded btn-flush-dark flush-soft-hover"
                        title="Lihat Situs Publik">
                        <span class="icon"><span class="feather-icon"><i data-feather="external-link"></i></span></span>
                    </a>
                </li>

                <li class="nav-item">
                    <div class="dropdown ps-2">
                        <a class="dropdown-toggle no-caret d-flex align-items-center text-decoration-none" href="#"
                            role="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                            <div class="avatar avatar-primary avatar-xs avatar-rounded me-2">
                                <span class="initial-wrap">{{ $initial }}</span>
                            </div>
                            <span class="d-none d-lg-block text-start lh-1">
                                <span class="d-block fw-medium text-dark">{{ $user?->name }}</span>
                                <small class="text-muted fs-8">{{ $roleLabel }}</small>
                            </span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end">
                            <div class="p-2">
                                <div class="media align-items-center">
                                    <div class="media-head me-2">
                                        <div class="avatar avatar-primary avatar-sm avatar-rounded">
                                            <span class="initial-wrap">{{ $initial }}</span>
                                        </div>
                                    </div>
                                    <div class="media-body">
                                        <div class="fw-medium link-dark">{{ $user?->name }}</div>
                                        <div class="fs-7 text-muted">{{ $user?->email }}</div>
                                        <span class="badge {{ $roleBadgeClass }} my-1">{{ $roleLabel }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="{{ route('admin.dashboard') }}">
                                <span class="dropdown-icon feather-icon"><i data-feather="home"></i></span>
                                <span>Dashboard</span>
                            </a>
                            <a class="dropdown-item" href="{{ route('staff.housekeeping.index') }}">
                                <span class="dropdown-icon feather-icon"><i data-feather="grid"></i></span>
                                <span>Papan Status Kamar</span>
                            </a>
                            @if ($isAdmin || $isReceptionist)
                                <a class="dropdown-item" href="{{ route('staff.front-desk.index') }}">
                                    <span class="dropdown-icon feather-icon"><i data-feather="log-in"></i></span>
                                    <span>Front Desk</span>
                                </a>
                                <a class="dropdown-item" href="{{ route('staff.walk-in.create') }}">
                                    <span class="dropdown-icon feather-icon"><i data-feather="plus-circle"></i></span>
                                    <span>Walk-in Booking</span>
                                </a>
                            @endif
                            <a class="dropdown-item" href="{{ route('home') }}" target="_blank">
                                <span class="dropdown-icon feather-icon"><i data-feather="external-link"></i></span>
                                <span>Lihat situs publik</span>
                            </a>
                            <div class="dropdown-divider"></div>
                            <form action="{{ route('logout') }}" method="POST" class="m-0">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <span class="dropdown-icon feather-icon"><i data-feather="log-out"></i></span>
                                    <span>Keluar</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </li>
            </ul>
        </div>
        <!-- /End Nav -->
    </div>
</nav>
