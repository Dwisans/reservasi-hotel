<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan {{ $from->format('d/m/Y') }} - {{ $to->format('d/m/Y') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #222; font-size: 11px; margin: 0; }
        .wrap { padding: 28px 32px; }
        .brand { font-size: 20px; font-weight: bold; color: #0d6efd; margin: 0; }
        .muted { color: #777; }
        .header { border-bottom: 2px solid #0d6efd; padding-bottom: 10px; margin-bottom: 16px; }
        .header table td { border: 0; padding: 0; }
        .right { text-align: right; }
        h3 { font-size: 13px; margin: 18px 0 6px; color: #0d6efd; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 6px 8px; }
        thead th { background: #f5f7fb; text-align: left; border-bottom: 1px solid #ccc; }
        tbody td { border-bottom: 1px solid #eee; }
        tbody tr:nth-child(even) td { background: #fafafa; }
        .summary td { border: 1px solid #ddd; }
        .summary td.label { background: #f5f7fb; color: #555; width: 45%; }
        .summary td.value { font-weight: bold; }
        .note { background: #f8f9fa; border-left: 4px solid #0d6efd; padding: 8px 10px; margin-top: 16px; color: #555; }
        .footer { margin-top: 18px; font-size: 9px; color: #999; text-align: right; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="header">
        <table>
            <tr>
                <td>
                    <p class="brand">The Manuk</p>
                    <span class="muted">Laporan Pendapatan &amp; Okupansi</span>
                </td>
                <td class="right">
                    <div class="muted">Periode</div>
                    <strong>{{ $from->translatedFormat('d F Y') }} &ndash; {{ $to->translatedFormat('d F Y') }}</strong>
                    <div class="muted">Tipe kamar: {{ $report['room_type'] ?? 'Semua tipe' }}</div>
                </td>
            </tr>
        </table>
    </div>

    <h3>Ringkasan Kinerja Bisnis</h3>
    <table class="summary">
        <tr>
            <td class="label">Total Pendapatan</td>
            <td class="value">Rp {{ number_format($report['summary']['revenue'], 0, ',', '.') }}</td>
            <td class="label">Jumlah Reservasi</td>
            <td class="value">{{ $report['summary']['bookings'] }}</td>
        </tr>
        <tr>
            <td class="label">ADR (Rata-rata Tarif/Malam)</td>
            <td class="value">Rp {{ number_format($report['summary']['adr'] ?? 0, 0, ',', '.') }}</td>
            <td class="label">RevPAR (Per Unit Tersedia)</td>
            <td class="value">Rp {{ number_format($report['summary']['revpar'] ?? 0, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="label">Okupansi Rata-rata</td>
            <td class="value">{{ number_format($report['summary']['occupancy'], 2, ',', '.') }}%</td>
            <td class="label">Rata-rata Menginap</td>
            <td class="value">{{ number_format($report['summary']['avg_nights'], 1, ',', '.') }} malam</td>
        </tr>
        <tr>
            <td class="label">Sewa Kamar / Add-on</td>
            <td class="value">Rp {{ number_format($report['summary']['room_revenue'] ?? 0, 0, ',', '.') }} / Rp {{ number_format($report['summary']['addon_revenue'] ?? 0, 0, ',', '.') }}</td>
            <td class="label">Online / Walk-in</td>
            <td class="value">{{ $report['insights']['channels']['online']['count'] ?? 0 }} / {{ $report['insights']['channels']['walk_in']['count'] ?? 0 }} transaksi</td>
        </tr>
        <tr>
            <td class="label">Kamar-malam Terjual / Tersedia</td>
            <td class="value">{{ $report['occupancy']['sold_nights'] }} / {{ $report['occupancy']['available_nights'] }}</td>
            <td class="label">Tingkat Pembatalan</td>
            <td class="value">{{ $report['insights']['cancellations']['rate_pct'] ?? 0 }}% ({{ $report['insights']['cancellations']['count'] ?? 0 }} batal)</td>
        </tr>
        <tr>
            <td class="label">Pengembalian Dana Selesai ({{ $report['summary']['refund_completed_count'] ?? 0 }}x)</td>
            <td class="value">Rp {{ number_format($report['summary']['refund_completed_total'] ?? 0, 0, ',', '.') }}</td>
            <td class="label">Menunggu Transfer Refund</td>
            <td class="value">Rp {{ number_format($report['summary']['refund_pending_total'] ?? 0, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="label">Pembayaran Masuk (Tgl Bayar)</td>
            <td class="value">Rp {{ number_format($report['summary']['cash_inflow_total'] ?? 0, 0, ',', '.') }}</td>
            <td class="label">Kas Bersih Diterima (Masuk - Refund)</td>
            <td class="value">Rp {{ number_format($report['summary']['net_cash_total'] ?? 0, 0, ',', '.') }}</td>
        </tr>
    </table>

    <h3>Pendapatan Harian</h3>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th class="right">Pendapatan (Rp)</th>
                <th class="right">Reservasi</th>
                <th class="right">Kamar Terjual</th>
                <th class="right">Okupansi (%)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($report['occupancy']['days'] as $index => $day)
                <tr>
                    <td>{{ $day['label'] }}</td>
                    <td class="right">{{ number_format($report['daily'][$index]['revenue'] ?? 0, 0, ',', '.') }}</td>
                    <td class="right">{{ $report['daily'][$index]['bookings'] ?? 0 }}</td>
                    <td class="right">{{ $day['sold'] }}/{{ $day['available'] }}</td>
                    <td class="right">{{ number_format($day['rate'], 1, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3>Pendapatan per Tipe Kamar</h3>
    <table>
        <thead>
            <tr>
                <th>Tipe Kamar</th>
                <th class="right">Pendapatan (Rp)</th>
                <th class="right">ADR (Rp)</th>
                <th class="right">Kamar-malam</th>
                <th class="right">Kontribusi</th>
                <th class="right">Reservasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['by_room_type'] as $row)
                <tr>
                    <td>{{ $row['room_type'] }}</td>
                    <td class="right">{{ number_format($row['revenue'], 0, ',', '.') }}</td>
                    <td class="right">{{ number_format($row['adr'] ?? 0, 0, ',', '.') }}</td>
                    <td class="right">{{ $row['room_nights'] }}</td>
                    <td class="right">{{ $row['share_pct'] ?? 0 }}%</td>
                    <td class="right">{{ $row['bookings'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="muted">Belum ada pendapatan pada rentang ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="note">
        Pendapatan dihitung dari total booking berstatus confirmed, checked-in, dan checked-out
        berdasarkan tanggal check-in. Okupansi = kamar terjual / kamar tersedia &times; 100,
        dirata-rata pada rentang laporan.
    </div>

    <div class="footer">
        Dicetak {{ now()->translatedFormat('d F Y H:i') }} WIB &middot; The Manuk
    </div>
</div>
</body>
</html>
