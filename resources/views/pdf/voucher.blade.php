<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>E-Voucher {{ $booking->booking_code }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #222; font-size: 12px; margin: 0; }
        .wrap { padding: 32px; }
        .brand { font-size: 20px; font-weight: bold; color: #0d6efd; margin: 0; }
        .muted { color: #777; }
        .header { border-bottom: 2px solid #0d6efd; padding-bottom: 12px; margin-bottom: 20px; }
        .code { font-size: 18px; font-weight: bold; letter-spacing: 1px; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 8px 10px; vertical-align: top; }
        .box { border: 1px solid #ddd; border-radius: 6px; margin-bottom: 16px; }
        .box th { background: #f5f7fb; text-align: left; }
        .right { text-align: right; }
        .total { font-size: 15px; font-weight: bold; color: #0d6efd; }
        .note { background: #f8f9fa; border-left: 4px solid #0d6efd; padding: 10px 12px; margin-top: 18px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 10px; background: #d1e7dd; color: #0f5132; font-weight: bold; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="header">
        <p class="brand">Hotel Nusantara</p>
        <span class="muted">E-Voucher Reservasi</span>
    </div>

    <table>
        <tr>
            <td>
                <div class="muted">Kode Booking</div>
                <div class="code">{{ $booking->booking_code }}</div>
            </td>
            <td class="right">
                <span class="badge">{{ strtoupper($booking->status) }}</span>
            </td>
        </tr>
    </table>

    <table class="box">
        <tr>
            <th colspan="2">Data Tamu</th>
        </tr>
        <tr>
            <td>Nama</td>
            <td>{{ $booking->customer_name }}</td>
        </tr>
        <tr>
            <td>Email</td>
            <td>{{ $booking->customer_email }}</td>
        </tr>
        <tr>
            <td>Telepon</td>
            <td>{{ $booking->customer_phone }}</td>
        </tr>
    </table>

    @php($detail = $booking->details->first())
    <table class="box">
        <tr>
            <th colspan="2">Detail Menginap</th>
        </tr>
        <tr>
            <td>Tipe kamar</td>
            <td>{{ $detail?->roomType?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td>Check-in</td>
            <td>{{ $booking->check_in_date->translatedFormat('d F Y') }} (mulai 14.00)</td>
        </tr>
        <tr>
            <td>Check-out</td>
            <td>{{ $booking->check_out_date->translatedFormat('d F Y') }} (maks. 12.00)</td>
        </tr>
        <tr>
            <td>Jumlah malam</td>
            <td>{{ $booking->total_nights }} malam</td>
        </tr>
        <tr>
            <td>Jumlah kamar</td>
            <td>{{ (int) ($detail?->quantity ?? 1) }} kamar</td>
        </tr>
        <tr>
            <td>Tamu</td>
            <td>{{ $booking->adults }} dewasa, {{ $booking->children }} anak</td>
        </tr>
    </table>

    @if ($booking->addons->isNotEmpty())
        <table class="box">
            <tr>
                <th>Layanan Tambahan</th>
                <th class="right">Jumlah</th>
            </tr>
            @foreach ($booking->addons as $line)
                <tr>
                    <td>{{ $line->addon?->name ?? 'Add-on' }}</td>
                    <td class="right">{{ $line->quantity }}×</td>
                </tr>
            @endforeach
        </table>
    @endif

    <table class="box">
        <tr>
            <td>Total pembayaran</td>
            <td class="right total">Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Status pembayaran</td>
            <td class="right">{{ strtoupper($booking->payment_status) }}</td>
        </tr>
    </table>

    <div class="note">
        Tunjukkan E-Voucher ini (cetak atau digital) beserta identitas diri saat check-in.
        Reschedule maksimal 1 kali dan paling lambat H-3 sebelum check-in.
        Pembatalan di atas H-3 berhak atas refund sesuai kebijakan hotel.
    </div>
</div>
</body>
</html>
