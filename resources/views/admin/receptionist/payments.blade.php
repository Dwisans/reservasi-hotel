@extends('admin.layouts.app')

@section('content')
    @php
        $filters = [
            '' => 'Semua',
            'pending' => 'Menunggu',
            'success' => 'Disetujui',
            'rejected' => 'Ditolak',
        ];
        $methodLabels = [
            'va' => 'Virtual Account', 'qris' => 'QRIS', 'ewallet' => 'E-Wallet',
            'transfer' => 'Transfer Bank', 'cash' => 'Tunai', 'edc' => 'Kartu / EDC',
        ];
    @endphp

    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end">
                <div>
                    <h1 class="pg-title">Verifikasi Pembayaran Cash/Offline</h1>
                    <p>Pembayaran yang dicatat staf (walk-in, cash di resepsionis). Periksa bukti jika ada, setujui atau tolak.</p>
                </div>
            </div>
        </div>

        <div class="hk-pg-body">
            <div class="card card-border">
                <div class="card-header">
                    <ul class="nav nav-tabs card-header-tabs">
                        @foreach ($filters as $value => $label)
                            <li class="nav-item">
                                <a class="nav-link {{ ($status ?? '') === $value ? 'active' : '' }}"
                                    href="{{ route('staff.payments.index', array_filter(['status' => $value])) }}">
                                    {{ $label }}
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
                                    <th>Diunggah</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($payments as $payment)
                                    <tr>
                                        <td class="fs-7">{{ $payment->booking?->booking_code ?? '-' }}</td>
                                        <td>
                                            <div class="text-dark fw-medium">{{ $payment->booking?->customer_name ?? '-' }}</div>
                                            <div class="fs-8 text-muted">{{ $payment->booking?->customer_phone }}</div>
                                        </td>
                                        <td class="fw-medium">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                        <td class="fs-7">{{ $methodLabels[$payment->payment_method] ?? $payment->payment_method }}</td>
                                        <td class="fs-7">
                                            <span class="badge {{ $payment->payment_type === 'gateway' ? 'bg-info' : 'bg-secondary' }}">
                                                {{ $payment->payment_type === 'gateway' ? 'Gateway' : 'Manual' }}
                                            </span>
                                        </td>
                                        <td class="fs-7">{{ $payment->created_at->translatedFormat('d M Y H:i') }}</td>
                                        <td><x-status-badge :status="$payment->status" /></td>
                                        <td class="text-end">
                                            @if ($payment->payment_type === 'manual' && $payment->status === 'pending')
                                                <button type="button" class="btn btn-sm btn-outline-primary"
                                                    data-bs-toggle="modal" data-bs-target="#pay{{ $payment->id }}">
                                                    Tinjau
                                                </button>
                                            @else
                                                <span class="text-muted fs-7">Riwayat</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted py-5">Tidak ada pembayaran manual pada filter ini.</td></tr>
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
                            <h5 class="modal-title mb-1">Bukti Pembayaran</h5>
                            <span class="fs-7 text-muted">
                                {{ $booking?->booking_code }} · {{ $booking?->customer_name }}
                            </span>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <div class="fs-8 text-muted">Nominal</div>
                                <div class="fw-medium">Rp {{ number_format($payment->amount, 0, ',', '.') }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="fs-8 text-muted">Metode</div>
                                <div class="fw-medium">{{ $methodLabels[$payment->payment_method] ?? $payment->payment_method }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="fs-8 text-muted">Status</div>
                                <x-status-badge :status="$payment->status" />
                            </div>
                        </div>

                        @if (filled($payment->notes))
                            <div class="alert alert-light border fs-7">
                                <strong>Catatan:</strong> {{ $payment->notes }}
                            </div>
                        @endif

                        <div class="border rounded bg-light d-flex align-items-center justify-content-center overflow-hidden"
                            style="min-height:280px">
                            @if (! $payment->proof_file)
                                <span class="text-muted fs-7">Tidak ada bukti yang diunggah.</span>
                            @elseif ($isImage)
                                <img src="{{ route('staff.payments.proof', $payment) }}" alt="Bukti pembayaran {{ $booking?->booking_code }}"
                                    class="img-fluid" style="max-height:420px">
                            @else
                                <iframe src="{{ route('staff.payments.proof', $payment) }}" title="Bukti pembayaran"
                                    style="width:100%;height:420px;border:0"></iframe>
                            @endif
                        </div>

                        @if ($payment->proof_file)
                            <a href="{{ route('staff.payments.proof', $payment) }}" target="_blank"
                                class="fs-7 d-inline-block mt-2">Buka bukti di tab baru &rarr;</a>
                        @endif

                        @if ($payment->payment_type === 'manual' && $payment->status === 'pending')
                            <hr>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <form action="{{ route('staff.payments.verify', $payment) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="decision" value="approve">
                                        <label class="form-label" for="approve-note{{ $payment->id }}">Catatan (opsional)</label>
                                        <textarea class="form-control mb-2" id="approve-note{{ $payment->id }}" name="notes" rows="2"
                                            placeholder="mis. Dana masuk, nomor referensi cocok"></textarea>
                                        <button type="submit" class="btn btn-success w-100">Setujui Pembayaran</button>
                                    </form>
                                </div>
                                <div class="col-md-6">
                                    <form action="{{ route('staff.payments.verify', $payment) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="decision" value="reject">
                                        <label class="form-label" for="reject-note{{ $payment->id }}">Alasan penolakan <span class="text-danger">*</span></label>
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
