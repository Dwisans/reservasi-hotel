@extends('admin.layouts.app')

@section('title', 'Transaksi — The Manuk')

@section('content')
    @php
        $filters = [
            '' => 'Semua',
            'pending' => 'Menunggu',
            'success' => 'Berhasil',
            'rejected' => 'Gagal / Ditolak',
        ];
        $methodLabels = [
            'va' => 'Virtual Account', 'qris' => 'QRIS', 'ewallet' => 'E-Wallet',
            'transfer' => 'Transfer Bank', 'cash' => 'Tunai', 'edc' => 'Kartu / EDC',
        ];
    @endphp

    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">Transaksi</h1>
                    <p class="mb-0">Riwayat seluruh transaksi pembayaran tamu (gateway Midtrans, walk-in, check-in, dan check-out).</p>
                </div>
            </div>
        </div>

        <div class="hk-pg-body">
            <div class="card card-border">
                <div class="card-header pb-0 border-bottom-0 overflow-auto">
                    <ul class="nav nav-line nav-light nav-tabs flex-nowrap text-nowrap">
                        @foreach ($filters as $value => $label)
                            <li class="nav-item">
                                <a class="nav-link {{ ($status ?? '') === $value ? 'active' : '' }}"
                                    href="{{ route('staff.payments.index', array_filter(['status' => $value])) }}">
                                    <span class="nav-link-text">{{ $label }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Kode Booking</th>
                                    <th>Tamu</th>
                                    <th>Nominal</th>
                                    <th>Metode</th>
                                    <th>Tipe</th>
                                    <th>Waktu</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($payments as $payment)
                                    @php
                                        $bookingRow = $payment->booking;
                                        $latestReschedule = $bookingRow?->reschedules?->sortByDesc('id')->first();
                                        $rowCancellation = $bookingRow?->cancellation;
                                    @endphp
                                    <tr>
                                        <td class="fs-7 font-monospace text-dark text-nowrap">{{ $payment->booking?->booking_code ?? '-' }}</td>
                                        <td>
                                            <div class="media align-items-center">
                                                <div class="media-head me-2">
                                                    <div class="avatar avatar-xs avatar-soft-primary avatar-rounded">
                                                        <span class="initial-wrap">{{ strtoupper(mb_substr($payment->booking?->customer_name ?? 'T', 0, 1)) }}</span>
                                                    </div>
                                                </div>
                                                <div class="media-body">
                                                    <div class="text-dark fw-medium">{{ $payment->booking?->customer_name ?? '-' }}</div>
                                                    <div class="fs-8 text-muted">{{ $payment->booking?->customer_phone }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-nowrap">
                                            <div class="fw-bold text-dark">Rp {{ number_format($payment->amount, 0, ',', '.') }}</div>
                                            @if ($latestReschedule)
                                                <div class="fs-8 text-muted">
                                                    Tagihan akhir: Rp {{ number_format((float) $bookingRow->total_amount, 0, ',', '.') }}
                                                </div>
                                            @endif
                                            @if ($payment->status === 'success' && $rowCancellation?->refund_status === 'done' && (float) $rowCancellation->refund_amount > 0)
                                                <div class="fs-8 text-danger">
                                                    Refund selesai: &minus;Rp {{ number_format((float) $rowCancellation->refund_amount, 0, ',', '.') }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="fs-7">{{ $methodLabels[$payment->payment_method] ?? $payment->payment_method }}</td>
                                        <td class="fs-7">
                                            <span class="badge {{ $payment->payment_type === 'gateway' ? 'badge-soft-indigo' : 'badge-soft-secondary' }}">
                                                {{ $payment->payment_type === 'gateway' ? 'Gateway' : 'Manual' }}
                                            </span>
                                        </td>
                                        <td class="fs-7 text-muted">{{ $payment->created_at->translatedFormat('d M Y H:i') }}</td>
                                        <td>
                                            <div class="d-flex flex-wrap align-items-center gap-1">
                                                <x-status-badge :status="$payment->status" />
                                                @if ($bookingRow?->status === 'cancelled')
                                                    <x-status-badge status="cancelled" />
                                                @elseif ($bookingRow?->status === 'cancellation_requested')
                                                    <x-status-badge status="cancellation_requested" />
                                                @elseif ($bookingRow?->status === 'no_show')
                                                    <x-status-badge status="no_show" />
                                                @endif

                                                @if ($payment->status === 'success')
                                                    @if ($rowCancellation?->refund_status === 'done' || $bookingRow?->payment_status === 'refunded')
                                                        <x-status-badge status="refunded" />
                                                    @elseif ($rowCancellation?->refund_eligible && $rowCancellation?->refund_status === 'pending')
                                                        <x-status-badge status="refund_pending" />
                                                    @endif
                                                @endif

                                                @if ($latestReschedule)
                                                    @php
                                                        $diff = (float) $latestReschedule->price_difference;
                                                    @endphp
                                                    <span class="badge badge-soft-indigo"
                                                        data-bs-toggle="tooltip"
                                                        title="Jadwal diubah ke {{ $latestReschedule->new_check_in->translatedFormat('d M') }}–{{ $latestReschedule->new_check_out->translatedFormat('d M Y') }} (selisih {{ $diff >= 0 ? '+' : '-' }}Rp {{ number_format(abs($diff), 0, ',', '.') }})">
                                                        Reschedule
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            @if ($payment->payment_type === 'manual' && $payment->status === 'pending')
                                                <button type="button" class="btn btn-sm btn-primary"
                                                    data-bs-toggle="modal" data-bs-target="#pay{{ $payment->id }}">
                                                    Tinjau
                                                </button>
                                            @elseif ($payment->payment_type === 'gateway' && $payment->status === 'pending')
                                                <form action="{{ route('staff.payments.sync', $payment) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-primary">Cek Status</button>
                                                </form>
                                                <button type="button" class="btn btn-sm btn-outline-light text-dark"
                                                    data-bs-toggle="modal" data-bs-target="#pay{{ $payment->id }}">
                                                    Detail
                                                </button>
                                            @else
                                                <button type="button" class="btn btn-sm btn-outline-light text-dark"
                                                    data-bs-toggle="modal" data-bs-target="#pay{{ $payment->id }}">
                                                    Riwayat
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-5">
                                            Belum ada transaksi pada filter ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($payments->hasPages())
                    <div class="card-footer">
                        {{ $payments->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ===== Modal per pembayaran ===== --}}
    @foreach ($payments as $payment)
        @php
            $booking = $payment->booking;
            $extension = $payment->proof_file ? strtolower(pathinfo($payment->proof_file, PATHINFO_EXTENSION)) : null;
            $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true);
        @endphp
        <div class="modal fade" id="pay{{ $payment->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title mb-1">Detail Transaksi</h5>
                            <span class="fs-7 text-muted">
                                <span class="font-monospace">{{ $booking?->booking_code }}</span> · {{ $booking?->customer_name }}
                            </span>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <div class="border rounded p-3 bg-light">
                                    <div class="fs-8 text-muted">Nominal</div>
                                    <div class="fw-bold text-dark">Rp {{ number_format($payment->amount, 0, ',', '.') }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded p-3 bg-light">
                                    <div class="fs-8 text-muted">Metode</div>
                                    <div class="fw-medium text-dark">{{ $methodLabels[$payment->payment_method] ?? $payment->payment_method }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded p-3 bg-light">
                                    <div class="fs-8 text-muted">Status</div>
                                    <x-status-badge :status="$payment->status" />
                                </div>
                            </div>
                        </div>

                        @if ($booking)
                            @php
                                $firstDetail = $booking->details->first();
                                $roomTypeName = $firstDetail?->roomType?->name ?? '-';
                                $roomCount = max(1, (int) $booking->details->sum('quantity'));
                                $roomNumbers = $booking->details->map(fn ($d) => $d->room?->room_number)->filter()->values();
                                $extraChargesTotal = (float) $booking->extraCharges->sum('amount');
                            @endphp
                            <div class="border rounded p-3 mb-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-3 border-bottom">
                                    <div class="fw-bold text-dark fs-7">Detail Pesanan</div>
                                    <div class="d-flex flex-wrap align-items-center gap-1">
                                        <x-status-badge :status="$booking->status" />
                                        <span class="badge badge-soft-secondary">
                                            {{ $booking->payment_scheme === 'dp_50' ? 'DP 50%' : 'Bayar Lunas' }}
                                        </span>
                                    </div>
                                </div>

                                <div class="row g-3 fs-7 mb-3">
                                    <div class="col-md-6">
                                        <div class="fs-8 text-muted">Tipe &amp; Unit Kamar</div>
                                        <div class="fw-medium text-dark">
                                            {{ $roomTypeName }} ({{ $roomCount }} kamar)
                                            @if ($roomNumbers->isNotEmpty())
                                                <span class="badge badge-soft-primary ms-1">Kamar {{ $roomNumbers->implode(', ') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="fs-8 text-muted">Jadwal Menginap</div>
                                        <div class="fw-medium text-dark">
                                            {{ $booking->check_in_date?->translatedFormat('d M Y') ?? '-' }}
                                            &ndash;
                                            {{ $booking->check_out_date?->translatedFormat('d M Y') ?? '-' }}
                                            <span class="text-muted fw-normal">({{ $booking->total_nights }} malam)</span>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="fs-8 text-muted">Pemesan &amp; Kontak</div>
                                        <div class="fw-medium text-dark">{{ $booking->customer_name }}</div>
                                        <div class="fs-8 text-muted">
                                            {{ $booking->customer_email ?: '-' }} &middot; {{ $booking->customer_phone ?: '-' }}
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="fs-8 text-muted">Jumlah Tamu</div>
                                        <div class="fw-medium text-dark">
                                            {{ $booking->adults }} dewasa{{ (int) $booking->children > 0 ? ', ' . $booking->children . ' anak' : '' }}
                                        </div>
                                        @if (filled($booking->notes))
                                            <div class="fs-8 text-muted mt-1">Catatan tamu: {{ $booking->notes }}</div>
                                        @endif
                                    </div>
                                </div>

                                @if ($booking->addons->isNotEmpty())
                                    <div class="border-top pt-2 mb-2 fs-7">
                                        <div class="fs-8 text-muted mb-1">Layanan Tambahan (Add-on)</div>
                                        @foreach ($booking->addons as $ba)
                                            <div class="d-flex justify-content-between">
                                                <span>{{ $ba->addon?->name ?? 'Layanan' }} &times; {{ $ba->quantity }}</span>
                                                <span class="fw-medium">Rp {{ number_format((float) $ba->subtotal, 0, ',', '.') }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                @if ($booking->extraCharges->isNotEmpty())
                                    <div class="border-top pt-2 mb-2 fs-7">
                                        <div class="fs-8 text-muted mb-1">Biaya Tambahan (Check-out / Extra Charge)</div>
                                        @foreach ($booking->extraCharges as $charge)
                                            <div class="d-flex justify-content-between">
                                                <span>{{ $charge->description }}</span>
                                                <span class="fw-medium">Rp {{ number_format((float) $charge->amount, 0, ',', '.') }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="border-top pt-2 fs-7">
                                    <div class="d-flex justify-content-between text-muted">
                                        <span>Subtotal kamar</span>
                                        <span>Rp {{ number_format((float) $booking->subtotal, 0, ',', '.') }}</span>
                                    </div>
                                    @if ((float) $booking->addon_total > 0)
                                        <div class="d-flex justify-content-between text-muted">
                                            <span>Layanan tambahan</span>
                                            <span>Rp {{ number_format((float) $booking->addon_total, 0, ',', '.') }}</span>
                                        </div>
                                    @endif
                                    @if ((float) $booking->discount_amount > 0)
                                        <div class="d-flex justify-content-between text-success">
                                            <span>Diskon voucher</span>
                                            <span>&minus; Rp {{ number_format((float) $booking->discount_amount, 0, ',', '.') }}</span>
                                        </div>
                                    @endif
                                    <div class="d-flex justify-content-between text-muted">
                                        <span>Pajak &amp; layanan</span>
                                        <span>Rp {{ number_format((float) $booking->tax_amount, 0, ',', '.') }}</span>
                                    </div>
                                    @if ($extraChargesTotal > 0)
                                        <div class="d-flex justify-content-between text-muted">
                                            <span>Biaya tambahan check-out</span>
                                            <span>Rp {{ number_format($extraChargesTotal, 0, ',', '.') }}</span>
                                        </div>
                                    @endif
                                    <div class="d-flex justify-content-between fw-bold text-dark border-top mt-2 pt-2">
                                        <span>Total Tagihan Booking</span>
                                        <span>Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between fs-8 mt-1 {{ (float) $booking->remaining_amount > 0 ? 'text-danger fw-medium' : 'text-success fw-medium' }}">
                                        <span>Sisa tagihan</span>
                                        <span>{{ (float) $booking->remaining_amount > 0 ? 'Rp ' . number_format((float) $booking->remaining_amount, 0, ',', '.') : 'Lunas (Rp 0)' }}</span>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if ($booking && ($booking->status === 'cancelled' || $booking->status === 'cancellation_requested' || $booking->cancellation))
                            @php
                                $cancel = $booking->cancellation;
                            @endphp
                            <div class="alert {{ $cancel?->refund_status === 'done' ? 'alert-light border' : 'alert-warning' }} fs-7 mb-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                    <div class="fw-bold text-dark">Keterangan Pembatalan &amp; Pengembalian Dana</div>
                                    <div class="d-flex flex-wrap gap-1">
                                        @if (in_array($booking->status, ['cancelled', 'cancellation_requested'], true))
                                            <x-status-badge :status="$booking->status" />
                                        @endif
                                        @if ($cancel?->refund_status === 'done')
                                            <x-status-badge status="refunded" />
                                        @elseif ($cancel?->refund_eligible && $cancel?->refund_status === 'pending')
                                            <x-status-badge status="refund_pending" />
                                        @endif
                                    </div>
                                </div>
                                @if (filled($cancel?->reason))
                                    <div>Alasan: {{ $cancel->reason }}</div>
                                @endif
                                @if ($cancel?->refund_eligible)
                                    <div class="mt-1">
                                        Nominal refund: <strong>Rp {{ number_format((float) $cancel->refund_amount, 0, ',', '.') }}</strong>
                                        @if (filled($cancel->refund_account_number))
                                            &middot; Tujuan: {{ $cancel->refund_bank }} {{ $cancel->refund_account_number }} (a.n. {{ $cancel->refund_account_name }})
                                        @endif
                                    </div>
                                    @if (filled($cancel->refund_reference))
                                        <div class="mt-1 fs-8 text-muted">No. Referensi Transfer Refund: <strong class="text-dark">{{ $cancel->refund_reference }}</strong></div>
                                    @endif
                                @elseif ($booking->status === 'cancelled')
                                    <div class="mt-1 text-muted">Pembatalan tanpa pengembalian dana (non-refundable / belum memenuhi syarat refund).</div>
                                @endif
                                <div class="mt-1 fs-8 text-muted">
                                    Catatan akuntansi: status transaksi pembayaran masuk tetap <strong>Berhasil</strong> sebagai bukti uang masuk; pengembalian dana dicatat terpisah pada arus kas keluar.
                                </div>
                            </div>
                        @elseif ($booking?->status === 'no_show')
                            <div class="alert alert-light border fs-7 mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="text-dark">Keterangan No-Show</strong>
                                    <x-status-badge status="no_show" />
                                </div>
                                <div class="text-muted">Tamu tidak hadir hingga batas waktu check-in. Pembayaran yang sudah masuk tetap tercatat berhasil (hangus sesuai kebijakan hotel).</div>
                            </div>
                        @endif

                        @if ($booking?->reschedules?->isNotEmpty())
                            @php
                                $lastReschedule = $booking->reschedules->sortByDesc('id')->first();
                                $rescheduleDiff = (float) $lastReschedule->price_difference;
                            @endphp
                            <div class="alert alert-soft-primary border fs-7 mb-3">
                                <div class="fw-bold text-dark mb-1">Keterangan Ganti Jadwal (Reschedule)</div>
                                <div>
                                    Jadwal diubah dari
                                    <strong>{{ $lastReschedule->old_check_in->translatedFormat('d M Y') }} – {{ $lastReschedule->old_check_out->translatedFormat('d M Y') }}</strong>
                                    ke
                                    <strong>{{ $lastReschedule->new_check_in->translatedFormat('d M Y') }} – {{ $lastReschedule->new_check_out->translatedFormat('d M Y') }}</strong>.
                                </div>
                                <div class="mt-1">
                                    Selisih tarif:
                                    <strong>{{ $rescheduleDiff >= 0 ? '+' : '-' }}Rp {{ number_format(abs($rescheduleDiff), 0, ',', '.') }}</strong>
                                    &middot; Tagihan terbaru: <strong>Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}</strong>
                                    @if ($booking->cancellation)
                                        &middot; Refund: <x-status-badge :status="$booking->cancellation->refund_status === 'done' ? 'refunded' : 'refund_pending'" />
                                    @endif
                                </div>
                            </div>
                        @endif

                        @if (filled($payment->notes))
                            <div class="alert alert-light border fs-7">
                                <strong>Catatan:</strong> {{ $payment->notes }}
                                @if (filled($payment->transaction_id) || filled($payment->snap_order_id))
                                    <div class="mt-1 text-muted font-monospace fs-8">
                                        @if (filled($payment->snap_order_id))
                                            Order ID: {{ $payment->snap_order_id }}
                                        @endif
                                        @if (filled($payment->transaction_id))
                                            · Transaksi ID: {{ $payment->transaction_id }}
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if ($payment->proof_file)
                            <div class="border rounded bg-light d-flex align-items-center justify-content-center overflow-hidden"
                                style="min-height:280px">
                                @if ($isImage)
                                    <img src="{{ route('staff.payments.proof', $payment) }}" alt="Bukti pembayaran {{ $booking?->booking_code }}"
                                        class="img-fluid" style="max-height:420px">
                                @else
                                    <iframe src="{{ route('staff.payments.proof', $payment) }}" title="Bukti pembayaran"
                                        style="width:100%;height:420px;border:0"></iframe>
                                @endif
                            </div>

                            <a href="{{ route('staff.payments.proof', $payment) }}" target="_blank"
                                class="fs-7 d-inline-block mt-2">Buka bukti di tab baru &rarr;</a>
                        @elseif ($payment->payment_type === 'gateway')
                            <div class="border rounded p-3 bg-light fs-7 text-muted">
                                Transaksi diproses otomatis melalui payment gateway Midtrans.
                            </div>
                        @else
                            <div class="border rounded p-3 bg-light fs-7 text-muted">
                                Transaksi dicatat langsung di resepsionis (tanpa unggah berkas bukti).
                            </div>
                        @endif

                        @if ($payment->payment_type === 'manual' && $payment->status === 'pending')
                            <hr>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <form action="{{ route('staff.payments.verify', $payment) }}" method="POST"
                                        class="border rounded p-3 h-100">
                                        @csrf
                                        <input type="hidden" name="decision" value="approve">
                                        <label class="form-label fw-medium" for="approve-note{{ $payment->id }}">Catatan persetujuan (opsional)</label>
                                        <textarea class="form-control mb-2" id="approve-note{{ $payment->id }}" name="notes" rows="2"
                                            placeholder="mis. Dana masuk, nomor referensi cocok"></textarea>
                                        <button type="submit" class="btn btn-success w-100">Setujui Pembayaran</button>
                                    </form>
                                </div>
                                <div class="col-md-6">
                                    <form action="{{ route('staff.payments.verify', $payment) }}" method="POST"
                                        class="border rounded p-3 h-100">
                                        @csrf
                                        <input type="hidden" name="decision" value="reject">
                                        <label class="form-label fw-medium" for="reject-note{{ $payment->id }}">Alasan penolakan <span class="text-danger">*</span></label>
                                        <textarea class="form-control mb-2" id="reject-note{{ $payment->id }}" name="notes" rows="2"
                                            placeholder="mis. Nominal tidak sesuai" required></textarea>
                                        <button type="submit" class="btn btn-outline-danger w-100">Tolak Pembayaran</button>
                                    </form>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection
