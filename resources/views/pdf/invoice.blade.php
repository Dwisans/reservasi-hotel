<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $booking->booking_code }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #222; font-size: 12px; margin: 0; }
        .wrap { padding: 32px; }
        .brand { font-size: 20px; font-weight: bold; color: #0d6efd; margin: 0; }
        .muted { color: #777; }
        .header { border-bottom: 2px solid #0d6efd; padding-bottom: 12px; margin-bottom: 20px; }
        .code { font-size: 18px; font-weight: bold; letter-spacing: 1px; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 7px 10px; vertical-align: top; }
        .items th { background: #f5f7fb; text-align: left; border-bottom: 1px solid #ddd; }
        .items td, .items th { border-bottom: 1px solid #eee; }
        .right { text-align: right; }
        .summary td { padding: 4px 10px; }
        .grand td { font-size: 15px; font-weight: bold; color: #0d6efd; border-top: 2px solid #0d6efd; padding-top: 10px; }
        .meta td { padding: 3px 10px 3px 0; }
        .note { background: #f8f9fa; border-left: 4px solid #0d6efd; padding: 10px 12px; margin-top: 18px; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="header">
        <table>
            <tr>
                <td>
                    <p class="brand">The Manuk</p>
                    <span class="muted">Jl. Manuk Raya No. 88, Jakarta Pusat · (021) 550-8899</span>
                </td>
                <td class="right">
                    <div class="code">INVOICE</div>
                    <span class="muted">{{ $booking->booking_code }}</span>
                </td>
            </tr>
        </table>
    </div>

    <table style="margin-bottom: 18px;">
        <tr>
            <td style="width: 60%;">
                <div class="muted">Ditagihkan kepada</div>
                <strong>{{ $booking->customer_name }}</strong><br>
                {{ $booking->customer_email }}<br>
                {{ $booking->customer_phone }}
            </td>
            <td class="right">
                <table class="meta" style="width: auto; margin-left: auto;">
                    <tr><td class="muted">Tanggal invoice</td><td>{{ now()->translatedFormat('d F Y') }}</td></tr>
                    <tr><td class="muted">Check-in</td><td>{{ $booking->check_in_date->translatedFormat('d M Y') }}</td></tr>
                    <tr><td class="muted">Check-out</td><td>{{ $booking->check_out_date->translatedFormat('d M Y') }}</td></tr>
                    <tr><td class="muted">Status</td><td>{{ strtoupper($booking->status) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    @php($detail = $booking->details->first())
    <table class="items">
        <thead>
            <tr>
                <th>Deskripsi</th>
                <th class="right">Qty</th>
                <th class="right">Harga</th>
                <th class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach (($detail?->price_per_night ?? []) as $night)
                <tr>
                    <td>
                        {{ $detail?->roomType?->name ?? 'Kamar' }} —
                        {{ \Illuminate\Support\Carbon::parse($night['date'])->translatedFormat('d M Y') }}
                        ({{ $night['type'] }})
                    </td>
                    <td class="right">{{ (int) ($detail?->quantity ?? 1) }}</td>
                    <td class="right">Rp {{ number_format((float) $night['price'], 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format((float) $night['price'] * (int) ($detail?->quantity ?? 1), 0, ',', '.') }}</td>
                </tr>
            @endforeach

            @foreach ($booking->addons as $line)
                <tr>
                    <td>{{ $line->addon?->name ?? 'Layanan tambahan' }}</td>
                    <td class="right">{{ $line->quantity }}</td>
                    <td class="right">Rp {{ number_format((float) $line->unit_price, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format((float) $line->total_price, 0, ',', '.') }}</td>
                </tr>
            @endforeach

            @foreach ($booking->extraCharges as $charge)
                <tr>
                    <td>Biaya tambahan: {{ $charge->description }}</td>
                    <td class="right">1</td>
                    <td class="right">Rp {{ number_format((float) $charge->amount, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format((float) $charge->amount, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary" style="margin-top: 14px;">
        <tr>
            <td class="right">Subtotal kamar</td>
            <td class="right" style="width: 160px;">Rp {{ number_format((float) $booking->subtotal, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="right">Layanan tambahan</td>
            <td class="right">Rp {{ number_format((float) $booking->addon_total, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="right">Diskon</td>
            <td class="right">− Rp {{ number_format((float) $booking->discount_amount, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="right">Pajak &amp; service</td>
            <td class="right">Rp {{ number_format((float) $booking->tax_amount, 0, ',', '.') }}</td>
        </tr>
        <tr class="grand">
            <td class="right">Total</td>
            <td class="right">Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="right muted">Skema pembayaran</td>
            <td class="right">{{ $booking->payment_scheme === 'dp_50' ? 'DP 50%' : 'Lunas' }}</td>
        </tr>
        @php($paidAmount = $booking->payment_status === 'unpaid' ? 0.0 : max(0.0, (float) $booking->total_amount - (float) $booking->remaining_amount))
        <tr>
            <td class="right muted">Dibayar</td>
            <td class="right">Rp {{ number_format($paidAmount, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="right muted">Sisa</td>
            <td class="right">Rp {{ number_format((float) $booking->remaining_amount, 0, ',', '.') }}</td>
        </tr>
    </table>

    @if ($booking->payments->isNotEmpty())
        <div class="note">
            <strong>Riwayat pembayaran</strong><br>
            @foreach ($booking->payments as $payment)
                {{ $payment->created_at->translatedFormat('d M Y H:i') }} —
                {{ strtoupper($payment->payment_method) }}
                Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}
                ({{ $payment->status }})<br>
            @endforeach
        </div>
    @endif

    <p class="muted" style="margin-top: 18px;">
        Invoice ini dibuat otomatis oleh sistem reservasi The Manuk.
    </p>
</div>
</body>
</html>
