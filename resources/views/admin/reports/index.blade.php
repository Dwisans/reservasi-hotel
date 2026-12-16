@extends('admin.layouts.app')

@section('title', 'Laporan & Analitik — The Manuk')

@section('content')
    @php
        $exportQuery = array_filter(request()->only(['from', 'to', 'room_type_id']));
        $revenueValues = array_map(fn ($row) => (float) $row['revenue'], $daily);
        $revenueLabels = array_map(fn ($row) => $row['label'], $daily);
        $occupancyValues = array_map(fn ($row) => (float) $row['rate'], $occupancy['days']);
        $todayStr = now()->toDateString();
        $lastMonth = now()->subMonthNoOverflow();
        $presets = [
            'Hari Ini' => ['from' => $todayStr, 'to' => $todayStr],
            '7 Hari' => ['from' => now()->subDays(6)->toDateString(), 'to' => $todayStr],
            'Bulan Ini (s/d Hari Ini)' => ['from' => now()->startOfMonth()->toDateString(), 'to' => $todayStr],
            'Bulan Ini (Penuh)' => ['from' => now()->startOfMonth()->toDateString(), 'to' => now()->endOfMonth()->toDateString()],
            'Bulan Lalu' => ['from' => $lastMonth->copy()->startOfMonth()->toDateString(), 'to' => $lastMonth->copy()->endOfMonth()->toDateString()],
        ];
    @endphp

    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">Laporan &amp; Analitik</h1>
                    <p class="mb-0">Pendapatan, okupansi, dan performa tipe kamar pada rentang tanggal terpilih.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.reports.export.excel', $exportQuery) }}" class="btn btn-success btn-sm">
                        <span class="feather-icon me-1"><i data-feather="download" style="width:14px;height:14px;"></i></span>
                        Ekspor Excel
                    </a>
                    <a href="{{ route('admin.reports.export.pdf', $exportQuery) }}" class="btn btn-danger btn-sm">
                        <span class="feather-icon me-1"><i data-feather="file-text" style="width:14px;height:14px;"></i></span>
                        Ekspor PDF
                    </a>
                </div>
            </div>
        </div>

        <div class="hk-pg-body">
            <div class="card card-border mb-3">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                        <span class="fs-7 text-muted fw-medium">Preset Periode Cepat:</span>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($presets as $presetLabel => $presetDates)
                                @php($isActivePreset = $from->toDateString() === $presetDates['from'] && $to->toDateString() === $presetDates['to'])
                                <a href="{{ route('admin.reports.index', array_filter(['from' => $presetDates['from'], 'to' => $presetDates['to'], 'room_type_id' => $roomTypeId])) }}"
                                    class="btn btn-xs {{ $isActivePreset ? 'btn-primary' : 'btn-outline-light text-dark' }}">
                                    {{ $presetLabel }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                    <form action="{{ route('admin.reports.index') }}" method="GET" class="row g-3 align-items-end">
                        <div class="col-12 col-sm-6 col-md-3">
                            <label class="form-label fs-7" for="from">Dari tanggal</label>
                            <input type="date" class="form-control form-control-sm" id="from" name="from"
                                value="{{ $from->toDateString() }}">
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <label class="form-label fs-7" for="to">Sampai tanggal</label>
                            <input type="date" class="form-control form-control-sm" id="to" name="to"
                                value="{{ $to->toDateString() }}">
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <label class="form-label fs-7" for="room_type_id">Tipe kamar</label>
                            <select class="form-select form-select-sm" id="room_type_id" name="room_type_id">
                                <option value="">Semua tipe</option>
                                @foreach ($roomTypes as $type)
                                    <option value="{{ $type->id }}" @selected((string) $roomTypeId === (string) $type->id)>
                                        {{ $type->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm flex-fill">Terapkan</button>
                            <a href="{{ route('admin.reports.index') }}" class="btn btn-light btn-sm">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- KPI Bisnis Utama --}}
            <div class="row g-3 mb-3">
                <div class="col-12 col-sm-6 col-xxl-3">
                    <div class="card card-border h-100 mb-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="fs-7 text-muted fw-medium d-block">Total Pendapatan (Check-in)</span>
                                    <div class="fs-3 fw-bold text-dark mt-2">
                                        Rp {{ number_format($summary['revenue'], 0, ',', '.') }}
                                    </div>
                                    <div class="fs-8 text-muted mt-1">
                                        @if (($summary['growth_pct'] ?? null) !== null)
                                            <span class="badge {{ $summary['growth_pct'] >= 0 ? 'badge-soft-success' : 'badge-soft-danger' }} me-1">
                                                {{ $summary['growth_pct'] >= 0 ? '+' : '' }}{{ $summary['growth_pct'] }}%
                                            </span>
                                            vs periode sebelumnya &middot;
                                        @endif
                                        {{ $summary['bookings'] }} reservasi ({{ $summary['room_nights'] }} malam)
                                    </div>
                                    <div class="fs-8 text-success mt-1">
                                        Kas masuk bersih periode: <strong>Rp {{ number_format($summary['net_cash_total'] ?? 0, 0, ',', '.') }}</strong>
                                    </div>
                                </div>
                                <div class="avatar avatar-icon avatar-sm avatar-soft-success avatar-rounded">
                                    <span class="initial-wrap">
                                        <span class="feather-icon"><i data-feather="trending-up"></i></span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xxl-3">
                    <div class="card card-border h-100 mb-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="fs-7 text-muted fw-medium d-block">ADR (Rata-rata Tarif/Malam)</span>
                                    <div class="fs-3 fw-bold text-dark mt-2">
                                        Rp {{ number_format($summary['adr'] ?? 0, 0, ',', '.') }}
                                    </div>
                                    <div class="fs-8 text-muted mt-1">
                                        Pendapatan kamar / {{ $summary['room_nights'] }} malam terjual
                                    </div>
                                </div>
                                <div class="avatar avatar-icon avatar-sm avatar-soft-primary avatar-rounded">
                                    <span class="initial-wrap">
                                        <span class="feather-icon"><i data-feather="tag"></i></span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xxl-3">
                    <div class="card card-border h-100 mb-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="fs-7 text-muted fw-medium d-block">RevPAR (Per Unit Tersedia)</span>
                                    <div class="fs-3 fw-bold text-dark mt-2">
                                        Rp {{ number_format($summary['revpar'] ?? 0, 0, ',', '.') }}
                                    </div>
                                    <div class="fs-8 text-muted mt-1">
                                        Efisiensi pendapatan dari {{ $occupancy['available_nights'] }} kapasitas
                                    </div>
                                </div>
                                <div class="avatar avatar-icon avatar-sm avatar-soft-info avatar-rounded">
                                    <span class="initial-wrap">
                                        <span class="feather-icon"><i data-feather="bar-chart-2"></i></span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xxl-3">
                    <div class="card card-border h-100 mb-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="fs-7 text-muted fw-medium d-block">Okupansi &amp; Rata-rata Menginap</span>
                                    <div class="fs-3 fw-bold text-dark mt-2">
                                        {{ number_format($summary['occupancy'], 1, ',', '.') }}%
                                        <span class="fs-6 fw-normal text-muted">&middot; {{ number_format($summary['avg_nights'], 1, ',', '.') }} mlm</span>
                                    </div>
                                    <div class="fs-8 text-muted mt-1">
                                        {{ $occupancy['sold_nights'] }} / {{ $occupancy['available_nights'] }} kamar-malam terjual
                                    </div>
                                </div>
                                <div class="avatar avatar-icon avatar-sm avatar-soft-warning avatar-rounded">
                                    <span class="initial-wrap">
                                        <span class="feather-icon"><i data-feather="pie-chart"></i></span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Komposisi Pendapatan & Kanal Penjualan --}}
            <div class="row g-3 mb-3">
                <div class="col-12 col-lg-6">
                    <div class="card card-border mb-0 h-100">
                        <div class="card-header"><h6 class="mb-0">Struktur Pendapatan &amp; Piutang</h6></div>
                        <div class="card-body">
                            <div class="row g-2 fs-7">
                                <div class="col-6">
                                    <div class="border rounded p-2">
                                        <div class="fs-8 text-muted">Sewa Kamar</div>
                                        <div class="fw-bold text-dark">Rp {{ number_format($summary['room_revenue'] ?? 0, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="border rounded p-2">
                                        <div class="fs-8 text-muted">Layanan Tambahan (Add-on)</div>
                                        <div class="fw-bold text-dark">Rp {{ number_format($summary['addon_revenue'] ?? 0, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="border rounded p-2">
                                        <div class="fs-8 text-muted">Pajak &amp; Biaya Layanan</div>
                                        <div class="fw-bold text-dark">Rp {{ number_format($summary['tax_revenue'] ?? 0, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="border rounded p-2">
                                        <div class="fs-8 text-muted">Diskon Voucher Diberikan</div>
                                        <div class="fw-bold text-danger">- Rp {{ number_format($summary['discount_total'] ?? 0, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="border rounded p-2">
                                        <div class="fs-8 text-muted">Biaya Tambahan Check-out</div>
                                        <div class="fw-bold text-dark">Rp {{ number_format($summary['extra_revenue'] ?? 0, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="border rounded p-2">
                                        <div class="fs-8 text-muted">Sisa Tagihan (DP Belum Lunas)</div>
                                        <div class="fw-bold text-warning">Rp {{ number_format($insights['pending_receivable'] ?? 0, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="border rounded p-2">
                                        <div class="fs-8 text-muted">Pengembalian Dana Selesai ({{ $summary['refund_completed_count'] ?? 0 }}x)</div>
                                        <div class="fw-bold text-danger">- Rp {{ number_format($summary['refund_completed_total'] ?? 0, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="border rounded p-2">
                                        <div class="fs-8 text-muted">Menunggu Transfer Refund</div>
                                        <div class="fw-bold text-info">Rp {{ number_format($summary['refund_pending_total'] ?? 0, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="border rounded p-2 bg-light">
                                        <div class="fs-8 text-muted">Pembayaran Masuk (Tgl Bayar)</div>
                                        <div class="fw-bold text-dark">Rp {{ number_format($summary['cash_inflow_total'] ?? 0, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="border rounded p-2 bg-light">
                                        <div class="fs-8 text-muted">Kas Bersih Diterima (Masuk &minus; Refund)</div>
                                        <div class="fw-bold text-success">Rp {{ number_format($summary['net_cash_total'] ?? 0, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <div class="card card-border mb-0 h-100">
                        <div class="card-header"><h6 class="mb-0">Kanal Pemesanan, Pembatalan &amp; Kepuasan</h6></div>
                        <div class="card-body">
                            <div class="row g-2 fs-7 mb-3">
                                <div class="col-6">
                                    <div class="border rounded p-2">
                                        <div class="fs-8 text-muted">Booking Online ({{ $insights['channels']['online']['share_pct'] ?? 0 }}%)</div>
                                        <div class="fw-bold text-primary">{{ $insights['channels']['online']['count'] ?? 0 }} transaksi</div>
                                        <div class="fs-8 text-muted">Rp {{ number_format($insights['channels']['online']['revenue'] ?? 0, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="border rounded p-2">
                                        <div class="fs-8 text-muted">Walk-in Resepsionis ({{ $insights['channels']['walk_in']['share_pct'] ?? 0 }}%)</div>
                                        <div class="fw-bold text-success">{{ $insights['channels']['walk_in']['count'] ?? 0 }} transaksi</div>
                                        <div class="fs-8 text-muted">Rp {{ number_format($insights['channels']['walk_in']['revenue'] ?? 0, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="border rounded p-2">
                                        <div class="fs-8 text-muted">Tingkat Pembatalan</div>
                                        <div class="fw-bold text-dark">
                                            {{ $insights['cancellations']['rate_pct'] ?? 0 }}%
                                            <span class="fw-normal fs-8 text-muted">({{ $insights['cancellations']['count'] ?? 0 }} batal)</span>
                                        </div>
                                        <div class="fs-8 text-muted">{{ $insights['cancellations']['refund_eligible'] ?? 0 }} memenuhi refund</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="border rounded p-2">
                                        <div class="fs-8 text-muted">Indeks Kepuasan Tamu</div>
                                        <div class="fw-bold text-dark">
                                            {{ number_format($insights['reviews']['average'] ?? 0, 1) }} / 5.0
                                        </div>
                                        <div class="fs-8 text-muted">{{ $insights['reviews']['total'] ?? 0 }} ulasan terpublikasi</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-border mb-3">
                <div class="card-header card-header-action">
                    <div>
                        <h6 class="mb-0">Pendapatan &amp; Okupansi Harian</h6>
                        <span class="fs-8 text-muted">
                            Periode {{ $from->translatedFormat('d M Y') }} &ndash; {{ $to->translatedFormat('d M Y') }}
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <div id="reportChart"></div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-12 col-xl-6">
                    <div class="card card-border mb-0 h-100">
                        <div class="card-header"><h6 class="mb-0">Rincian Harian</h6></div>
                        <div class="card-body p-0">
                            <div class="table-responsive" style="max-height:420px">
                                <table class="table table-sm table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Tanggal</th>
                                            <th class="text-end">Pendapatan</th>
                                            <th class="text-center">Reservasi</th>
                                            <th class="text-center">Terjual</th>
                                            <th class="text-end">Okupansi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($occupancy['days'] as $index => $day)
                                            <tr>
                                                <td class="fs-7">{{ $daily[$index]['label'] ?? $day['label'] }}</td>
                                                <td class="text-end fs-7 fw-medium">
                                                    Rp {{ number_format($daily[$index]['revenue'] ?? 0, 0, ',', '.') }}
                                                </td>
                                                <td class="text-center">{{ $daily[$index]['bookings'] ?? 0 }}</td>
                                                <td class="text-center">{{ $day['sold'] }}/{{ $day['available'] }}</td>
                                                <td class="text-end">{{ number_format($day['rate'], 1, ',', '.') }}%</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-xl-6">
                    <div class="card card-border mb-0 h-100">
                        <div class="card-header"><h6 class="mb-0">Performa per Tipe Kamar (ADR &amp; Kontribusi)</h6></div>
                        <div class="card-body p-0">
                            <div class="table-responsive" style="max-height:420px">
                                <table class="table table-sm table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Tipe Kamar</th>
                                            <th class="text-end">Pendapatan</th>
                                            <th class="text-end">ADR / Malam</th>
                                            <th class="text-center">Malam</th>
                                            <th class="text-end">Porsi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($byRoomType as $row)
                                            <tr>
                                                <td class="fs-7 fw-medium text-dark">{{ $row['room_type'] }}</td>
                                                <td class="text-end fs-7 fw-medium">
                                                    Rp {{ number_format($row['revenue'], 0, ',', '.') }}
                                                </td>
                                                <td class="text-end fs-7 text-muted">
                                                    Rp {{ number_format($row['adr'] ?? 0, 0, ',', '.') }}
                                                </td>
                                                <td class="text-center">{{ $row['room_nights'] }}</td>
                                                <td class="text-end fs-7">
                                                    <span class="badge badge-soft-primary">{{ $row['share_pct'] ?? 0 }}%</span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-4">
                                                    Belum ada pendapatan pada rentang ini.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                @if (! empty($insights['top_addons']))
                    <div class="col-12">
                        <div class="card card-border mb-0">
                            <div class="card-header"><h6 class="mb-0">Layanan Tambahan (Add-on) Terlaris</h6></div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Nama Layanan</th>
                                                <th class="text-center">Jumlah Terjual</th>
                                                <th class="text-end">Total Pendapatan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($insights['top_addons'] as $addonRow)
                                                <tr>
                                                    <td class="fw-medium text-dark">{{ $addonRow['name'] }}</td>
                                                    <td class="text-center">{{ $addonRow['quantity'] }}</td>
                                                    <td class="text-end fw-medium">
                                                        Rp {{ number_format($addonRow['revenue'], 0, ',', '.') }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('admin/vendors/apexcharts/dist/apexcharts.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var el = document.querySelector('#reportChart');
            if (!el || typeof ApexCharts === 'undefined') return;

            new ApexCharts(el, {
                chart: { type: 'line', height: 320, toolbar: { show: false }, fontFamily: 'inherit' },
                series: [
                    { name: 'Pendapatan', type: 'column', data: @json($revenueValues) },
                    { name: 'Okupansi (%)', type: 'line', data: @json($occupancyValues) },
                ],
                xaxis: { categories: @json($revenueLabels), labels: { rotate: -45 } },
                colors: ['#007D88', '#25cba1'],
                dataLabels: { enabled: false },
                stroke: { width: [0, 2.5], curve: 'smooth' },
                plotOptions: { bar: { columnWidth: '55%', borderRadius: 4 } },
                grid: { borderColor: '#eaecef', strokeDashArray: 4 },
                yaxis: [
                    {
                        title: { text: 'Pendapatan' },
                        labels: { formatter: function (v) { return 'Rp ' + Number(v).toLocaleString('id-ID'); } },
                    },
                    {
                        opposite: true,
                        min: 0,
                        max: 100,
                        title: { text: 'Okupansi' },
                        labels: { formatter: function (v) { return v + '%'; } },
                    },
                ],
                tooltip: { shared: true, intersect: false },
            }).render();
        });
    </script>
@endpush
