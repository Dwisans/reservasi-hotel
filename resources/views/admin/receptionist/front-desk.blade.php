@extends('admin.layouts.app')

@section('title', 'Front Desk — The Manuk')

@section('content')
    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
                <div>
                    <h1 class="pg-title">Front Desk</h1>
                    <p class="mb-0">
                        {{ $date->translatedFormat('l, d F Y') }} ·
                        Check-in {{ str_replace(':', '.', $checkInStandardTime ?? '14:00') }} ·
                        Check-out {{ str_replace(':', '.', $checkOutStandardTime ?? '12:00') }} WIB
                    </p>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a href="{{ route('staff.tape-chart') }}" class="btn btn-outline-light text-dark btn-sm">
                        Tape Chart
                    </a>
                    <a href="{{ route('staff.walk-in.create') }}" class="btn btn-primary btn-sm">
                        <span class="feather-icon me-1"><i data-feather="plus" style="width:14px;height:14px;"></i></span>
                        Walk-in
                    </a>
                </div>
            </div>
        </div>

        <div class="hk-pg-body">
            @php
                $unreadyRoomsCount = $unreadyRoomsCount ?? 0;
                $maintenanceRooms = $maintenanceRooms ?? collect();
            @endphp

            @if ($maintenanceRooms->isNotEmpty())
                <div class="card card-border bg-danger-light-5 mb-3">
                    <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2 fs-7">
                        <div class="d-flex align-items-start gap-2 text-dark">
                            <span class="feather-icon text-danger flex-shrink-0 mt-1"><i data-feather="alert-triangle" style="width:16px;height:16px;"></i></span>
                            <div>
                                <strong>Laporan Kerusakan Kamar (Housekeeping):</strong>
                                @foreach ($maintenanceRooms as $mRoom)
                                    <span class="badge badge-soft-danger ms-1">
                                        {{ $mRoom->room_number }}{{ filled($mRoom->notes) ? ' — ' . \Illuminate\Support\Str::limit($mRoom->notes, 45) : '' }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                        <a href="{{ route('staff.housekeeping.index', ['status' => 'maintenance']) }}" class="btn btn-xs btn-outline-danger">
                            Lihat Detail
                        </a>
                    </div>
                </div>
            @endif

            {{-- Ringkasan Front Desk --}}
            <div class="row g-3 mb-3">
                <div class="col-6 col-lg-3">
                    <a href="{{ route('staff.front-desk.index', ['tab' => 'checkin']) }}" class="text-decoration-none d-block h-100">
                        <div class="card card-border mb-0 h-100">
                            <div class="card-body py-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fs-7 text-muted">Check-in Hari Ini</div>
                                    <div class="fs-3 fw-bold text-dark">{{ $checkIns->count() }}</div>
                                </div>
                                <div class="avatar avatar-icon avatar-sm avatar-soft-primary avatar-rounded">
                                    <span class="initial-wrap"><span class="feather-icon"><i data-feather="log-in"></i></span></span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-lg-3">
                    <a href="{{ route('staff.front-desk.index', ['tab' => 'reservations']) }}" class="text-decoration-none d-block h-100">
                        <div class="card card-border mb-0 h-100">
                            <div class="card-body py-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fs-7 text-muted">Semua Reservasi</div>
                                    <div class="fs-3 fw-bold text-dark">{{ ($allReservations ?? collect())->count() }}</div>
                                </div>
                                <div class="avatar avatar-icon avatar-sm avatar-soft-warning avatar-rounded">
                                    <span class="initial-wrap"><span class="feather-icon"><i data-feather="calendar"></i></span></span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-lg-3">
                    <a href="{{ route('staff.front-desk.index', ['tab' => 'checkout']) }}" class="text-decoration-none d-block h-100">
                        <div class="card card-border mb-0 h-100">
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
                    </a>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card card-border mb-0 h-100">
                        <div class="card-body py-3 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fs-7 text-muted">Kamar Siap Huni</div>
                                <div class="fs-3 fw-bold text-success">{{ $availableRooms->count() }}</div>
                            </div>
                            <div class="avatar avatar-icon avatar-sm avatar-soft-success avatar-rounded">
                                <span class="initial-wrap"><span class="feather-icon"><i data-feather="key"></i></span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-border">
                <div class="card-header pb-0 border-bottom-0 overflow-auto">
                    <ul class="nav nav-line nav-light nav-tabs flex-nowrap text-nowrap">
                        <li class="nav-item">
                            <a class="nav-link {{ $tab === 'checkin' ? 'active' : '' }}"
                                href="{{ route('staff.front-desk.index', ['tab' => 'checkin']) }}">
                                <span class="nav-link-text">Check-in Hari Ini</span>
                                <span class="badge badge-sm badge-soft-primary ms-1">{{ $checkIns->count() }}</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $tab === 'checkout' ? 'active' : '' }}"
                                href="{{ route('staff.front-desk.index', ['tab' => 'checkout']) }}">
                                <span class="nav-link-text">Check-out Tamu Menginap</span>
                                <span class="badge badge-sm badge-soft-secondary ms-1">{{ $checkOuts->count() }}</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $tab === 'reservations' ? 'active' : '' }}"
                                href="{{ route('staff.front-desk.index', ['tab' => 'reservations']) }}">
                                <span class="nav-link-text">Semua Reservasi</span>
                                <span class="badge badge-sm badge-soft-warning ms-1">{{ ($allReservations ?? collect())->count() }}</span>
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
                                        @php
                                            $detail = $booking->details->first();
                                            $roomsForType = $availableRooms->where('room_type_id', $detail?->room_type_id);
                                            $chosenNumbers = $booking->details->map(fn ($d) => $d->room?->room_number)->filter()->values();
                                        @endphp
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
                                                <div class="fw-medium text-dark">
                                                    {{ $detail?->roomType?->name ?? '-' }}
                                                    @if ($chosenNumbers->isNotEmpty())
                                                        <span class="badge badge-soft-primary ms-1">Pilihan: {{ $chosenNumbers->implode(', ') }}</span>
                                                    @endif
                                                </div>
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
                    @elseif ($tab === 'checkout')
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
                                        @php
                                            $detail = $booking->details->first();
                                            $roomNumbers = $booking->details->map(fn ($d) => $d->room?->room_number)->filter()->values();
                                        @endphp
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
                                                <span class="badge badge-soft-primary mb-1">{{ $roomNumbers->isNotEmpty() ? $roomNumbers->implode(', ') : '-' }}</span>
                                                <div class="fs-8 text-muted">{{ $detail?->roomType?->name }}</div>
                                                @if ($booking->check_out_date->isSameDay($date))
                                                    <span class="badge badge-soft-info fs-8">Jadwal Hari Ini</span>
                                                @elseif ($booking->check_out_date->lt($date))
                                                    <span class="badge badge-soft-danger fs-8">Lewat Jadwal ({{ $booking->check_out_date->translatedFormat('d M') }})</span>
                                                @else
                                                    <span class="badge badge-soft-secondary fs-8">Check-out {{ $booking->check_out_date->translatedFormat('d M') }} (Early)</span>
                                                @endif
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
                                                Tidak ada tamu yang sedang menginap untuk diproses check-out.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @elseif ($tab === 'reservations')
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Kode Booking</th>
                                        <th>Tamu</th>
                                        <th>Kamar &amp; Jadwal</th>
                                        <th>Pembayaran</th>
                                        <th>Sisa Tagihan</th>
                                        <th class="text-end">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($allReservations as $booking)
                                        @php
                                            $detail = $booking->details->first();
                                            $roomsForType = $availableRooms->where('room_type_id', $detail?->room_type_id);
                                            $isTodayCheckIn = $booking->check_in_date->isSameDay($date);
                                            $isFutureCheckIn = $booking->check_in_date->gt($date);
                                            $reservedNumbers = $booking->details->map(fn ($d) => $d->room?->room_number)->filter()->values();
                                        @endphp
                                        <tr>
                                            <td class="fs-7 font-monospace text-dark">{{ $booking->booking_code }}</td>
                                            <td>
                                                <div class="text-dark fw-medium">{{ $booking->customer_name }}</div>
                                                <div class="fs-8 text-muted">{{ $booking->customer_phone }}</div>
                                            </td>
                                            <td>
                                                <div class="fw-medium text-dark">
                                                    {{ $detail?->roomType?->name ?? '-' }}
                                                    @if ($reservedNumbers->isNotEmpty())
                                                        <span class="badge badge-soft-primary ms-1">Kamar {{ $reservedNumbers->implode(', ') }}</span>
                                                    @endif
                                                </div>
                                                <div class="fs-8 text-muted">
                                                    {{ $booking->check_in_date->translatedFormat('d M') }} &ndash;
                                                    {{ $booking->check_out_date->translatedFormat('d M Y') }}
                                                    ({{ $booking->total_nights }} malam)
                                                    @if ($isTodayCheckIn)
                                                        <span class="badge badge-soft-success ms-1">Hari Ini</span>
                                                    @elseif ($isFutureCheckIn)
                                                        <span class="badge badge-soft-info ms-1">Belum Harinya</span>
                                                    @else
                                                        <span class="badge badge-soft-danger ms-1">Lewat Jadwal</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td>
                                                <x-status-badge :status="$booking->payment_status" />
                                                <div class="fs-8 text-muted mt-1">
                                                    {{ $booking->payment_scheme === 'dp_50' ? 'DP 50%' : 'Bayar Lunas' }}
                                                </div>
                                            </td>
                                            <td class="fs-7 fw-medium {{ (float) $booking->remaining_amount > 0 ? 'text-danger' : 'text-success' }}">
                                                Rp {{ number_format($booking->remaining_amount, 0, ',', '.') }}
                                            </td>
                                            <td class="text-end text-nowrap">
                                                @if ($isTodayCheckIn)
                                                    <button type="button" class="btn btn-sm btn-primary"
                                                        data-bs-toggle="modal" data-bs-target="#checkin{{ $booking->id }}"
                                                        @disabled($roomsForType->isEmpty())>
                                                        Proses Check-in
                                                    </button>
                                                @elseif ($isFutureCheckIn)
                                                    <span class="fs-8 text-muted">
                                                        Check-in {{ $booking->check_in_date->translatedFormat('d M Y') }}
                                                    </span>
                                                @else
                                                    <div class="d-inline-flex align-items-center gap-2">
                                                        <span class="badge badge-soft-warning">Jadwal Check-in Terlewat</span>
                                                        <form action="{{ route('staff.front-desk.no-show', $booking->booking_code) }}" method="POST"
                                                            class="d-inline"
                                                            data-confirm-title="Tandai No-Show ({{ $booking->booking_code }})?"
                                                            data-confirm="Tamu {{ $booking->customer_name }} tidak hadir. Status akan diubah menjadi No-Show, kamar tetap tersedia (tidak kotor), dan pembayaran yang sudah masuk hangus sesuai kebijakan."
                                                            data-confirm-icon="warning"
                                                            data-confirm-danger="1"
                                                            data-confirm-btn="Ya, Tandai No-Show">
                                                            @csrf
                                                            <button type="submit" class="btn btn-xs btn-outline-danger">Tandai No-Show</button>
                                                        </form>
                                                    </div>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-5">
                                                Belum ada reservasi terkonfirmasi.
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
        @php
            $detail = $booking->details->first();
            $roomsForType = $availableRooms->where('room_type_id', $detail?->room_type_id);
        @endphp
        <div class="modal fade" id="checkin{{ $booking->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" action="{{ route('staff.front-desk.check-in', $booking->booking_code) }}" method="POST"
                    data-confirm-title="Konfirmasi Check-in {{ $booking->customer_name }}?"
                    data-confirm="Pastikan identitas tamu ({{ $booking->booking_code }}) dan nomor kamar sudah sesuai sebelum menyerahkan kunci."
                    data-confirm-icon="question"
                    data-confirm-danger="0"
                    data-confirm-btn="Ya, Check-in">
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
                                        <option value="{{ $room->id }}" @selected((int) $detail?->room_id === (int) $room->id)>
                                            {{ $room->room_number }} · lantai {{ $room->floor }}{{ (int) $detail?->room_id === (int) $room->id ? ' (Pilihan Tamu)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="citime{{ $booking->id }}">Jam check-in aktual (WIB)</label>
                            <input type="time" class="form-control" id="citime{{ $booking->id }}" name="check_in_time"
                                value="{{ now()->format('H:i') }}">
                            <div class="form-text fs-8">
                                Standar check-in {{ $checkInStandardTime ?? '14:00' }} WIB — dapat disesuaikan untuk early/late check-in.
                            </div>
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
                                <div class="mb-2">
                                    Sisa tagihan belum lunas: <strong>Rp {{ number_format($booking->remaining_amount, 0, ',', '.') }}</strong>.
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" value="1"
                                        id="settle{{ $booking->id }}" name="settle_remaining" checked>
                                    <label class="form-check-label fw-medium text-dark" for="settle{{ $booking->id }}">
                                        Catat pelunasan sisa tagihan sekarang saat check-in
                                    </label>
                                </div>
                                <div>
                                    <label class="form-label fs-8 text-muted mb-1" for="ciMethod{{ $booking->id }}">Metode pelunasan</label>
                                    <select class="form-select form-select-sm" id="ciMethod{{ $booking->id }}" name="payment_method">
                                        <option value="cash">Tunai</option>
                                        <option value="edc">Kartu / EDC</option>
                                        <option value="transfer">Transfer Bank</option>
                                    </select>
                                </div>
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
        @php
            $detail = $booking->details->first();
            $remaining = (float) $booking->remaining_amount;
            $roomCount = max(1, (int) $booking->details->sum('quantity'));
        @endphp
        <div class="modal fade" id="checkout{{ $booking->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <form class="modal-content checkout-form" action="{{ route('staff.front-desk.check-out', $booking->booking_code) }}"
                    method="POST"
                    data-remaining="{{ $remaining }}"
                    data-guest-name="{{ $booking->customer_name }}"
                    data-checkout-date="{{ $booking->check_out_date->toDateString() }}"
                    data-today-date="{{ now()->toDateString() }}"
                    data-standard-time="{{ $checkOutStandardTime ?? '12:00' }}"
                    data-grace-minutes="{{ (int) ($lateGraceMinutes ?? 30) }}"
                    data-fee-per-hour="{{ (float) ($lateFeePerHour ?? 50000) }}"
                    data-room-count="{{ $roomCount }}">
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

                        <div class="border rounded p-3 bg-light mb-3">
                            <div class="row g-3 align-items-center">
                                <div class="col-md-5">
                                    <label class="form-label fs-7 fw-medium mb-1" for="cotime{{ $booking->id }}">Jam check-out aktual (WIB)</label>
                                    <input type="time" class="form-control form-control-sm" id="cotime{{ $booking->id }}"
                                        name="check_out_time" value="{{ now()->format('H:i') }}" data-checkout-time>
                                </div>
                                <div class="col-md-7 fs-8 text-muted">
                                    <div>
                                        Batas check-out standar: <strong class="text-dark">{{ $booking->check_out_date->translatedFormat('d M Y') }} pukul {{ $checkOutStandardTime ?? '12:00' }} WIB</strong>
                                        (toleransi {{ (int) ($lateGraceMinutes ?? 30) }} menit).
                                    </div>
                                    <div>
                                        Denda keterlambatan: <strong class="text-dark">Rp {{ number_format((float) ($lateFeePerHour ?? 50000), 0, ',', '.') }}/jam</strong>
                                        (otomatis dihitung dan dapat disesuaikan/dihapus resepsionis).
                                    </div>
                                </div>
                            </div>
                            <div class="mt-2 fs-8 d-none" data-late-banner></div>
                        </div>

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
            var timeInput = form.querySelector('[data-checkout-time]');
            var lateBanner = form.querySelector('[data-late-banner]');
            var checkoutDate = form.dataset.checkoutDate || '';
            var todayDate = form.dataset.todayDate || '';
            var standardTime = form.dataset.standardTime || '12:00';
            var graceMinutes = parseInt(form.dataset.graceMinutes || '30', 10);
            var feePerHour = parseFloat(form.dataset.feePerHour || '50000') || 50000;
            var roomCount = Math.max(1, parseInt(form.dataset.roomCount || '1', 10));

            function money(value) {
                return 'Rp ' + Math.round(value).toLocaleString('id-ID');
            }

            function reindexRows() {
                Array.prototype.forEach.call(rows.children, function (tr, idx) {
                    var desc = tr.querySelector('input[type="text"]');
                    var amt = tr.querySelector('input[type="number"]');
                    if (desc) desc.name = 'extra_charges[' + idx + '][description]';
                    if (amt) amt.name = 'extra_charges[' + idx + '][amount]';
                });
            }

            function recalc() {
                var extra = 0;
                rows.querySelectorAll('input[type="number"]').forEach(function (input) {
                    extra += parseFloat(input.value) || 0;
                });
                form.querySelector('[data-extra-total]').textContent = money(extra);
                form.querySelector('[data-grand-total]').textContent = money(remaining + extra);
            }

            function createRow(description, amount, isLateRow) {
                var tr = document.createElement('tr');
                if (isLateRow) tr.dataset.lateRow = '1';
                tr.innerHTML =
                    '<td><input type="text" class="form-control form-control-sm" maxlength="150" placeholder="mis. Minibar"></td>' +
                    '<td><input type="number" class="form-control form-control-sm" min="0" step="1000" placeholder="0"></td>' +
                    '<td><button type="button" class="btn btn-sm btn-icon btn-flush-dark" data-remove title="Hapus">&times;</button></td>';
                tr.querySelector('input[type="text"]').value = description || '';
                tr.querySelector('input[type="number"]').value = amount > 0 ? Math.round(amount) : '';
                return tr;
            }

            function evaluateLateCheckOut() {
                if (!timeInput || !checkoutDate || !todayDate) return;
                var actualTime = timeInput.value || standardTime;
                var deadline = new Date(checkoutDate + 'T' + standardTime + ':00');
                var actual = new Date(todayDate + 'T' + actualTime + ':00');

                if (isNaN(deadline.getTime()) || isNaN(actual.getTime())) return;

                var diffMinutes = Math.round((actual.getTime() - deadline.getTime()) / 60000);
                var existingLateRow = rows.querySelector('tr[data-late-row="1"]');

                if (diffMinutes > graceMinutes) {
                    var lateHours = Math.ceil(diffMinutes / 60);
                    var lateFee = lateHours * feePerHour * roomCount;
                    var desc = roomCount > 1
                        ? 'Denda Late Check-out (' + lateHours + ' jam × ' + roomCount + ' kamar)'
                        : 'Denda Late Check-out (' + lateHours + ' jam)';

                    if (existingLateRow) {
                        existingLateRow.querySelector('input[type="text"]').value = desc;
                        existingLateRow.querySelector('input[type="number"]').value = Math.round(lateFee);
                    } else {
                        var lateTr = createRow(desc, lateFee, true);
                        rows.prepend(lateTr);
                    }
                    reindexRows();
                    recalc();

                    if (lateBanner) {
                        lateBanner.className = 'mt-2 fs-8 text-warning fw-medium';
                        lateBanner.textContent = 'Terlambat ' + lateHours + ' jam dari batas ' + standardTime + ' WIB — saran denda ' + money(lateFee) + ' ditambahkan (dapat diubah atau dihapus sebelum konfirmasi).';
                    }
                } else {
                    if (existingLateRow) {
                        existingLateRow.remove();
                        reindexRows();
                        recalc();
                    }
                    if (lateBanner) {
                        lateBanner.className = 'mt-2 fs-8 text-success';
                        lateBanner.textContent = 'Dalam batas waktu check-out normal (tanpa denda keterlambatan).';
                    }
                }
            }

            form.querySelector('[data-add-extra]').addEventListener('click', function () {
                var tr = createRow('', 0, false);
                rows.appendChild(tr);
                reindexRows();
                tr.querySelector('input').focus();
            });

            rows.addEventListener('click', function (event) {
                var button = event.target.closest('[data-remove]');
                if (button) {
                    button.closest('tr').remove();
                    reindexRows();
                    recalc();
                }
            });
            rows.addEventListener('input', recalc);

            if (timeInput) {
                timeInput.addEventListener('change', evaluateLateCheckOut);
                timeInput.addEventListener('input', evaluateLateCheckOut);
                evaluateLateCheckOut();
            }

            form.addEventListener('submit', function (event) {
                if (form.dataset.confirmed === '1' || typeof Swal === 'undefined') {
                    return;
                }
                event.preventDefault();

                var grandTotalEl = form.querySelector('[data-grand-total]');
                var totalText = grandTotalEl ? grandTotalEl.textContent : money(remaining);
                var guestName = form.dataset.guestName || 'Tamu';

                Swal.fire({
                    title: 'Konfirmasi Check-out ' + guestName + '?',
                    text: 'Total tagihan akhir: ' + totalText + '. Status kamar akan ditandai kotor setelah check-out.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Check-out',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    confirmButtonColor: '#068DA0',
                    cancelButtonColor: '#6c757d',
                }).then(function (result) {
                    if (result && (result.isConfirmed || result.value === true)) {
                        form.dataset.confirmed = '1';
                        form.submit();
                    }
                });
            });
        });
    </script>
@endpush
