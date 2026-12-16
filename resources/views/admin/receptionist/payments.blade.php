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
                                        $latestReschedule = $payment->booking?->reschedules?->sortByDesc('id')->first();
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
                                                    Tagihan akhir: Rp {{ number_format((float) $payment->booking->total_amount, 0, ',', '.') }}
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
