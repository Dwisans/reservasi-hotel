@extends('admin.layouts.app')

@section('title', 'Dashboard — Hotel Nusantara')

@section('content')
    @php
        $role = auth()->user()?->role;
        $isAdmin = $role === 'admin';
        $isReceptionist = $role === 'receptionist';
        $totalRooms = max(1, array_sum($roomSummary));

        $roleSubtitle = match ($role) {
            'admin' => 'Ringkasan pendapatan, okupansi, status kamar, dan operasional hari ini.',
            'receptionist' => 'Pantau check-in, check-out, verifikasi pembayaran, dan ketersediaan kamar hari ini.',
            'housekeeping' => 'Pantau kamar kotor, jadwal check-in/out, dan kondisi seluruh unit kamar.',
            default => 'Ringkasan operasional harian Hotel Nusantara.',
        };

        $roomBarColors = [
            'available' => 'bg-success',
            'occupied' => 'bg-primary',
            'dirty' => 'bg-warning',
            'cleaning' => 'bg-info',
            'maintenance' => 'bg-danger',
        ];
    @endphp

    <div class="container-xxl">
        <!-- Page Header -->
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
                <div>
                    <h1 class="pg-title">Selamat datang, {{ auth()->user()->name }}</h1>
                    <p class="mb-0">{{ now()->translatedFormat('l, d F Y') }} · {{ $roleSubtitle }}</p>
                </div>
                <div class="pg-header-action-wrap d-flex flex-wrap gap-2">
                    @if ($isHousekeeping)
                        <a href="{{ route('staff.housekeeping.index') }}" class="btn btn-primary btn-sm">
                            <span class="feather-icon me-1"><i data-feather="grid" style="width:14px;height:14px;"></i></span>
                            Buka Papan Kamar
                        </a>
                    @else
                        <a href="{{ route('staff.tape-chart') }}" class="btn btn-outline-light text-dark btn-sm">
                            <span class="feather-icon me-1"><i data-feather="calendar" style="width:14px;height:14px;"></i></span>
                            Tape Chart
                        </a>
                        <a href="{{ route('staff.front-desk.index') }}" class="btn btn-outline-light text-dark btn-sm">
                            <span class="feather-icon me-1"><i data-feather="log-in" style="width:14px;height:14px;"></i></span>
                            Front Desk
                        </a>
                        <a href="{{ route('staff.walk-in.create') }}" class="btn btn-primary btn-sm">
                            <span class="feather-icon me-1"><i data-feather="plus" style="width:14px;height:14px;"></i></span>
                            Walk-in Booking
                        </a>
                        @if ($isAdmin)
                            <a href="{{ route('admin.reports.index') }}" class="btn btn-soft-primary btn-sm">
                                <span class="feather-icon me-1"><i data-feather="bar-chart-2" style="width:14px;height:14px;"></i></span>
                                Laporan
                            </a>
                        @endif
                    @endif
                </div>
            </div>
        </div>
        <!-- /Page Header -->

        <div class="hk-pg-body">
            {{-- Kartu KPI Utama (Role-Aware: Admin, Resepsionis, Housekeeping) --}}
            <div class="row g-3 mb-3">
                @unless ($isHousekeeping)
                    <div class="col-xxl-3 col-md-6">
                        <div class="card card-border h-100 mb-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <span class="fs-7 text-muted fw-medium d-block">Pendapatan Hari Ini</span>
                                        <div class="fs-3 fw-bold text-dark mt-2">
                                            Rp {{ number_format($stats['revenue_today'], 0, ',', '.') }}
                                        </div>
                                    </div>
                                    <div class="avatar avatar-icon avatar-sm avatar-soft-success avatar-rounded">
                                        <span class="initial-wrap">
                                            <span class="feather-icon"><i data-feather="trending-up"></i></span>
                                        </span>
                                    </div>
                                </div>
                                @if ($isAdmin)
                                    <a href="{{ route('admin.reports.index') }}" class="fs-8 link-primary d-inline-block mt-2">
                                        Lihat laporan lengkap &rarr;
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-xxl-3 col-md-6">
                        <div class="card card-border h-100 mb-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <span class="fs-7 text-muted fw-medium d-block">Okupansi Hari Ini</span>
                                        <div class="fs-3 fw-bold text-dark mt-2">{{ $stats['occupancy_today'] }}%</div>
                                    </div>
                                    <div class="avatar avatar-icon avatar-sm avatar-soft-primary avatar-rounded">
                                        <span class="initial-wrap">
                                            <span class="feather-icon"><i data-feather="pie-chart"></i></span>
                                        </span>
                                    </div>
                                </div>
                                <div class="progress progress-bar-rounded progress-bar-xs mt-3">
                                    <div class="progress-bar bg-primary" role="progressbar"
                                        style="width: {{ min(100, (float) $stats['occupancy_today']) }}%"
                                        aria-valuenow="{{ $stats['occupancy_today'] }}" aria-valuemin="0" aria-valuemax="100">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="col-xxl-3 col-md-6">
                        <div class="card card-border h-100 mb-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <span class="fs-7 text-muted fw-medium d-block">Kamar Kotor</span>
                                        <div class="fs-3 fw-bold text-dark mt-2">{{ $stats['dirty_rooms'] }}</div>
                                    </div>
                                    <div class="avatar avatar-icon avatar-sm avatar-soft-warning avatar-rounded">
                                        <span class="initial-wrap">
                                            <span class="feather-icon"><i data-feather="alert-circle"></i></span>
                                        </span>
                                    </div>
                                </div>
                                <a href="{{ route('staff.housekeeping.index', ['status' => 'dirty']) }}"
                                    class="fs-8 link-primary d-inline-block mt-2">
                                    Buka papan kamar &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                @endunless

                <div class="col-xxl-3 col-md-6">
                    <div class="card card-border h-100 mb-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="fs-7 text-muted fw-medium d-block">Check-in Hari Ini</span>
                                    <div class="fs-3 fw-bold text-dark mt-2">{{ $stats['checkin_today'] }}</div>
                                </div>
                                <div class="avatar avatar-icon avatar-sm avatar-soft-info avatar-rounded">
                                    <span class="initial-wrap">
                                        <span class="feather-icon"><i data-feather="log-in"></i></span>
                                    </span>
                                </div>
                            </div>
                            @unless ($isHousekeeping)
                                <a href="{{ route('staff.front-desk.index', ['tab' => 'checkin']) }}"
                                    class="fs-8 link-primary d-inline-block mt-2">
                                    Proses di Front Desk &rarr;
                                </a>
                            @endunless
                        </div>
                    </div>
                </div>

                <div class="col-xxl-3 col-md-6">
                    <div class="card card-border h-100 mb-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="fs-7 text-muted fw-medium d-block">Check-out Hari Ini</span>
                                    <div class="fs-3 fw-bold text-dark mt-2">{{ $stats['checkout_today'] }}</div>
                                </div>
                                <div class="avatar avatar-icon avatar-sm avatar-soft-secondary avatar-rounded">
                                    <span class="initial-wrap">
                                        <span class="feather-icon"><i data-feather="log-out"></i></span>
                                    </span>
                                </div>
                            </div>
                            @unless ($isHousekeeping)
                                <a href="{{ route('staff.front-desk.index', ['tab' => 'checkout']) }}"
                                    class="fs-8 link-primary d-inline-block mt-2">
                                    Lihat daftar check-out &rarr;
                                </a>
                            @endunless
                        </div>
                    </div>
                </div>

                @unless ($isHousekeeping)
                    <div class="col-12">
                        <div class="card card-border mb-0">
                            <div class="card-body py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="avatar avatar-icon avatar-sm {{ $stats['pending_verifications'] > 0 ? 'avatar-soft-danger' : 'avatar-soft-success' }} avatar-rounded">
                                        <span class="initial-wrap">
                                            <span class="feather-icon"><i data-feather="clock"></i></span>
                                        </span>
                                    </div>
                                    <div>
                                        <div class="fw-medium text-dark">
                                            Menunggu Verifikasi Pembayaran:
                                            <span class="badge {{ $stats['pending_verifications'] > 0 ? 'badge-soft-danger' : 'badge-soft-success' }} ms-1">
                                                {{ $stats['pending_verifications'] }} transaksi
                                            </span>
                                        </div>
                                        <div class="fs-8 text-muted">
                                            {{ $stats['pending_verifications'] > 0 ? 'Segera tinjau pembayaran manual agar tamu mendapat konfirmasi.' : 'Semua pembayaran sudah terverifikasi.' }}
                                        </div>
                                    </div>
                                </div>
                                <a href="{{ route('staff.payments.index', ['status' => 'pending']) }}"
                                    class="btn btn-sm {{ $stats['pending_verifications'] > 0 ? 'btn-primary' : 'btn-outline-light text-dark' }}">
                                    Buka Verifikasi Pembayaran
                                </a>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="col-xxl-3 col-md-6">
                        <div class="card card-border h-100 mb-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <span class="fs-7 text-muted fw-medium d-block">Menunggu Verifikasi</span>
                                        <div class="fs-3 fw-bold text-dark mt-2">{{ $stats['pending_verifications'] }}</div>
                                    </div>
                                    <div class="avatar avatar-icon avatar-sm avatar-soft-danger avatar-rounded">
                                        <span class="initial-wrap">
                                            <span class="feather-icon"><i data-feather="clock"></i></span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endunless
            </div>

            {{-- Ringkasan Kondisi Fisik Kamar --}}
            <div class="card card-border mb-3">
                <div class="card-header card-header-action">
                    <div>
                        <h6 class="mb-0">Status Unit Kamar</h6>
                        <span class="fs-8 text-muted">Total {{ array_sum($roomSummary) }} unit fisik di seluruh lantai</span>
                    </div>
                    <div class="card-action-wrap">
                        @if ($isAdmin || $isHousekeeping)
                            <a href="{{ route('staff.housekeeping.index') }}" class="btn btn-sm btn-outline-light text-dark">
                                Kelola Housekeeping
                            </a>
                        @else
                            <a href="{{ route('staff.tape-chart') }}" class="btn btn-sm btn-outline-light text-dark">
                                Lihat Tape Chart
                            </a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-2 mb-3">
                        @foreach ($roomSummary as $status => $count)
                            @php
                                $pct = round(($count / $totalRooms) * 100);
                                $linkUrl = ($isAdmin || $isHousekeeping)
                                    ? route('staff.housekeeping.index', ['status' => $status])
                                    : route('staff.tape-chart');
                            @endphp
                            <div class="col-6 col-md">
                                <a href="{{ $linkUrl }}" class="text-decoration-none d-block border rounded p-3 text-center h-100">
                                    <x-status-badge :status="$status" />
                                    <div class="fs-3 fw-bold text-dark mt-2">{{ $count }}</div>
                                    <div class="fs-8 text-muted">{{ $pct }}% dari total</div>
                                </a>
                            </div>
                        @endforeach
                    </div>

                    <div class="progress progress-bar-rounded progress-bar-xs">
                        @foreach ($roomSummary as $status => $count)
                            @if ($count > 0)
                                <div class="progress-bar {{ $roomBarColors[$status] ?? 'bg-secondary' }}"
                                    role="progressbar"
                                    style="width: {{ ($count / $totalRooms) * 100 }}%"
                                    title="{{ $status }}: {{ $count }} unit">
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="row g-3">
                @unless ($isHousekeeping)
                    {{-- Grafik pendapatan --}}
                    <div class="col-xl-7">
                        <div class="card card-border mb-0 h-100">
                            <div class="card-header card-header-action">
                                <div>
                                    <h6 class="mb-0">Tren Pendapatan 7 Hari</h6>
                                    <span class="fs-8 text-muted">Akumulasi pembayaran terkonfirmasi per hari</span>
                                </div>
                                @if ($isAdmin)
                                    <div class="card-action-wrap">
                                        <a href="{{ route('admin.reports.index') }}" class="btn btn-xs btn-outline-light text-dark">
                                            Analitik Lengkap
                                        </a>
                                    </div>
                                @endif
                            </div>
                            <div class="card-body">
                                <div id="revenueChart"></div>
                            </div>
                        </div>
                    </div>
                @endunless

                {{-- Reservasi terbaru --}}
                <div class="col-xl-{{ $isHousekeeping ? '12' : '5' }}">
                    <div class="card card-border mb-0 h-100">
                        <div class="card-header card-header-action">
                            <h6 class="mb-0">Reservasi Terbaru</h6>
                            @unless ($isHousekeeping)
                                <div class="card-action-wrap">
                                    <a href="{{ route('staff.front-desk.index') }}" class="fs-7 link-primary">
                                        Front desk &rarr;
                                    </a>
                                </div>
                            @endunless
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 align-middle">
                                    <thead>
                                        <tr>
                                            <th>Tamu &amp; Kode</th>
                                            <th>Tipe Kamar</th>
                                            <th class="text-end">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($recentBookings as $booking)
                                            <tr>
                                                <td>
                                                    <div class="media align-items-center">
                                                        <div class="media-head me-2">
                                                            <div class="avatar avatar-xs avatar-soft-primary avatar-rounded">
                                                                <span class="initial-wrap">
                                                                    {{ strtoupper(mb_substr($booking->customer_name ?? 'T', 0, 1)) }}
                                                                </span>
                                                            </div>
                                                        </div>
                                                        <div class="media-body">
                                                            <div class="text-dark fw-medium">{{ $booking->customer_name }}</div>
                                                            <div class="fs-8 text-muted font-monospace">{{ $booking->booking_code }}</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="fs-7 text-dark">{{ $booking->details->first()?->roomType?->name ?? '-' }}</div>
                                                    <div class="fs-8 text-muted">
                                                        {{ $booking->check_in_date?->translatedFormat('d M') }} –
                                                        {{ $booking->check_out_date?->translatedFormat('d M') }}
                                                    </div>
                                                </td>
                                                <td class="text-end"><x-status-badge :status="$booking->status" /></td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3" class="text-center text-muted py-5">
                                                    Belum ada reservasi terbaru.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@unless ($isHousekeeping)
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var el = document.querySelector('#revenueChart');
                if (!el || typeof ApexCharts === 'undefined') return;

                new ApexCharts(el, {
                    chart: { type: 'area', height: 310, toolbar: { show: false }, fontFamily: 'inherit' },
                    series: [{ name: 'Pendapatan', data: @json($revenueTrend['values']) }],
                    xaxis: { categories: @json($revenueTrend['labels']) },
                    colors: ['#007D88'],
                    dataLabels: { enabled: false },
                    stroke: { curve: 'smooth', width: 2.5 },
                    fill: { type: 'gradient', gradient: { opacityFrom: 0.32, opacityTo: 0.04 } },
                    grid: { borderColor: '#eaecef', strokeDashArray: 4 },
                    yaxis: { labels: { formatter: function (v) { return 'Rp ' + Number(v).toLocaleString('id-ID'); } } },
                    tooltip: { y: { formatter: function (v) { return 'Rp ' + Number(v).toLocaleString('id-ID'); } } },
                }).render();
            });
        </script>
    @endpush
@endunless
