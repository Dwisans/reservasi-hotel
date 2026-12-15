<!DOCTYPE html>
<html lang="id">
@include('admin.layouts.head')
<body>
    <div class="hk-wrapper" data-layout="vertical" data-layout-style="default" data-menu="light" data-footer="simple">
        @include('admin.layouts.topbar')
        @include('admin.layouts.sidebar')

        <div class="hk-pg-wrapper">
            @if (session('success'))
                <div class="container-xxl pt-4">
                    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center mb-0" role="alert">
                        <span class="feather-icon me-2"><i data-feather="check-circle"></i></span>
                        <div>{{ session('success') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                </div>
            @endif
            @if (session('error'))
                <div class="container-xxl pt-4">
                    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center mb-0" role="alert">
                        <span class="feather-icon me-2"><i data-feather="alert-triangle"></i></span>
                        <div>{{ session('error') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                </div>
            @endif

            @yield('content')

            @include('admin.layouts.footer')
        </div>
    </div>

    @include('admin.layouts.scripts')
    @stack('scripts')
</body>
</html>
