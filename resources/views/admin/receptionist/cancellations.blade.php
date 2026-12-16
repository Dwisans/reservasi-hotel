@extends('admin.layouts.app')

@section('title', 'Penanganan Pembatalan — The Manuk')

@section('content')
    @php
        $tabs = [
            'pending' => 'Menunggu Konfirmasi',
            'refund_pending' => 'Menunggu Refund',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'all' => 'Semua',
        ];
        $refundPendingCount = $refundPendingCount ?? 0;
    @endphp

    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">Penanganan Pembatalan &amp; Refund</h1>
                    <p class="mb-0">Konfirmasi pembatalan tamu serta proses transfer pengembalian dana (refund pembatalan &amp; selisih reschedule).</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge badge-soft-warning fs-7 px-3 py-2">
                        Menunggu konfirmasi: <strong>{{ $pendingCount }}</strong>
                    </span>
                    @if ($refundPendingCount > 0)
                        <span class="badge badge-soft-info fs-7 px-3 py-2">
                            Menunggu transfer refund: <strong>{{ $refundPendingCount }}</strong>
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="hk-pg-body">
            <div class="card card-border">
                <div class="card-header pb-0 border-bottom-0 overflow-auto">
                    <ul class="nav nav-line nav-light nav-tabs flex-nowrap text-nowrap">
                        @foreach ($tabs as $value => $label)
                            <li class="nav-item">
                                <a class="nav-link {{ ($status ?? 'pending') === $value ? 'active' : '' }}"
                                    href="{{ route('staff.cancellations.index', ['status' => $value]) }}">
                                    <span class="nav-link-text">{{ $label }}</span>
                                    @if ($value === 'pending' && $pendingCount > 0)
                                        <span class="badge badge-sm badge-danger ms-1">{{ $pendingCount }}</span>
                                    @elseif ($value === 'refund_pending' && $refundPendingCount > 0)
                                        <span class="badge badge-sm badge-info ms-1">{{ $refundPendingCount }}</span>
                                    @endif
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
                                    <th>Kamar &amp; Menginap</th>
                                    <th>Alasan Tamu</th>
                                    <th>Refund</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($cancellations as $item)
                                    @php
                                        $booking = $item->booking;
                                        $detail = $booking?->details?->first();
                                        $roomNumbers = $booking?->details?->map(fn ($d) => $d->room?->room_number)->filter()->join(', ');
                                    @endphp
                                    <tr>
                                        <td class="fs-7 font-monospace text-dark">
                                            {{ $booking?->booking_code ?? '-' }}
                                            @if ($item->previous_status)
                                                <div class="fs-8 text-muted">Sebelumnya: {{ $item->previous_status }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="fw-medium text-dark">{{ $booking?->customer_name ?? '-' }}</div>
                                            <div class="fs-8 text-muted">{{ $booking?->customer_phone }}</div>
                                        </td>
                                        <td class="fs-7">
                                            <div class="fw-medium text-dark">
                                                {{ $detail?->roomType?->name ?? '-' }}
                                                @if ($roomNumbers)
                                                    <span class="badge badge-soft-primary ms-1">Kamar {{ $roomNumbers }}</span>
                                                @endif
                                            </div>
                                            @if ($booking)
                                                <div class="fs-8 text-muted">
                                                    {{ $booking->check_in_date->translatedFormat('d M Y') }} &ndash;
                                                    {{ $booking->check_out_date->translatedFormat('d M Y') }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="fs-7" style="max-width: 240px;">
                                            <div class="text-dark">{{ $item->reason }}</div>
                                            @if ($item->staff_note)
                                                <div class="fs-8 text-muted mt-1">Catatan staf: {{ $item->staff_note }}</div>
                                            @endif
                                        </td>
                                        <td class="fs-7">
                                            @if ($item->request_type === 'reschedule_overpayment')
                                                <span class="badge badge-soft-primary mb-1 d-inline-block">Selisih Reschedule</span><br>
                                            @endif
                                            @if ($item->refund_eligible)
                                                <span class="badge {{ $item->refund_status === 'done' ? 'badge-soft-success' : 'badge-soft-info' }}">
                                                    {{ $item->refund_status === 'done' ? 'Refund Selesai' : 'Menunggu Transfer Refund' }}
                                                </span>
                                                @if ((float) $item->refund_amount > 0)
                                                    <div class="fw-bold text-dark mt-1">
                                                        Rp {{ number_format((float) $item->refund_amount, 0, ',', '.') }}
                                                    </div>
                                                @endif
                                                @if (filled($item->refund_account_number))
                                                    <div class="fs-8 text-muted">
                                                        {{ $item->refund_bank }} {{ $item->refund_account_number }} ({{ $item->refund_account_name }})
                                                    </div>
                                                @endif
                                                @if (filled($item->refund_reference))
                                                    <div class="fs-8 text-success">Ref: {{ $item->refund_reference }}</div>
                                                @endif
                                            @else
                                                <span class="badge badge-soft-secondary">Tanpa Refund</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($item->status === 'pending')
                                                <x-status-badge status="pending" />
                                            @elseif ($item->status === 'approved')
                                                <x-status-badge status="approved" />
                                            @else
                                                <x-status-badge status="rejected" />
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            @if ($item->status === 'pending' && $booking)
                                                <button type="button" class="btn btn-sm btn-success"
                                                    data-bs-toggle="modal" data-bs-target="#approveCancel{{ $item->id }}">
                                                    Setujui
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-danger"
                                                    data-bs-toggle="modal" data-bs-target="#rejectCancel{{ $item->id }}">
                                                    Tolak
                                                </button>
                                            @elseif ($item->status === 'approved' && $item->refund_eligible && $item->refund_status === 'pending')
                                                <button type="button" class="btn btn-sm btn-primary"
                                                    data-bs-toggle="modal" data-bs-target="#completeRefund{{ $item->id }}">
                                                    Proses Refund
                                                </button>
                                            @else
                                                <span class="fs-8 text-muted">
                                                    {{ $item->processedBy?->name ?? 'Diproses' }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-5">
                                            Tidak ada data pengajuan pembatalan pada tab ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($cancellations->hasPages())
                    <div class="card-footer">
                        {{ $cancellations->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    @foreach ($cancellations as $item)
        @if ($item->status === 'pending' && $item->booking)
            @php($booking = $item->booking)
            <div class="modal fade" id="approveCancel{{ $item->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form class="modal-content" action="{{ route('staff.cancellations.approve', $booking->booking_code) }}" method="POST">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title mb-0">Setujui Pembatalan {{ $booking->booking_code }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <p class="fs-7 mb-3">
                                Pemesan: <strong>{{ $booking->customer_name }}</strong><br>
                                Alasan tamu: <em>{{ $item->reason }}</em>
                            </p>
                            <div class="mb-3">
                                <label class="form-label" for="approveNote{{ $item->id }}">Catatan Staf (opsional)</label>
                                <textarea class="form-control" id="approveNote{{ $item->id }}" name="staff_note" rows="2"
                                    maxlength="500" placeholder="Contoh: Pembatalan disetujui dan refund diproses."></textarea>
                            </div>
                            @if ($item->refund_eligible)
                                <div class="alert alert-light border fs-7 mb-0">
                                    <div class="fw-medium text-dark mb-1">
                                        Berhak Refund: Rp {{ number_format((float) $item->refund_amount, 0, ',', '.') }}
                                    </div>
                                    @if (filled($item->refund_account_number))
                                        <div class="text-muted mb-2">
                                            Tujuan: {{ $item->refund_bank }} {{ $item->refund_account_number }} (a.n. {{ $item->refund_account_name }})
                                        </div>
                                    @endif
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" value="1"
                                            id="markRefundDone{{ $item->id }}" name="mark_refund_done">
                                        <label class="form-check-label" for="markRefundDone{{ $item->id }}">
                                            Tandai transfer pengembalian dana sudah selesai sekarang
                                        </label>
                                    </div>
                                    <input type="text" class="form-control form-control-sm" name="refund_reference"
                                        placeholder="No. referensi transfer (jika sudah ditransfer)" maxlength="100">
                                </div>
                            @endif
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-success">Konfirmasi Setujui</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="modal fade" id="rejectCancel{{ $item->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form class="modal-content" action="{{ route('staff.cancellations.reject', $booking->booking_code) }}" method="POST">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title mb-0">Tolak Pembatalan {{ $booking->booking_code }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-0">
                                <label class="form-label" for="rejectNote{{ $item->id }}">Alasan Penolakan <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="rejectNote{{ $item->id }}" name="staff_note" rows="3"
                                    maxlength="500" placeholder="Jelaskan alasan penolakan untuk tamu" required></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger">Konfirmasi Tolak</button>
                        </div>
                    </form>
                </div>
            </div>
        @elseif ($item->status === 'approved' && $item->refund_eligible && $item->refund_status === 'pending' && $item->booking)
            @php($booking = $item->booking)
            <div class="modal fade" id="completeRefund{{ $item->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form class="modal-content" action="{{ route('staff.cancellations.refund', $item) }}" method="POST">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title mb-0">Proses Pengembalian Dana {{ $booking->booking_code }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-info fs-7">
                                <div>Pemesan: <strong>{{ $booking->customer_name }}</strong></div>
                                <div>Nominal Refund: <strong>Rp {{ number_format((float) $item->refund_amount, 0, ',', '.') }}</strong></div>
                                @if (filled($item->refund_account_number))
                                    <div>Rekening Tujuan: <strong>{{ $item->refund_bank }} {{ $item->refund_account_number }}</strong> (a.n. {{ $item->refund_account_name }})</div>
                                @else
                                    <div class="text-warning">Tamu belum mengisi detail rekening tujuan.</div>
                                @endif
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="refNo{{ $item->id }}">No. Referensi Transfer / Bukti</label>
                                <input type="text" class="form-control" id="refNo{{ $item->id }}" name="refund_reference"
                                    maxlength="100" placeholder="Contoh: TRF-20261216-001">
                            </div>
                            <div class="mb-0">
                                <label class="form-label" for="refNote{{ $item->id }}">Catatan Staf (opsional)</label>
                                <textarea class="form-control" id="refNote{{ $item->id }}" name="staff_note" rows="2"
                                    maxlength="500" placeholder="Contoh: Dana sudah ditransfer ke rekening tamu."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Tandai Refund Selesai</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endforeach
@endsection
