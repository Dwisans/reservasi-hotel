@extends('admin.layouts.app')

@section('title', 'Laporan Keuangan — The Manuk')

@section('content')
    @php
        $exportQuery = array_filter(request()->only(['from', 'to', 'room_type_id']));
        $todayStr = now()->toDateString();
        $lastMonth = now()->subMonthNoOverflow();
        $presets = [
            'Hari Ini' => ['from' => $todayStr, 'to' => $todayStr],
            '7 Hari' => ['from' => now()->subDays(6)->toDateString(), 'to' => $todayStr],
            'Bulan Ini (s/d Hari Ini)' => ['from' => now()->startOfMonth()->toDateString(), 'to' => $todayStr],
            'Bulan Ini (Penuh)' => ['from' => now()->startOfMonth()->toDateString(), 'to' => now()->endOfMonth()->toDateString()],
            'Bulan Lalu' => ['from' => $lastMonth->copy()->startOfMonth()->toDateString(), 'to' => $lastMonth->copy()->endOfMonth()->toDateString()],
        ];
        $netProfit = (float) ($summary['net_cash_total'] ?? 0);
    @endphp

    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">Laporan Keuangan &amp; Terlaris</h1>
                    <p class="mb-0">Ringkasan nota arus uang, keuntungan bersih, serta kamar dan layanan tambahan terlaris.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.reports.export.excel', $exportQuery) }}"
                        class="btn btn-outline-light text-dark btn-sm d-inline-flex align-items-center gap-1">
                        <i class="bi bi-file-earmark-spreadsheet text-primary"></i>
                        <span>Ekspor Excel (.xlsx)</span>
                    </a>
                    <a href="{{ route('admin.reports.export.pdf', $exportQuery) }}"
                        class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
                        <i class="bi bi-file-earmark-pdf"></i>
                        <span>Ekspor PDF (.pdf)</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="hk-pg-body">
            {{-- Filter Periode --}}
            <div class="card card-border mb-3">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                        <span class="fs-7 text-muted fw-medium">Periode Cepat:</span>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($presets as $presetLabel => $presetDates)
                                @php
                                    $isActivePreset = $from->toDateString() === $presetDates['from'] && $to->toDateString() === $presetDates['to'];
                                @endphp
                                <a href="{{ route('admin.reports.index', array_filter(['from' => $presetDates['from'], 'to' => $presetDates['to'], 'room_type_id' => $roomTypeId, 'rank_by' => $rankBy])) }}"
                                    class="btn btn-xs {{ $isActivePreset ? 'btn-primary' : 'btn-outline-light text-dark' }}">
                                    {{ $presetLabel }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                    <form action="{{ route('admin.reports.index') }}" method="GET" class="row g-3 align-items-end">
                        <input type="hidden" name="rank_by" value="{{ $rankBy }}">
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

            {{-- Nota Keuangan & Ringkasan Kanal --}}
            <div class="row g-3 mb-3">
                <div class="col-12 col-lg-7">
                    <div class="card card-border mb-0 h-100">
                        <div class="card-header card-header-action">
                            <div>
                                <h6 class="mb-0">Nota Keuangan Periode</h6>
                                <span class="fs-8 text-muted">
                                    {{ $from->translatedFormat('d M Y') }} &ndash; {{ $to->translatedFormat('d M Y') }}
                                </span>
                            </div>
                            <span class="badge badge-soft-primary">Arus Kas</span>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-borderless align-middle mb-0">
                                    <tbody>
                                        <tr class="border-bottom">
                                            <td class="ps-0 py-2">
                                                <div class="fw-medium text-dark">Pembayaran Masuk</div>
                                                <div class="fs-8 text-muted">Transaksi berhasil (Midtrans, walk-in, check-in/out)</div>
                                            </td>
                                            <td class="pe-0 py-2 text-end fw-bold text-dark fs-6">
                                                + Rp {{ number_format($summary['cash_inflow_total'] ?? 0, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                        <tr class="border-bottom">
                                            <td class="ps-0 py-2">
                                                <div class="fw-medium text-dark">
                                                    Pengembalian Dana Selesai ({{ $summary['refund_completed_count'] ?? 0 }}x)
                                                </div>
                                                <div class="fs-8 text-muted">Refund pembatalan &amp; selisih reschedule yang sudah ditransfer</div>
                                            </td>
                                            <td class="pe-0 py-2 text-end fw-bold text-danger fs-6">
                                                &minus; Rp {{ number_format($summary['refund_completed_total'] ?? 0, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="ps-0 pt-3 pb-1">
                                                <div class="fs-5 fw-bold text-dark">Keuntungan Bersih</div>
                                                <div class="fs-8 text-muted">Total kas diterima dikurangi pengembalian dana selesai</div>
                                            </td>
                                            <td class="pe-0 pt-3 pb-1 text-end">
                                                <div class="fs-3 fw-bold {{ $netProfit >= 0 ? 'text-success' : 'text-danger' }}">
                                                    Rp {{ number_format($netProfit, 0, ',', '.') }}
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="border-top border-dashed mt-3 pt-3">
                                <div class="fs-8 text-muted fw-medium text-uppercase mb-2">
                                    Rincian Tagihan Reservasi Periode ({{ $summary['bookings'] }} reservasi)
                                </div>
                                <div class="d-flex flex-wrap gap-3 fs-8 text-muted">
                                    <span>Kamar: <strong class="text-dark">Rp {{ number_format($summary['room_revenue'] ?? 0, 0, ',', '.') }}</strong></span>
                                    <span>Add-on: <strong class="text-dark">Rp {{ number_format($summary['addon_revenue'] ?? 0, 0, ',', '.') }}</strong></span>
                                    <span>Pajak: <strong class="text-dark">Rp {{ number_format($summary['tax_revenue'] ?? 0, 0, ',', '.') }}</strong></span>
                                    @if (($summary['discount_total'] ?? 0) > 0)
                                        <span>Diskon: <strong class="text-danger">&minus;Rp {{ number_format($summary['discount_total'], 0, ',', '.') }}</strong></span>
                                    @endif
                                    @if (($summary['extra_revenue'] ?? 0) > 0)
                                        <span>Tambahan Check-out: <strong class="text-dark">Rp {{ number_format($summary['extra_revenue'], 0, ',', '.') }}</strong></span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-5">
                    <div class="card card-border mb-0 h-100">
                        <div class="card-header"><h6 class="mb-0">Ringkasan Tagihan &amp; Kanal</h6></div>
                        <div class="card-body d-flex flex-column justify-content-between gap-3">
                            <div class="row g-2">
                                <div class="col-6">
                                    <div class="border rounded p-3 h-100">
                                        <div class="fs-8 text-muted">Sisa Tagihan DP</div>
                                        <div class="fs-5 fw-bold text-warning mt-1">
                                            Rp {{ number_format($insights['pending_receivable'] ?? 0, 0, ',', '.') }}
                                        </div>
                                        <div class="fs-8 text-muted">Belum lunas di Front Desk</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="border rounded p-3 h-100">
                                        <div class="fs-8 text-muted">Menunggu Refund</div>
                                        <div class="fs-5 fw-bold text-indigo mt-1">
                                            Rp {{ number_format($summary['refund_pending_total'] ?? 0, 0, ',', '.') }}
                                        </div>
                                        <div class="fs-8 text-muted">Perlu transfer resepsionis</div>
                                    </div>
                                </div>
                            </div>

                            <div class="border rounded p-3">
                                <div class="fs-8 text-muted fw-medium mb-2">Kanal Pemesanan</div>
                                <div class="d-flex justify-content-between align-items-center mb-2 fs-7">
                                    <span>
                                        <span class="badge badge-soft-primary me-1">Online</span>
                                        {{ $insights['channels']['online']['count'] ?? 0 }} reservasi
                                        ({{ $insights['channels']['online']['share_pct'] ?? 0 }}%)
                                    </span>
                                    <strong class="text-dark">
                                        Rp {{ number_format($insights['channels']['online']['revenue'] ?? 0, 0, ',', '.') }}
                                    </strong>
                                </div>
                                <div class="d-flex justify-content-between align-items-center fs-7">
                                    <span>
                                        <span class="badge badge-soft-success me-1">Walk-in</span>
                                        {{ $insights['channels']['walk_in']['count'] ?? 0 }} reservasi
                                        ({{ $insights['channels']['walk_in']['share_pct'] ?? 0 }}%)
                                    </span>
                                    <strong class="text-dark">
                                        Rp {{ number_format($insights['channels']['walk_in']['revenue'] ?? 0, 0, ',', '.') }}
                                    </strong>
                                </div>
                                @if (($insights['cancellations']['count'] ?? 0) > 0)
                                    <div class="border-top mt-2 pt-2 fs-8 text-muted d-flex justify-content-between">
                                        <span>Pembatalan pada periode</span>
                                        <span>{{ $insights['cancellations']['count'] }} batal ({{ $insights['cancellations']['rate_pct'] ?? 0 }}%)</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Yang Terlaris (Kamar & Add-on) --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h6 class="mb-0 text-dark">Produk Terlaris</h6>
                <div class="btn-group btn-group-sm" role="group" aria-label="Urutan Produk Terlaris">
                    <a href="{{ route('admin.reports.index', array_filter(['from' => $from->toDateString(), 'to' => $to->toDateString(), 'room_type_id' => $roomTypeId, 'rank_by' => 'revenue'])) }}"
                        class="btn {{ $rankBy === 'revenue' ? 'btn-primary' : 'btn-outline-light text-dark' }}">
                        Pendapatan Tertinggi
                    </a>
                    <a href="{{ route('admin.reports.index', array_filter(['from' => $from->toDateString(), 'to' => $to->toDateString(), 'room_type_id' => $roomTypeId, 'rank_by' => 'orders'])) }}"
                        class="btn {{ $rankBy === 'orders' ? 'btn-primary' : 'btn-outline-light text-dark' }}">
                        Paling Sering Dipesan
                    </a>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-12 col-xl-6">
                    <div class="card card-border mb-0 h-100">
                        <div class="card-header card-header-action">
                            <h6 class="mb-0">Tipe Kamar Terlaris</h6>
                            <span class="badge {{ $rankBy === 'orders' ? 'badge-soft-indigo' : 'badge-soft-success' }}">
                                {{ $rankBy === 'orders' ? 'Urut Jumlah Pesanan' : 'Urut Pendapatan' }}
                            </span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Tipe Kamar</th>
                                            <th class="text-center">Pesanan</th>
                                            <th class="text-center">Malam</th>
                                            <th class="text-center">Porsi</th>
                                            <th class="text-end">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($byRoomType as $row)
                                            @php
                                                $portion = $rankBy === 'orders'
                                                    ? ($row['order_share_pct'] ?? 0)
                                                    : ($row['share_pct'] ?? 0);
                                            @endphp
                                            <tr>
                                                <td class="fw-medium text-dark">
                                                    @if ($loop->first)
                                                        <span class="badge badge-soft-warning me-1">#1</span>
                                                    @endif
                                                    {{ $row['room_type'] }}
                                                </td>
                                                <td class="text-center fw-medium">{{ $row['bookings'] ?? 0 }}x</td>
                                                <td class="text-center text-muted">{{ $row['room_nights'] }} mlm</td>
                                                <td class="text-center">
                                                    <span class="badge badge-soft-primary">{{ $portion }}%</span>
                                                </td>
                                                <td class="text-end fw-bold text-dark">
                                                    Rp {{ number_format($row['revenue'], 0, ',', '.') }}
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-4">
                                                    Belum ada kamar terjual pada rentang ini.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-xl-6">
                    <div class="card card-border mb-0 h-100">
                        <div class="card-header card-header-action">
                            <h6 class="mb-0">Layanan Tambahan (Add-on) Terlaris</h6>
                            <span class="badge {{ $rankBy === 'orders' ? 'badge-soft-indigo' : 'badge-soft-success' }}">
                                {{ $rankBy === 'orders' ? 'Urut Jumlah Terjual' : 'Urut Pendapatan' }}
                            </span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Nama Layanan</th>
                                            <th class="text-center">Terjual</th>
                                            <th class="text-end">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($insights['top_addons'] ?? [] as $addonRow)
                                            <tr>
                                                <td class="fw-medium text-dark">
                                                    @if ($loop->first)
                                                        <span class="badge badge-soft-warning me-1">#1</span>
                                                    @endif
                                                    {{ $addonRow['name'] }}
                                                </td>
                                                <td class="text-center">{{ $addonRow['quantity'] }}x</td>
                                                <td class="text-end fw-bold text-dark">
                                                    Rp {{ number_format($addonRow['revenue'], 0, ',', '.') }}
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3" class="text-center text-muted py-4">
                                                    Belum ada layanan tambahan terjual pada rentang ini.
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
