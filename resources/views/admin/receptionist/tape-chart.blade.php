@extends('admin.layouts.app')

@section('title', 'Tape Chart — The Manuk')

@section('content')
    @php
        $prev = $start->copy()->subDays(7)->toDateString();
        $next = $start->copy()->addDays(7)->toDateString();
        $todayStr = now()->toDateString();
        $cellStyle = [
            'confirmed' => 'background:#d1e7dd;color:#0f5132',
            'checked_in' => 'background:#cfe2ff;color:#084298',
            'checked_out' => 'background:#e2e3e5;color:#41464b',
            'waiting_verification' => 'background:#cff4fc;color:#055160',
            'pending_payment' => 'background:#fff3cd;color:#664d03',
        ];
    @endphp

    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
                <div>
                    <h1 class="pg-title">Tape Chart</h1>
                    <p class="mb-0">
                        Kalender okupansi unit kamar · {{ $start->translatedFormat('d M') }} &ndash; {{ $end->copy()->subDay()->translatedFormat('d M Y') }}
                    </p>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <form method="GET" action="{{ route('staff.tape-chart') }}" class="d-flex align-items-center gap-1">
                        <input type="date" name="start_date" value="{{ $start->toDateString() }}"
                            class="form-control form-control-sm" style="width: 145px;" aria-label="Mulai tanggal">
                        <button type="submit" class="btn btn-light btn-sm">Lompat</button>
                    </form>
                    <div class="btn-group btn-group-sm" role="group">
                        <a href="{{ route('staff.tape-chart', ['start_date' => $prev]) }}" class="btn btn-outline-light text-dark">&larr; 7 Hari</a>
                        <a href="{{ route('staff.tape-chart') }}" class="btn btn-light">Hari Ini</a>
                        <a href="{{ route('staff.tape-chart', ['start_date' => $next]) }}" class="btn btn-outline-light text-dark">7 Hari &rarr;</a>
                    </div>
                    <a href="{{ route('staff.housekeeping.index') }}" class="btn btn-outline-light text-dark btn-sm">
                        Papan Kamar
                    </a>
                </div>
            </div>
        </div>

        <div class="hk-pg-body">
            <div class="card card-border">
                <div class="card-header card-header-action flex-wrap gap-2">
                    <h6 class="mb-0">Matriks Kamar</h6>
                    <div class="d-flex flex-wrap gap-2 fs-8">
                        <span class="badge" style="background:#d1e7dd;color:#0f5132">Terkonfirmasi</span>
                        <span class="badge" style="background:#cfe2ff;color:#084298">Menginap</span>
                        <span class="badge" style="background:#fff3cd;color:#664d03">Menunggu Bayar</span>
                        <span class="badge" style="background:#cff4fc;color:#055160">Menunggu Verifikasi</span>
                        <span class="badge badge-soft-warning">Belum Dialokasikan</span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive tape-wrap">
                        <table class="table table-bordered align-middle mb-0 tape-table">
                            <thead>
                                <tr>
                                    <th class="tape-room-col">Kamar</th>
                                    @foreach ($dates as $date)
                                        @php
                                            $isToday = $date->toDateString() === $todayStr;
                                        @endphp
                                        <th class="text-center {{ $isToday ? 'bg-primary-light-5 text-primary' : ($date->isWeekend() ? 'bg-light' : '') }}">
                                            <div class="fs-8 {{ $isToday ? 'text-primary fw-bold' : 'text-muted' }}">
                                                {{ $date->translatedFormat('D') }}
                                            </div>
                                            <div class="fw-bold">{{ $date->format('d/m') }}</div>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rooms as $room)
                                    <tr>
                                        <th class="tape-room-col">
                                            <div class="d-flex justify-content-between align-items-center gap-1">
                                                <span class="fw-bold text-dark">{{ $room->room_number }}</span>
                                                <x-status-badge :status="$room->status" class="fs-8" />
                                            </div>
                                            <div class="fs-8 text-muted text-truncate">
                                                {{ $room->roomType?->name }} &middot; Lt.{{ $room->floor }}
                                            </div>
                                            @if (filled($room->notes))
                                                <div class="fs-8 text-danger text-truncate" title="{{ $room->notes }}">
                                                    Catatan: {{ \Illuminate\Support\Str::limit($room->notes, 20) }}
                                                </div>
                                            @endif
                                        </th>
                                        @foreach ($dates as $date)
                                            @php
                                                $booking = $cells[$room->id][$date->toDateString()] ?? null;
                                                $provisionals = $provisionalCells[$room->room_type_id][$date->toDateString()] ?? [];
                                                $isToday = $date->toDateString() === $todayStr;
                                            @endphp
                                            <td class="tape-cell p-1 {{ $isToday ? 'bg-primary-light-5' : '' }}">
                                                @if ($booking)
                                                    <div class="rounded text-truncate px-1 py-1 fw-medium"
                                                        style="{{ $cellStyle[$booking->status] ?? 'background:#f1f3f5' }};font-size:11px"
                                                        title="{{ $booking->customer_name }} · {{ $booking->booking_code }}">
                                                        {{ \Illuminate\Support\Str::limit($booking->customer_name, 14) }}
                                                    </div>
                                                @elseif (count($provisionals) > 0)
                                                    <div class="rounded text-truncate px-1 py-1 border border-dashed"
                                                        style="border-style:dashed!important;border-color:#ffc107!important;background:#fff9e6;color:#664d03;font-size:11px"
                                                        title="{{ count($provisionals) }} booking belum dialokasikan">
                                                        {{ count($provisionals) }} Provis.
                                                    </div>
                                                @elseif ($room->status !== 'maintenance')
                                                    <a href="{{ route('staff.walk-in.create', [
                                                            'room_id' => $room->id,
                                                            'room_type_id' => $room->room_type_id,
                                                            'check_in_date' => $date->toDateString(),
                                                            'check_out_date' => $date->copy()->addDay()->toDateString(),
                                                        ]) }}"
                                                        class="tape-add-link d-block text-center text-muted text-decoration-none rounded"
                                                        title="Walk-in kamar {{ $room->room_number }} ({{ $date->format('d/m') }})">&plus;</a>
                                                @else
                                                    <span class="d-block text-center text-muted" title="Kamar sedang diperbaiki">&mdash;</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $dates->count() + 1 }}" class="text-center text-muted py-4">
                                            Belum ada unit kamar.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Booking aktif yang belum punya nomor kamar (menunggu check-in). --}}
            @if ($unassignedRoomTypes->isNotEmpty())
                <div class="card card-border mt-3">
                    <div class="card-header card-header-action flex-wrap gap-2">
                        <div>
                            <h6 class="mb-0">Belum Dialokasikan</h6>
                            <span class="fs-8 text-muted">Booking aktif tanpa nomor kamar — proses check-in di Front Desk.</span>
                        </div>
                        <a href="{{ route('staff.front-desk.index') }}" class="btn btn-primary btn-sm">Buka Front Desk</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive tape-wrap">
                            <table class="table table-bordered align-middle mb-0 tape-table">
                                <thead>
                                    <tr>
                                        <th class="tape-room-col">Tipe Kamar</th>
                                        @foreach ($dates as $date)
                                            <th class="text-center {{ $date->isWeekend() ? 'bg-light' : '' }}">
                                                <div class="fs-8 text-muted">{{ $date->translatedFormat('D') }}</div>
                                                <div class="fw-medium">{{ $date->format('d/m') }}</div>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($unassignedRoomTypes as $type)
                                        <tr>
                                            <th class="tape-room-col">
                                                <div class="fw-medium text-dark">{{ $type->name }}</div>
                                                <div class="fs-8 text-muted">Belum ada kamar</div>
                                            </th>
                                            @foreach ($dates as $date)
                                                @php
                                                    $bookingsOnDate = $unassigned[$type->id][$date->toDateString()] ?? [];
                                                @endphp
                                                <td class="tape-cell p-1 text-center">
                                                    @if ($bookingsOnDate !== [])
                                                        <a href="{{ route('staff.front-desk.index', ['date' => $date->toDateString()]) }}"
                                                            class="badge badge-soft-warning text-decoration-none"
                                                            title="{{ collect($bookingsOnDate)->map(fn ($item) => $item->customer_name.' · '.$item->booking_code)->implode(' | ') }}">
                                                            {{ count($bookingsOnDate) }}
                                                        </a>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .tape-wrap { overflow-x: auto; }
        .tape-table { min-width: 920px; }
        .tape-room-col { position: sticky; left: 0; background: #fff; z-index: 2; min-width: 145px; }
        .tape-cell { min-width: 74px; height: 46px; }
        thead .tape-room-col { z-index: 3; }
        .tape-add-link { line-height: 30px; transition: background-color .15s ease, color .15s ease; }
        .tape-add-link:hover { background: rgba(0, 125, 136, 0.12); color: #007D88 !important; font-weight: 700; }
    </style>
@endpush
