@extends('admin.layouts.app')

@section('title', 'Dashboard — The Manuk')

@section('content')
    @php
        $role = auth()->user()?->role;
        $isAdmin = $role === 'admin';
        $isReceptionist = $role === 'receptionist';
        $totalRooms = max(1, array_sum($roomSummary));
        $pendingVerifications = (int) ($stats['pending_verifications'] ?? 0);
        $pendingCancellations = (int) ($stats['pending_cancellations'] ?? $pendingCancellations ?? 0);
        $pendingRefunds = (int) ($stats['pending_refunds'] ?? 0);
        $actionNeeded = $pendingVerifications + $pendingCancellations + $pendingRefunds;

        $roleSubtitle = match ($role) {
            'admin' => 'Ringkasan operasional harian, kas bersih, dan status kamar terkini.',
            'receptionist' => 'Pantau check-in, check-out, transaksi pembayaran, dan refund hari ini.',
            'housekeeping' => 'Pantau kamar kotor, pembersihan, dan kondisi seluruh unit kamar.',
            default => 'Ringkasan operasional harian The Manuk.',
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
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
                <div>
                    <h1 class="pg-title">Selamat datang, {{ auth()->user()->name }}</h1>
                    <p class="mb-0">{{ now()->translatedFormat('l, d F Y') }} &middot; {{ $roleSubtitle }}</p>
                </div>
                <div class="pg-header-action-wrap d-flex flex-wrap gap-2">
                    @if ($isHousekeeping)
                        <a href="{{ route('staff.housekeeping.index') }}" class="btn btn-primary btn-sm">
                            <span class="feather-icon me-1"><i data-feather="grid" style="width:14px;height:14px;"></i></span>
                            Buka Papan Kamar
                        </a>
                    @else
                        <a href="{{ route('staff.front-desk.index') }}" class="btn btn-outline-light text-dark btn-sm">
                            <span class="feather-icon me-1"><i data-feather="log-in" style="width:14px;height:14px;"></i></span>
                            Front Desk
                        </a>
                        <a href="{{ route('staff.walk-in.create') }}" class="btn btn-primary btn-sm">
                            <span class="feather-icon me-1"><i data-feather="plus" style="width:14px;height:14px;"></i></span>
                            Walk-in
                        </a>
                        @if ($isAdmin)
                            <a href="{{ route('admin.reports.index') }}" class="btn btn-soft-primary btn-sm">
                                <span class="feather-icon me-1"><i data-feather="bar-chart-2" style="width:14px;height:14px;"></i></span>
                                Laporan Lengkap
                            </a>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        <div class="hk-pg-body">
            {{-- Baris KPI Padat (4 Kartu) --}}
            <div class="row g-3 mb-3">
                @unless ($isHousekeeping)
                    <div class="col-12 col-sm-6 col-xxl-3">
                        <div class="card card-border h-100 mb-0">
                            <div class="card-body py-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <span class="fs-7 text-muted fw-medium d-block">Kas Bersih Hari Ini</span>
                                        <div class="fs-3 fw-bold text-dark mt-1">
                                            Rp {{ number_format($stats['revenue_today'], 0, ',', '.') }}
                                        </div>
                                        <div class="fs-8 text-muted mt-1">
                                            Masuk Rp {{ number_format($stats['gross_today'] ?? 0, 0, ',', '.') }}
                                            @if (($stats['refund_today'] ?? 0) > 0)
                                                &middot; <span class="text-danger">Refund Rp {{ number_format($stats['refund_today'], 0, ',', '.') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="avatar avatar-icon avatar-sm avatar-soft-success avatar-rounded">
                                        <span class="initial-wrap"><span class="feather-icon"><i data-feather="trending-up"></i></span></span>
                                    </div>
                                </div>
                                @if ($isAdmin)
                                    <a href="{{ route('admin.reports.index') }}" class="fs-8 link-primary d-inline-block mt-2">
                                        Nota Keuangan &rarr;
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-xxl-3">
                        <div class="card card-border h-100 mb-0">
                            <div class="card-body py-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <span class="fs-7 text-muted fw-medium d-block">Kamar Terisi Hari Ini</span>
                                        <div class="fs-3 fw-bold text-dark mt-1">
                                            {{ $stats['occupied_rooms'] ?? 0 }}
                                            <span class="fs-6 fw-normal text-muted">/ {{ $stats['total_rooms'] ?? array_sum($roomSummary) }} unit</span>
                                        </div>
                                        <div class="fs-8 text-muted mt-1">
                                            {{ $roomSummary['available'] ?? 0 }} unit siap disewakan
                                        </div>
                                    </div>
                                    <div class="avatar avatar-icon avatar-sm avatar-soft-primary avatar-rounded">
                                        <span class="initial-wrap"><span class="feather-icon"><i data-feather="home"></i></span></span>
                                    </div>
                                </div>
                                <a href="{{ route('staff.housekeeping.index') }}" class="fs-8 link-primary d-inline-block mt-2">
                                    Status Kamar &rarr;
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-xxl-3">
                        <div class="card card-border h-100 mb-0">
                            <div class="card-body py-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <span class="fs-7 text-muted fw-medium d-block">Front Desk Hari Ini</span>
                                        <div class="fs-3 fw-bold text-dark mt-1">
                                            {{ $stats['checkin_today'] }} <span class="fs-6 fw-normal text-muted">in</span>
                                            &middot;
                                            {{ $stats['checkout_today'] }} <span class="fs-6 fw-normal text-muted">out</span>
                                        </div>
                                        <div class="fs-8 text-muted mt-1">
                                            {{ $roomSummary['available'] ?? 0 }} kamar siap huni
                                        </div>
                                    </div>
                                    <div class="avatar avatar-icon avatar-sm avatar-soft-indigo avatar-rounded">
                                        <span class="initial-wrap"><span class="feather-icon"><i data-feather="calendar"></i></span></span>
                                    </div>
                                </div>
                                <a href="{{ route('staff.front-desk.index') }}" class="fs-8 link-primary d-inline-block mt-2">
                                    Buka Front Desk &rarr;
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-xxl-3">
                        <div class="card card-border h-100 mb-0 {{ $actionNeeded > 0 ? 'bg-warning-light-5' : '' }}">
                            <div class="card-body py-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <span class="fs-7 text-muted fw-medium d-block">Perlu Tindakan</span>
                                        <div class="fs-3 fw-bold {{ $actionNeeded > 0 ? 'text-danger' : 'text-success' }} mt-1">
                                            {{ $actionNeeded }}
                                        </div>
                                        <div class="fs-8 text-muted mt-1">
                                            Bayar: <strong>{{ $pendingVerifications }}</strong>
                                            &middot; Batal: <strong>{{ $pendingCancellations }}</strong>
                                            &middot; Refund: <strong>{{ $pendingRefunds }}</strong>
                                        </div>
                                    </div>
                                    <div class="avatar avatar-icon avatar-sm {{ $actionNeeded > 0 ? 'avatar-soft-danger' : 'avatar-soft-success' }} avatar-rounded">
                                        <span class="initial-wrap"><span class="feather-icon"><i data-feather="bell"></i></span></span>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-2 mt-2 fs-8">
                                    @if ($pendingVerifications > 0)
                                        <a href="{{ route('staff.payments.index', ['status' => 'pending']) }}" class="link-primary">Cek Transaksi &rarr;</a>
                                    @endif
                                    @if ($pendingCancellations > 0)
                                        <a href="{{ route('staff.cancellations.index', ['status' => 'pending']) }}" class="link-danger">Batal &rarr;</a>
                                    @endif
                                    @if ($pendingRefunds > 0)
                                        <a href="{{ route('staff.cancellations.index', ['status' => 'refund_pending']) }}" class="link-warning">Refund &rarr;</a>
                                    @endif
                                    @if ($actionNeeded === 0)
                                        <span class="text-success">Semua antrean bersih</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="col-6 col-lg-3">
                        <div class="card card-border h-100 mb-0">
                            <div class="card-body py-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <span class="fs-7 text-muted fw-medium d-block">Kamar Kotor</span>
                                        <div class="fs-3 fw-bold text-warning mt-1">{{ $stats['dirty_rooms'] }}</div>
                                    </div>
                                    <div class="avatar avatar-icon avatar-sm avatar-soft-warning avatar-rounded">
                                        <span class="initial-wrap"><span class="feather-icon"><i data-feather="alert-circle"></i></span></span>
                                    </div>
                                </div>
                                <a href="{{ route('staff.housekeeping.index', ['status' => 'dirty']) }}" class="fs-8 link-primary d-inline-block mt-2">Lihat &rarr;</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="card card-border h-100 mb-0">
                            <div class="card-body py-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <span class="fs-7 text-muted fw-medium d-block">Dibersihkan</span>
                                        <div class="fs-3 fw-bold text-indigo mt-1">{{ $roomSummary['cleaning'] ?? 0 }}</div>
                                    </div>
                                    <div class="avatar avatar-icon avatar-sm avatar-soft-indigo avatar-rounded">
                                        <span class="initial-wrap"><span class="feather-icon"><i data-feather="refresh-cw"></i></span></span>
                                    </div>
                                </div>
                                <a href="{{ route('staff.housekeeping.index', ['status' => 'cleaning']) }}" class="fs-8 link-primary d-inline-block mt-2">Lihat &rarr;</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="card card-border h-100 mb-0">
                            <div class="card-body py-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <span class="fs-7 text-muted fw-medium d-block">Perbaikan</span>
                                        <div class="fs-3 fw-bold text-danger mt-1">{{ $roomSummary['maintenance'] ?? 0 }}</div>
                                    </div>
                                    <div class="avatar avatar-icon avatar-sm avatar-soft-danger avatar-rounded">
                                        <span class="initial-wrap"><span class="feather-icon"><i data-feather="tool"></i></span></span>
                                    </div>
                                </div>
                                <a href="{{ route('staff.housekeeping.index', ['status' => 'maintenance']) }}" class="fs-8 link-primary d-inline-block mt-2">Lihat &rarr;</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="card card-border h-100 mb-0">
                            <div class="card-body py-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <span class="fs-7 text-muted fw-medium d-block">Siap Huni</span>
                                        <div class="fs-3 fw-bold text-success mt-1">{{ $roomSummary['available'] ?? 0 }}</div>
                                    </div>
                                    <div class="avatar avatar-icon avatar-sm avatar-soft-success avatar-rounded">
                                        <span class="initial-wrap"><span class="feather-icon"><i data-feather="check-circle"></i></span></span>
                                    </div>
                                </div>
                                <div class="fs-8 text-muted mt-2">Dari {{ array_sum($roomSummary) }} unit</div>
                            </div>
                        </div>
                    </div>
                @endunless
            </div>

            {{-- Status Unit Kamar (Ringkas) --}}
            <div class="card card-border mb-3">
                <div class="card-header card-header-action py-2">
                    <div>
                        <h6 class="mb-0">Status Unit Kamar</h6>
                        <span class="fs-8 text-muted">Total {{ array_sum($roomSummary) }} unit fisik</span>
                    </div>
                    <div class="card-action-wrap d-flex flex-wrap gap-2">
                        <a href="{{ route('staff.housekeeping.index') }}" class="btn btn-xs btn-outline-light text-dark">
                            {{ ($isAdmin || $isHousekeeping) ? 'Kelola Housekeeping' : 'Papan Kamar' }}
                        </a>
                        @if ($isReceptionist)
                            <a href="{{ route('staff.tape-chart') }}" class="btn btn-xs btn-outline-light text-dark">Tape Chart</a>
                        @endif
                    </div>
                </div>
                <div class="card-body py-3">
                    <div class="row g-2 mb-2">
                        @foreach ($roomSummary as $status => $count)
                            <div class="col-6 col-sm-4 col-lg">
                                <a href="{{ route('staff.housekeeping.index', ['status' => $status]) }}"
                                    class="text-decoration-none d-flex align-items-center justify-content-between border rounded px-3 py-2 h-100">
                                    <x-status-badge :status="$status" />
                                    <span class="fs-4 fw-bold text-dark">{{ $count }}</span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                    <div class="progress progress-bar-rounded progress-bar-xs">
                        @foreach ($roomSummary as $status => $count)
                            @if ($count > 0)
                                <div class="progress-bar {{ $roomBarColors[$status] ?? 'bg-secondary' }}"
                                    role="progressbar"
                                    style="width: {{ ($count / $totalRooms) * 100 }}%"></div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>

            @unless ($isHousekeeping)
                {{-- Baris Utama: Arus Kas & Kamar Terlaris + Reservasi Terbaru --}}
                <div class="row g-3">
                    <div class="col-12 col-xl-6">
                        <div class="card card-border mb-0 h-100">
                            <div class="card-header card-header-action py-3">
                                <div>
                                    <h6 class="mb-0">Arus Kas &amp; Tren 7 Hari</h6>
                                    <span class="fs-8 text-muted">
                                        Keuntungan bersih bulan ini:
                                        <strong class="text-success">Rp {{ number_format($monthSummary['net_cash_total'] ?? 0, 0, ',', '.') }}</strong>
                                        (Masuk Rp {{ number_format($monthSummary['cash_inflow_total'] ?? 0, 0, ',', '.') }}
                                        @if (($monthSummary['refund_completed_total'] ?? 0) > 0)
                                            &minus; Refund Rp {{ number_format($monthSummary['refund_completed_total'], 0, ',', '.') }}
                                        @endif)
                                    </span>
                                </div>
                                @if ($isAdmin)
                                    <a href="{{ route('admin.reports.index') }}" class="fs-8 link-primary">Nota Lengkap &rarr;</a>
                                @endif
                            </div>
                            <div class="card-body">
                                <div id="revenueChart"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-xl-6 d-flex flex-column gap-3">
                        <div class="card card-border mb-0">
                            <div class="card-header card-header-action py-2 flex-wrap gap-2">
                                <h6 class="mb-0">Tipe Kamar Terlaris (Bulan Ini)</h6>
                                <div class="d-flex align-items-center gap-1">
                                    <a href="{{ route('admin.dashboard', ['rank_by' => 'revenue']) }}"
                                        class="btn btn-xs {{ ($rankBy ?? 'revenue') === 'revenue' ? 'btn-primary' : 'btn-outline-light text-dark' }}">
                                        Pendapatan
                                    </a>
                                    <a href="{{ route('admin.dashboard', ['rank_by' => 'orders']) }}"
                                        class="btn btn-xs {{ ($rankBy ?? 'revenue') === 'orders' ? 'btn-primary' : 'btn-outline-light text-dark' }}">
                                        Pesanan
                                    </a>
                                    @if ($isAdmin)
                                        <a href="{{ route('admin.reports.index', ['from' => now()->startOfMonth()->toDateString(), 'to' => now()->endOfMonth()->toDateString(), 'rank_by' => $rankBy ?? 'revenue']) }}" class="fs-8 link-primary ms-1">
                                            Detail &rarr;
                                        </a>
                                    @endif
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover mb-0 align-middle">
                                        <tbody>
                                            @forelse ($topRoomTypes ?? [] as $row)
                                                @php
                                                    $portion = ($rankBy ?? 'revenue') === 'orders'
                                                        ? ($row['order_share_pct'] ?? 0)
                                                        : ($row['share_pct'] ?? 0);
                                                @endphp
                                                <tr>
                                                    <td class="fw-medium text-dark fs-7">
                                                        @if ($loop->first)
                                                            <span class="badge badge-soft-warning me-1">#1</span>
                                                        @endif
                                                        {{ $row['room_type'] }}
                                                    </td>
                                                    <td class="text-center fs-8 text-muted">{{ $row['bookings'] ?? 0 }}x · {{ $row['room_nights'] }} mlm</td>
                                                    <td class="text-center">
                                                        <span class="badge badge-soft-primary">{{ $portion }}%</span>
                                                    </td>
                                                    <td class="text-end fw-bold text-dark fs-7">
                                                        Rp {{ number_format($row['revenue'], 0, ',', '.') }}
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="4" class="text-center text-muted py-3 fs-7">Belum ada kamar terjual bulan ini.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="card card-border mb-0 flex-fill">
                            <div class="card-header card-header-action py-2">
                                <h6 class="mb-0">Reservasi Terbaru</h6>
                                <a href="{{ route('staff.front-desk.index', ['tab' => 'reservations']) }}" class="fs-8 link-primary">
                                    Semua Reservasi &rarr;
                                </a>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover mb-0 align-middle">
                                        <thead>
                                            <tr>
                                                <th>Tamu &amp; Kode</th>
                                                <th>Kamar</th>
                                                <th class="text-end">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($recentBookings as $booking)
                                                <tr>
                                                    <td>
                                                        <div class="text-dark fw-medium fs-7">{{ $booking->customer_name }}</div>
                                                        <div class="fs-8 text-muted font-monospace">{{ $booking->booking_code }}</div>
                                                    </td>
                                                    <td>
                                                        <div class="fs-7 text-dark">{{ $booking->details->first()?->roomType?->name ?? '-' }}</div>
                                                        <div class="fs-8 text-muted">
                                                            {{ $booking->check_in_date?->translatedFormat('d M') }} &ndash;
                                                            {{ $booking->check_out_date?->translatedFormat('d M') }}
                                                        </div>
                                                    </td>
                                                    <td class="text-end"><x-status-badge :status="$booking->status" /></td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="3" class="text-center text-muted py-4">Belum ada reservasi terbaru.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endunless
        </div>
    </div>
@endsection

@unless ($isHousekeeping)
    @push('scripts')
        <script src="{{ asset('admin/vendors/apexcharts/dist/apexcharts.min.js') }}"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var el = document.querySelector('#revenueChart');
                if (!el || typeof ApexCharts === 'undefined') return;

                new ApexCharts(el, {
                    chart: { type: 'area', height: 255, toolbar: { show: false }, fontFamily: 'inherit' },
                    series: [{ name: 'Kas Bersih', data: @json($revenueTrend['values']) }],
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
