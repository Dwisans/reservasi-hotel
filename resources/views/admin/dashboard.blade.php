@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl">
        <!-- Page Header -->
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end">
                <div>
                    <h1 class="pg-title">Dashboard</h1>
                    <p>{{ now()->translatedFormat('l, d F Y') }} · Selamat datang, {{ auth()->user()->name }}</p>
                </div>
            </div>
        </div>
        <!-- /Page Header -->

        <div class="hk-pg-body">
            {{-- Kartu statistik --}}
            <div class="row g-3 mb-3">
                @unless ($isHousekeeping)
                    <div class="col-xxl-3 col-md-6">
                        <div class="card card-border h-100 mb-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted fw-medium">Pendapatan Hari Ini</span>
                                    <span class="feather-icon text-success"><i data-feather="trending-up"></i></span>
                                </div>
                                <div class="fs-3 fw-medium text-dark mt-2">
                                    Rp {{ number_format($stats['revenue_today'], 0, ',', '.') }}
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xxl-3 col-md-6">
                        <div class="card card-border h-100 mb-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted fw-medium">Okupansi Hari Ini</span>
                                    <span class="feather-icon text-primary"><i data-feather="pie-chart"></i></span>
                                </div>
                                <div class="fs-3 fw-medium text-dark mt-2">{{ $stats['occupancy_today'] }}%</div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="col-xxl-3 col-md-6">
                        <div class="card card-border h-100 mb-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted fw-medium">Kamar Kotor</span>
                                    <span class="feather-icon text-warning"><i data-feather="alert-circle"></i></span>
                                </div>
                                <div class="fs-3 fw-medium text-dark mt-2">{{ $stats['dirty_rooms'] }}</div>
                                <a href="{{ route('staff.housekeeping.index') }}" class="fs-7">Buka papan kamar &rarr;</a>
                            </div>
                        </div>
                    </div>
                @endunless

                <div class="col-xxl-3 col-md-6">
                    <div class="card card-border h-100 mb-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted fw-medium">Check-in Hari Ini</span>
                                <span class="feather-icon text-info"><i data-feather="log-in"></i></span>
                            </div>
                            <div class="fs-3 fw-medium text-dark mt-2">{{ $stats['checkin_today'] }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-xxl-3 col-md-6">
                    <div class="card card-border h-100 mb-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted fw-medium">Check-out Hari Ini</span>
                                <span class="feather-icon text-secondary"><i data-feather="log-out"></i></span>
                            </div>
                            <div class="fs-3 fw-medium text-dark mt-2">{{ $stats['checkout_today'] }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-xxl-3 col-md-6">
                    <div class="card card-border h-100 mb-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted fw-medium">Menunggu Verifikasi</span>
                                <span class="feather-icon text-danger"><i data-feather="clock"></i></span>
                            </div>
                            <div class="fs-3 fw-medium text-dark mt-2">{{ $stats['pending_verifications'] }}</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Ringkasan kamar per status --}}
            <div class="row g-3 mb-3">
                @foreach ($roomSummary as $status => $count)
                    <div class="col">
                        <div class="card card-border mb-0 text-center">
                            <div class="card-body py-3">
                                <x-status-badge :status="$status" />
                                <div class="fs-4 fw-medium text-dark mt-2">{{ $count }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="row g-3">
                @unless ($isHousekeeping)
                    {{-- Grafik pendapatan --}}
                    <div class="col-xl-7">
                        <div class="card card-border mb-0 h-100">
                            <div class="card-header">
                                <h6 class="mb-0">Tren Pendapatan 7 Hari</h6>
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
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0">Reservasi Terbaru</h6>
                            <a href="{{ route('staff.front-desk.index') }}" class="fs-7">Front desk &rarr;</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 align-middle">
                                    <thead>
                                        <tr>
                                            <th>Kode</th>
                                            <th>Tamu</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($recentBookings as $booking)
                                            <tr>
                                                <td class="fs-7">{{ $booking->booking_code }}</td>
                                                <td>
                                                    <div class="text-dark">{{ $booking->customer_name }}</div>
                                                    <div class="fs-8 text-muted">
                                                        {{ $booking->details->first()?->roomType?->name ?? '-' }}
                                                    </div>
                                                </td>
                                                <td><x-status-badge :status="$booking->status" /></td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="3" class="text-center text-muted py-4">Belum ada reservasi.</td></tr>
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
                    chart: { type: 'area', height: 300, toolbar: { show: false }, fontFamily: 'inherit' },
                    series: [{ name: 'Pendapatan', data: @json($revenueTrend['values']) }],
                    xaxis: { categories: @json($revenueTrend['labels']) },
                    colors: ['#0d6efd'],
                    dataLabels: { enabled: false },
                    stroke: { curve: 'smooth', width: 2 },
                    fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.05 } },
                    yaxis: { labels: { formatter: function (v) { return 'Rp ' + Number(v).toLocaleString('id-ID'); } } },
                    tooltip: { y: { formatter: function (v) { return 'Rp ' + Number(v).toLocaleString('id-ID'); } } },
                }).render();
            });
        </script>
    @endpush
@endunless
