@extends('admin.layouts.app')

@section('title', 'Laporan & Analitik — Hotel Nusantara')

@section('content')
    @php
        $exportQuery = array_filter(request()->only(['from', 'to', 'room_type_id']));
        $revenueValues = array_map(fn ($row) => (float) $row['revenue'], $daily);
        $revenueLabels = array_map(fn ($row) => $row['label'], $daily);
        $occupancyValues = array_map(fn ($row) => (float) $row['rate'], $occupancy['days']);
    @endphp

    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">Laporan &amp; Analitik</h1>
                    <p class="mb-0">Pendapatan, okupansi, dan performa tipe kamar pada rentang tanggal terpilih.</p>
                </div>
                <div class="d-flex gap-2">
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
                    <form action="{{ route('admin.reports.index') }}" method="GET" class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label fs-7" for="from">Dari tanggal</label>
                            <input type="date" class="form-control form-control-sm" id="from" name="from"
                                value="{{ $from->toDateString() }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fs-7" for="to">Sampai tanggal</label>
                            <input type="date" class="form-control form-control-sm" id="to" name="to"
                                value="{{ $to->toDateString() }}">
                        </div>
                        <div class="col-md-3">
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
                        <div class="col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm flex-fill">Terapkan</button>
                            <a href="{{ route('admin.reports.index') }}" class="btn btn-light btn-sm">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-xxl-3 col-md-6">
                    <div class="card card-border h-100 mb-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="fs-7 text-muted fw-medium d-block">Total Pendapatan</span>
                                    <div class="fs-3 fw-bold text-dark mt-2">
                                        Rp {{ number_format($summary['revenue'], 0, ',', '.') }}
                                    </div>
                                    <div class="fs-8 text-muted mt-1">Booking confirmed/checked-in/out</div>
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
                <div class="col-xxl-3 col-md-6">
                    <div class="card card-border h-100 mb-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="fs-7 text-muted fw-medium d-block">Jumlah Reservasi</span>
                                    <div class="fs-3 fw-bold text-dark mt-2">{{ $summary['bookings'] }}</div>
                                    <div class="fs-8 text-muted mt-1">{{ $summary['room_nights'] }} kamar-malam terjual</div>
                                </div>
                                <div class="avatar avatar-icon avatar-sm avatar-soft-primary avatar-rounded">
                                    <span class="initial-wrap">
                                        <span class="feather-icon"><i data-feather="file-text"></i></span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xxl-3 col-md-6">
                    <div class="card card-border h-100 mb-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="fs-7 text-muted fw-medium d-block">Okupansi Rata-rata</span>
                                    <div class="fs-3 fw-bold text-dark mt-2">
                                        {{ number_format($summary['occupancy'], 2, ',', '.') }}%
                                    </div>
                                    <div class="fs-8 text-muted mt-1">
                                        {{ $occupancy['sold_nights'] }} / {{ $occupancy['available_nights'] }} kamar-malam
                                    </div>
                                </div>
                                <div class="avatar avatar-icon avatar-sm avatar-soft-info avatar-rounded">
                                    <span class="initial-wrap">
                                        <span class="feather-icon"><i data-feather="pie-chart"></i></span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xxl-3 col-md-6">
                    <div class="card card-border h-100 mb-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="fs-7 text-muted fw-medium d-block">Rata-rata Menginap</span>
                                    <div class="fs-3 fw-bold text-dark mt-2">
                                        {{ number_format($summary['avg_nights'], 1, ',', '.') }} malam
                                    </div>
                                    <div class="fs-8 text-muted mt-1">Per reservasi</div>
                                </div>
                                <div class="avatar avatar-icon avatar-sm avatar-soft-secondary avatar-rounded">
                                    <span class="initial-wrap">
                                        <span class="feather-icon"><i data-feather="moon"></i></span>
                                    </span>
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
                <div class="col-xl-7">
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

                <div class="col-xl-5">
                    <div class="card card-border mb-0 h-100">
                        <div class="card-header"><h6 class="mb-0">Pendapatan per Tipe Kamar</h6></div>
                        <div class="card-body p-0">
                            <div class="table-responsive" style="max-height:420px">
                                <table class="table table-sm table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Tipe Kamar</th>
                                            <th class="text-end">Pendapatan</th>
                                            <th class="text-center">Kamar-malam</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($byRoomType as $row)
                                            <tr>
                                                <td class="fs-7 fw-medium text-dark">{{ $row['room_type'] }}</td>
                                                <td class="text-end fs-7 fw-medium">
                                                    Rp {{ number_format($row['revenue'], 0, ',', '.') }}
                                                </td>
                                                <td class="text-center">{{ $row['room_nights'] }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3" class="text-center text-muted py-4">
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
            </div>
        </div>
    </div>
@endsection

@push('scripts')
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
