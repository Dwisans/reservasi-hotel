@php
    $user = auth()->user();
    $roleLabel = [
        'admin' => 'Admin / Manager',
        'receptionist' => 'Resepsionis',
        'housekeeping' => 'Housekeeping',
        'guest' => 'Tamu',
    ][$user?->role] ?? 'Staf';
    $initial = strtoupper(mb_substr($user?->name ?? 'S', 0, 2));
@endphp

<nav class="hk-navbar navbar navbar-expand-xl navbar-light fixed-top">
    <div class="container-fluid">
        <!-- Start Nav -->
        <div class="nav-start-wrap">
            <button class="btn btn-icon btn-rounded btn-flush-dark flush-soft-hover navbar-toggle d-xl-none">
                <span class="icon"><span class="feather-icon"><i data-feather="align-left"></i></span></span>
            </button>
            <span class="ms-2 d-none d-md-inline text-muted">Panel Operasional</span>
        </div>
        <!-- /Start Nav -->

        <!-- End Nav -->
        <div class="nav-end-wrap">
            <ul class="navbar-nav flex-row align-items-center">
                <li class="nav-item">
                    <div class="dropdown ps-2">
                        <a class="dropdown-toggle no-caret d-flex align-items-center text-decoration-none" href="#" role="button"
                            data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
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
                                <div class="media">
                                    <div class="media-head me-2">
                                        <div class="avatar avatar-primary avatar-sm avatar-rounded">
                                            <span class="initial-wrap">{{ $initial }}</span>
                                        </div>
                                    </div>
                                    <div class="media-body">
                                        <div class="fw-medium link-dark">{{ $user?->name }}</div>
                                        <div class="fs-7">{{ $user?->email }}</div>
                                        <span class="badge badge-soft-primary my-1">{{ $roleLabel }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="dropdown-divider"></div>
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
