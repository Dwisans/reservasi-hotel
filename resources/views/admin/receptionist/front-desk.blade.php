@extends('admin.layouts.app')

@section('title', 'Front Desk — Hotel Nusantara')

@section('content')
    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
                <div>
                    <h1 class="pg-title">Front Desk</h1>
                    <p class="mb-0">{{ $date->translatedFormat('l, d F Y') }} · Check-in 14.00 · Check-out 12.00 WIB</p>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <form method="GET" action="{{ route('staff.front-desk.index') }}" class="d-flex align-items-center gap-2">
                        <input type="hidden" name="tab" value="{{ $tab }}">
                        <label for="front-desk-date" class="fs-8 text-muted mb-0">Tanggal</label>
                        <input type="date" id="front-desk-date" name="date" value="{{ $date->toDateString() }}"
                            class="form-control form-control-sm" style="width: 155px">
                        <button type="submit" class="btn btn-light btn-sm">Tampilkan</button>
                    </form>
                    <a href="{{ route('staff.walk-in.create') }}" class="btn btn-primary btn-sm">
                        <span class="feather-icon me-1"><i data-feather="plus" style="width:14px;height:14px;"></i></span>
                        Walk-in
                    </a>
                </div>
            </div>
        </div>

        <div class="hk-pg-body">
            {{-- Ringkasan Front Desk --}}
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <div class="card card-border mb-0">
                        <div class="card-body py-3 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fs-7 text-muted">Jadwal Check-in</div>
                                <div class="fs-3 fw-bold text-dark">{{ $checkIns->count() }}</div>
                            </div>
                            <div class="avatar avatar-icon avatar-sm avatar-soft-primary avatar-rounded">
                                <span class="initial-wrap"><span class="feather-icon"><i data-feather="log-in"></i></span></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card card-border mb-0">
                        <div class="card-body py-3 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fs-7 text-muted">Jadwal Check-out</div>
                                <div class="fs-3 fw-bold text-dark">{{ $checkOuts->count() }}</div>
                            </div>
                            <div class="avatar avatar-icon avatar-sm avatar-soft-info avatar-rounded">
                                <span class="initial-wrap"><span class="feather-icon"><i data-feather="log-out"></i></span></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card card-border mb-0">
                        <div class="card-body py-3 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fs-7 text-muted">Kamar Siap Huni (Available)</div>
                                <div class="fs-3 fw-bold text-dark">{{ $availableRooms->count() }}</div>
                            </div>
                            <div class="avatar avatar-icon avatar-sm avatar-soft-success avatar-rounded">
                                <span class="initial-wrap"><span class="feather-icon"><i data-feather="key"></i></span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-border">
                <div class="card-header pb-0 border-bottom-0">
                    <ul class="nav nav-line nav-light nav-tabs">
                        <li class="nav-item">
                            <a class="nav-link {{ $tab === 'checkin' ? 'active' : '' }}"
                                href="{{ route('staff.front-desk.index', ['tab' => 'checkin', 'date' => $date->toDateString()]) }}">
                                <span class="nav-link-text">Check-in Hari Ini</span>
                                <span class="badge badge-sm badge-soft-primary ms-1">{{ $checkIns->count() }}</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $tab === 'checkout' ? 'active' : '' }}"
                                href="{{ route('staff.front-desk.index', ['tab' => 'checkout', 'date' => $date->toDateString()]) }}">
                                <span class="nav-link-text">Check-out Hari Ini</span>
                                <span class="badge badge-sm badge-soft-secondary ms-1">{{ $checkOuts->count() }}</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body p-0">
                    @if ($tab === 'checkin')
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Kode Booking</th>
                                        <th>Tamu</th>
                                        <th>Tipe Kamar</th>
                                        <th>Pembayaran</th>
                                        <th>Sisa Tagihan</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($checkIns as $booking)
                                        @php($detail = $booking->details->first())
                                        @php($roomsForType = $availableRooms->where('room_type_id', $detail?->room_type_id))
                                        <tr>
                                            <td class="fs-7 font-monospace text-dark">{{ $booking->booking_code }}</td>
                                            <td>
                                                <div class="media align-items-center">
                                                    <div class="media-head me-2">
                                                        <div class="avatar avatar-xs avatar-soft-primary avatar-rounded">
                                                            <span class="initial-wrap">{{ strtoupper(mb_substr($booking->customer_name, 0, 1)) }}</span>
                                                        </div>
                                                    </div>
                                                    <div class="media-body">
                                                        <div class="text-dark fw-medium">{{ $booking->customer_name }}</div>
                                                        <div class="fs-8 text-muted">{{ $booking->customer_phone }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="fw-medium text-dark">{{ $detail?->roomType?->name ?? '-' }}</div>
                                                <div class="fs-8 text-muted">
                                                    {{ $booking->check_in_date->translatedFormat('d M') }} –
                                                    {{ $booking->check_out_date->translatedFormat('d M Y') }}
                                                    ({{ $booking->total_nights }} malam)
                                                </div>
                                            </td>
                                            <td><x-status-badge :status="$booking->payment_status" /></td>
                                            <td class="fs-7 fw-medium {{ (float) $booking->remaining_amount > 0 ? 'text-danger' : 'text-success' }}">
                                                Rp {{ number_format($booking->remaining_amount, 0, ',', '.') }}
                                            </td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-sm btn-primary"
                                                    data-bs-toggle="modal" data-bs-target="#checkin{{ $booking->id }}"
                                                    @disabled($roomsForType->isEmpty())>
                                                    Proses Check-in
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-5">
                                                Tidak ada check-in terjadwal pada {{ $date->translatedFormat('d M Y') }}.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Kode Booking</th>
                                        <th>Tamu</th>
                                        <th>Kamar</th>
                                        <th>Total</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($checkOuts as $booking)
                                        @php($detail = $booking->details->first())
                                        <tr>
                                            <td class="fs-7 font-monospace text-dark">{{ $booking->booking_code }}</td>
                                            <td>
                                                <div class="media align-items-center">
                                                    <div class="media-head me-2">
                                                        <div class="avatar avatar-xs avatar-soft-info avatar-rounded">
                                                            <span class="initial-wrap">{{ strtoupper(mb_substr($booking->customer_name, 0, 1)) }}</span>
                                                        </div>
                                                    </div>
                                                    <div class="media-body">
                                                        <div class="text-dark fw-medium">{{ $booking->customer_name }}</div>
                                                        <div class="fs-8 text-muted">{{ $booking->customer_phone }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge badge-soft-primary mb-1">{{ $detail?->room?->room_number ?? '-' }}</span>
                                                <div class="fs-8 text-muted">{{ $detail?->roomType?->name }}</div>
                                            </td>
                                            <td class="fs-7">
                                                <div class="fw-medium text-dark">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</div>
                                                @if ((float) $booking->remaining_amount > 0)
                                                    <div class="fs-8 text-danger">Sisa Rp {{ number_format($booking->remaining_amount, 0, ',', '.') }}</div>
                                                @endif
                                            </td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-sm btn-outline-primary"
                                                    data-bs-toggle="modal" data-bs-target="#checkout{{ $booking->id }}">
                                                    Proses Check-out
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-5">
                                                Tidak ada check-out terjadwal pada {{ $date->translatedFormat('d M Y') }}.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ===== Modal Check-in ===== --}}
    @foreach ($checkIns as $booking)
        @php($detail = $booking->details->first())
        @php($roomsForType = $availableRooms->where('room_type_id', $detail?->room_type_id))
        <div class="modal fade" id="checkin{{ $booking->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" action="{{ route('staff.front-desk.check-in', $booking->booking_code) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title mb-1">Check-in {{ $booking->customer_name }}</h5>
                            <span class="fs-7 text-muted font-monospace">{{ $booking->booking_code }}</span>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label" for="room{{ $booking->id }}">Nomor kamar <span class="text-danger">*</span></label>
                            @if ($roomsForType->isEmpty())
                                <div class="alert alert-warning mb-0 fs-7">
                                    Tidak ada kamar <em>available</em> untuk tipe {{ $detail?->roomType?->name }}.
                                    Selesaikan housekeeping atau pilih tipe lain terlebih dahulu.
                                </div>
                            @else
                                <select class="form-select" id="room{{ $booking->id }}" name="room_id" required>
                                    @foreach ($roomsForType as $room)
                                        <option value="{{ $room->id }}">{{ $room->room_number }} · lantai {{ $room->floor }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                        <div class="row g-3">
                            <div class="col-4">
                                <label class="form-label" for="itype{{ $booking->id }}">Identitas</label>
                                <select class="form-select" id="itype{{ $booking->id }}" name="identity_type">
                                    <option value="ktp" @selected($booking->identity_type === 'ktp')>KTP</option>
                                    <option value="passport" @selected($booking->identity_type === 'passport')>Paspor</option>
                                </select>
                            </div>
                            <div class="col-8">
                                <label class="form-label" for="inum{{ $booking->id }}">Nomor identitas</label>
                                <input type="text" class="form-control" id="inum{{ $booking->id }}" name="identity_number"
                                    value="{{ $booking->identity_number }}">
                            </div>
                        </div>

                        @if ((float) $booking->remaining_amount > 0)
                            <div class="alert alert-warning mt-3 mb-0 fs-7">
                                Sisa pembayaran DP: <strong>Rp {{ number_format($booking->remaining_amount, 0, ',', '.') }}</strong>.
                                Tagih pelunasan sebelum menyerahkan kunci.
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" @disabled($roomsForType->isEmpty())>Konfirmasi Check-in</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach

    {{-- ===== Modal Check-out ===== --}}
    @foreach ($checkOuts as $booking)
        @php($detail = $booking->details->first())
        @php($remaining = (float) $booking->remaining_amount)
        <div class="modal fade" id="checkout{{ $booking->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <form class="modal-content checkout-form" action="{{ route('staff.front-desk.check-out', $booking->booking_code) }}"
                    method="POST" data-remaining="{{ $remaining }}">
                    @csrf
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title mb-1">Check-out {{ $booking->customer_name }}</h5>
                            <span class="fs-7 text-muted">
                                <span class="font-monospace">{{ $booking->booking_code }}</span> · Kamar {{ $detail?->room?->room_number ?? '-' }}
                            </span>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <div class="border rounded p-3 bg-light">
                                    <div class="fs-8 text-muted">Total booking</div>
                                    <div class="fw-bold text-dark">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded p-3 bg-light">
                                    <div class="fs-8 text-muted">Sisa tagihan</div>
                                    <div class="fw-bold text-dark">Rp {{ number_format($remaining, 0, ',', '.') }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded p-3 bg-light">
                                    <div class="fs-8 text-muted">Biaya tambahan</div>
                                    <div class="fw-bold text-dark" data-extra-total>Rp 0</div>
                                </div>
                            </div>
                        </div>

                        @if ($booking->extraCharges->isNotEmpty())
                            <div class="alert alert-light border fs-7">
                                <strong>Biaya tambahan tercatat:</strong>
                                @foreach ($booking->extraCharges as $charge)
                                    <div>{{ $charge->description }} — Rp {{ number_format($charge->amount, 0, ',', '.') }}</div>
                                @endforeach
                            </div>
                        @endif

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0">Tagihan Tambahan</h6>
                            <button type="button" class="btn btn-sm btn-light" data-add-extra>+ Tambah Item</button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr><th>Keterangan</th><th style="width:180px">Nominal (Rp)</th><th style="width:40px"></th></tr>
                                </thead>
                                <tbody data-extra-rows></tbody>
                            </table>
                        </div>

                        <div class="row g-3 mt-3 pt-3 border-top">
                            <div class="col-md-6">
                                <label class="form-label" for="pm{{ $booking->id }}">Metode pembayaran <span class="text-danger">*</span></label>
                                <select class="form-select" id="pm{{ $booking->id }}" name="payment_method" required>
                                    <option value="cash">Tunai</option>
                                    <option value="edc">Kartu / EDC</option>
                                    <option value="transfer">Transfer Bank</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Total tagihan akhir</label>
                                <div class="fs-3 fw-bold text-primary" data-grand-total>Rp {{ number_format($remaining, 0, ',', '.') }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Konfirmasi Check-out</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.checkout-form').forEach(function (form) {
            var rows = form.querySelector('[data-extra-rows]');
            var remaining = parseFloat(form.dataset.remaining) || 0;

            function money(value) {
                return 'Rp ' + Math.round(value).toLocaleString('id-ID');
            }

            function recalc() {
                var extra = 0;
                rows.querySelectorAll('input[name$="[amount]"]').forEach(function (input) {
                    extra += parseFloat(input.value) || 0;
                });
                form.querySelector('[data-extra-total]').textContent = money(extra);
                form.querySelector('[data-grand-total]').textContent = money(remaining + extra);
            }

            form.querySelector('[data-add-extra]').addEventListener('click', function () {
                var index = rows.children.length;
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td><input type="text" class="form-control form-control-sm" name="extra_charges[' + index + '][description]" maxlength="150" placeholder="mis. Minibar"></td>' +
                    '<td><input type="number" class="form-control form-control-sm" name="extra_charges[' + index + '][amount]" min="0" step="1000" placeholder="0"></td>' +
                    '<td><button type="button" class="btn btn-sm btn-icon btn-flush-dark" data-remove>&times;</button></td>';
                rows.appendChild(tr);
                tr.querySelector('input').focus();
            });

            rows.addEventListener('click', function (event) {
                var button = event.target.closest('[data-remove]');
                if (button) {
                    button.closest('tr').remove();
                    recalc();
                }
            });
            rows.addEventListener('input', recalc);
        });
    </script>
@endpush
