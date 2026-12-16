@extends('admin.layouts.app')

@section('title', 'Papan Status Kamar — Housekeeping')

@section('content')
    @php
        $userRole = auth()->user()?->role;
        $isAdmin = $userRole === 'admin';
        $canMutate = $canMutate ?? in_array($userRole, ['admin', 'housekeeping'], true);
        $statusLabels = [
            'available' => 'Siap Disewakan',
            'occupied' => 'Sedang Dipakai',
            'dirty' => 'Kotor',
            'cleaning' => 'Sedang Dibersihkan',
            'maintenance' => 'Perbaikan',
        ];
        $statusAccent = [
            'available' => 'border-success',
            'occupied' => 'border-primary',
            'dirty' => 'border-warning',
            'cleaning' => 'border-info',
            'maintenance' => 'border-danger',
        ];
        // Aksi transisi yang sah sesuai RoomStatusRequest (in:cleaning,available,maintenance)
        // dan HousekeepingController::TRANSITIONS (docs/KONTRAK-DATA.md §6.3).
        $actions = [
            'dirty' => [
                [
                    'status' => 'cleaning',
                    'label' => 'Mulai Bersihkan',
                    'desc' => 'Tandai kamar sedang dalam proses pembersihan oleh tim housekeeping.',
                    'class' => 'btn-primary fw-medium',
                    'icon' => 'play',
                ],
            ],
            'cleaning' => [
                [
                    'status' => 'available',
                    'label' => 'Siap Disewakan',
                    'desc' => 'Kamar selesai dibersihkan dan langsung tersedia untuk dipesan tamu.',
                    'class' => 'btn-success fw-medium',
                    'icon' => 'check-circle',
                ],
                [
                    'status' => 'maintenance',
                    'label' => 'Laporkan Kerusakan',
                    'desc' => 'Tandai kamar perlu perbaikan dan sementara ditarik dari katalog.',
                    'class' => 'btn-soft-danger fw-medium',
                    'icon' => 'alert-triangle',
                    'note' => true,
                ],
            ],
            'available' => [
                [
                    'status' => 'maintenance',
                    'label' => 'Laporkan Kerusakan',
                    'desc' => 'Laporkan kendala/kerusakan kamar agar segera ditangani teknisi.',
                    'class' => 'btn-soft-danger fw-medium',
                    'icon' => 'alert-triangle',
                    'note' => true,
                ],
            ],
            'maintenance' => [
                [
                    'status' => 'available',
                    'label' => 'Selesai Perbaikan',
                    'desc' => 'Perbaikan selesai dan kamar kembali siap disewakan ke tamu.',
                    'class' => 'btn-success fw-medium',
                    'icon' => 'check-circle',
                ],
            ],
            'occupied' => [],
        ];

        $checkInToday = $checkInToday ?? [];
        $checkOutToday = $checkOutToday ?? [];
    @endphp

    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h1 class="pg-title">Papan Status Kamar</h1>
                    <p class="mb-0">
                        @if ($canMutate)
                            Pantau kondisi kamar (Sedang Dipakai, Kotor, Sedang Dibersihkan, Siap Disewakan, Perbaikan) dan perbarui status secara real-time.
                        @else
                            Pantau status kebersihan dan ketersediaan fisik setiap kamar secara real-time (tampilan lihat saja).
                        @endif
                    </p>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    @if (! $canMutate)
                        <span class="badge badge-soft-info py-2 px-3 fs-8">
                            Mode Pantau (Resepsionis)
                        </span>
                    @endif
                    <span class="badge badge-soft-secondary py-2 px-3 fs-8">
                        Diperbarui {{ now()->translatedFormat('d M Y H:i') }} WIB
                    </span>
                </div>
            </div>
        </div>

        <div class="hk-pg-body">
            {{-- Ringkasan kedatangan & keberangkatan hari ini --}}
            <div class="row g-3 mb-3">
                <div class="col-12 col-sm-6">
                    <div class="card card-border mb-0 h-100">
                        <div class="card-body py-3 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fs-7 text-muted">Check-in Hari Ini</div>
                                <div class="fs-3 fw-bold text-success">{{ count($checkInToday) }} kamar</div>
                            </div>
                            <div class="avatar avatar-icon avatar-sm avatar-soft-success avatar-rounded">
                                <span class="initial-wrap"><span class="feather-icon"><i data-feather="log-in"></i></span></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="card card-border mb-0 h-100">
                        <div class="card-body py-3 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fs-7 text-muted">Check-out Hari Ini (Perlu Persiapan Bersih)</div>
                                <div class="fs-3 fw-bold text-danger">{{ count($checkOutToday) }} kamar</div>
                            </div>
                            <div class="avatar avatar-icon avatar-sm avatar-soft-danger avatar-rounded">
                                <span class="initial-wrap"><span class="feather-icon"><i data-feather="log-out"></i></span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Filter Status Kamar --}}
            <div class="row g-2 mb-3">
                <div class="col-6 col-md-4 col-lg-2">
                    <a href="{{ route('staff.housekeeping.index') }}" class="text-decoration-none">
                        <div class="card card-border mb-0 text-center h-100 {{ $status ? '' : 'border-primary bg-primary-light-5' }}">
                            <div class="card-body py-3">
                                <div class="fs-7 text-muted">Semua Kamar</div>
                                <div class="fs-3 fw-bold text-dark mt-1">{{ array_sum($summary) }}</div>
                            </div>
                        </div>
                    </a>
                </div>
                @foreach ($statusLabels as $key => $label)
                    <div class="col-6 col-md-4 col-lg-2">
                        <a href="{{ route('staff.housekeeping.index', ['status' => $key]) }}" class="text-decoration-none">
                            <div class="card card-border mb-0 text-center h-100 {{ $status === $key ? 'border-primary bg-primary-light-5' : '' }}">
                                <div class="card-body py-3">
                                    <x-status-badge :status="$key" />
                                    <div class="fs-3 fw-bold text-dark mt-1">{{ $summary[$key] ?? 0 }}</div>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>

            {{-- Panduan Alur Status Housekeeping --}}
            <div class="card card-border mb-4">
                <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2 fs-8">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="fw-bold text-dark">Alur Status Kamar:</span>
                        <span class="badge badge-soft-primary">1. Sedang Dipakai</span>
                        <span class="text-muted">&rarr;</span>
                        <span class="badge badge-soft-warning">2. Kotor (Pasca Check-out)</span>
                        <span class="text-muted">&rarr;</span>
                        <span class="badge badge-soft-info">3. Sedang Dibersihkan</span>
                        <span class="text-muted">&rarr;</span>
                        <span class="badge badge-soft-success">4. Siap Disewakan</span>
                    </div>
                    <span class="text-muted">Klik tombol status pada setiap kamar untuk memperbarui kondisi.</span>
                </div>
            </div>

            {{-- Grid per lantai --}}
            @forelse ($roomsByFloor as $floor => $rooms)
                <div class="mb-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h6 class="mb-0 text-dark fw-bold">
                            Lantai {{ $floor ?? '—' }}
                            <span class="badge badge-soft-secondary ms-2 fw-normal">{{ $rooms->count() }} unit</span>
                        </h6>
                    </div>
                    <div class="row g-3">
                        @foreach ($rooms as $room)
                            @php
                                $occupant = $occupiedBookings[$room->id] ?? null;
                                $occupantSummary = $occupant
                                    ? $occupant->map(fn ($d) => trim(($d->booking?->customer_name ?? 'Tamu') . ' (' . ($d->booking?->booking_code ?? '-') . ')'))->implode(', ')
                                    : '';
                                $stageStep = match ($room->status) {
                                    'occupied' => 1,
                                    'dirty' => 2,
                                    'cleaning' => 3,
                                    'available' => 4,
                                    default => 0,
                                };
                            @endphp
                            <div class="col-12 col-sm-6 col-md-4 col-xl-3" id="room-card-{{ $room->id }}">
                                <div class="card card-border h-100 mb-0 border-top border-3 {{ $statusAccent[$room->status] ?? '' }}">
                                    <div class="card-body d-flex flex-column">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <div>
                                                <div class="fs-3 fw-bold text-dark lh-1">{{ $room->room_number }}</div>
                                                <div class="fs-8 text-muted mt-1">{{ $room->roomType?->name }}</div>
                                            </div>
                                            <div data-room-badge>
                                                <x-status-badge :status="$room->status" />
                                            </div>
                                        </div>

                                        {{-- Indikator Tahap Status (Dipakai -> Dibersihkan -> Siap Disewakan) --}}
                                        <div class="d-flex gap-1 my-2" title="Tahap kondisi kamar">
                                            <span class="flex-fill rounded-pill {{ $stageStep === 1 ? 'bg-primary' : 'bg-light' }}" style="height:5px;"></span>
                                            <span class="flex-fill rounded-pill {{ $stageStep === 2 ? 'bg-warning' : 'bg-light' }}" style="height:5px;"></span>
                                            <span class="flex-fill rounded-pill {{ $stageStep === 3 ? 'bg-info' : 'bg-light' }}" style="height:5px;"></span>
                                            <span class="flex-fill rounded-pill {{ $stageStep === 4 ? 'bg-success' : ($room->status === 'maintenance' ? 'bg-danger' : 'bg-light') }}" style="height:5px;"></span>
                                        </div>

                                        {{-- Panel Kondisi & Info Tamu --}}
                                        @if ($room->status === 'occupied')
                                            <div class="bg-light rounded p-2 mb-2 fs-8">
                                                <div class="d-flex align-items-center justify-content-between mb-1">
                                                    <span class="badge badge-soft-primary">Sedang Dipakai</span>
                                                    @if (isset($checkOutToday[$room->id]) && count($checkOutToday[$room->id]) > 0)
                                                        <span class="badge badge-soft-warning">Check-out hari ini</span>
                                                    @endif
                                                </div>
                                                @if ($occupant)
                                                    @foreach ($occupant as $detail)
                                                        <div class="text-dark fw-medium text-truncate">
                                                            {{ $detail->booking?->customer_name }}
                                                        </div>
                                                        <div class="text-muted font-monospace">
                                                            {{ $detail->booking?->booking_code }}
                                                        </div>
                                                    @endforeach
                                                @else
                                                    <div class="text-muted">Kamar berstatus terisi oleh tamu.</div>
                                                @endif
                                            </div>
                                        @elseif ($room->status === 'cleaning')
                                            <div class="bg-info bg-opacity-10 rounded p-2 mb-2 fs-8 text-dark">
                                                <span class="fw-medium">Sedang Dibersihkan</span> — tandai siap disewakan setelah pengecekan selesai.
                                            </div>
                                        @elseif ($room->status === 'available')
                                            <div class="bg-success bg-opacity-10 rounded p-2 mb-2 fs-8 text-success">
                                                <span class="fw-medium">Siap Disewakan</span> — kamar tampil &amp; tersedia di katalog publik.
                                            </div>
                                        @elseif ($room->status === 'dirty')
                                            <div class="bg-warning bg-opacity-10 rounded p-2 mb-2 fs-8 text-dark">
                                                <span class="fw-medium">Menunggu Dibersihkan</span> — perlu pembersihan sebelum disewakan kembali.
                                            </div>
                                        @elseif ($room->status === 'maintenance')
                                            <div class="bg-danger bg-opacity-10 rounded p-2 mb-2 fs-8 text-danger">
                                                <span class="fw-medium">Dalam Perbaikan</span> — sementara tidak dijual.
                                            </div>
                                        @endif

                                        @if ($room->status === 'maintenance' && filled($room->notes))
                                            <div class="alert alert-light border py-1 px-2 fs-8 text-danger mb-2">
                                                <strong>Catatan Kerusakan:</strong> {{ $room->notes }}
                                            </div>
                                        @endif

                                        {{-- Area Kontrol Ubah Status Kamar --}}
                                        @if ($canMutate)
                                            <div class="mt-auto pt-3 border-top">
                                                <div class="d-grid gap-2">
                                                    @if ($room->status === 'occupied')
                                                        <button type="button"
                                                            class="btn btn-sm btn-soft-primary fw-medium d-flex align-items-center justify-content-center gap-2 py-2 text-nowrap"
                                                            data-occupied-info
                                                            data-room-number="{{ $room->room_number }}"
                                                            data-room-type="{{ $room->roomType?->name }}"
                                                            data-occupant="{{ $occupantSummary }}"
                                                            data-frontdesk-url="{{ $isAdmin ? route('staff.front-desk.index', ['tab' => 'checkout']) : '' }}"
                                                            data-edit-url="{{ $isAdmin ? route('admin.rooms.edit', $room) : '' }}">
                                                            <span class="feather-icon d-inline-flex"><i data-feather="info" style="width:14px;height:14px;"></i></span>
                                                            <span>Detail Tamu</span>
                                                        </button>
                                                    @else
                                                        @foreach ($actions[$room->status] ?? [] as $action)
                                                            <button type="button"
                                                                class="btn btn-sm {{ $action['class'] }} d-flex align-items-center justify-content-center gap-2 py-2 text-nowrap"
                                                                data-room-status
                                                                data-room-id="{{ $room->id }}"
                                                                data-room-number="{{ $room->room_number }}"
                                                                data-current-label="{{ $statusLabels[$room->status] ?? $room->status }}"
                                                                data-status="{{ $action['status'] }}"
                                                                data-label="{{ $action['label'] }}"
                                                                data-desc="{{ $action['desc'] ?? '' }}"
                                                                @if (! empty($action['note'])) data-needs-note="1" @endif>
                                                                @if (! empty($action['icon']))
                                                                    <span class="feather-icon d-inline-flex">
                                                                        <i data-feather="{{ $action['icon'] }}" style="width:14px;height:14px;"></i>
                                                                    </span>
                                                                @endif
                                                                <span>{{ $action['label'] }}</span>
                                                            </button>
                                                        @endforeach
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="card card-border">
                    <div class="card-body text-center text-muted py-5">
                        Tidak ada kamar pada filter ini.
                    </div>
                </div>
            @endforelse
        </div>
    </div>
@endsection

@if ($canMutate)
@push('scripts')
    <script>
        (function () {
            var csrf = document.querySelector('meta[name="csrf-token"]');
            var token = csrf ? csrf.content : (document.querySelector('input[name="_token"]') || {}).value;

            function submitRoomStatus(button, notes) {
                var roomId = button.dataset.roomId;
                var roomNumber = button.dataset.roomNumber;
                var label = button.dataset.label;
                var originalHtml = button.innerHTML;

                button.disabled = true;
                button.textContent = 'Menyimpan…';

                fetch('{{ url('/housekeeping/rooms') }}/' + roomId + '/status', {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({
                        status: button.dataset.status,
                        notes: notes || null,
                    }),
                })
                    .then(function (response) {
                        return response.json().catch(function () { return {}; })
                            .then(function (body) { return { ok: response.ok, status: response.status, body: body }; });
                    })
                    .then(function (result) {
                        if (!result.ok) {
                            Swal.fire({
                                title: 'Gagal Memperbarui Status',
                                text: result.body.message || 'Status kamar tidak dapat diperbarui. Halaman akan dimuat ulang.',
                                icon: 'error',
                                confirmButtonColor: '#007D88',
                                confirmButtonText: 'Muat Ulang',
                            }).then(function () {
                                window.location.reload();
                            });
                            return;
                        }

                        Swal.fire({
                            title: 'Status Diperbarui',
                            text: 'Kamar ' + roomNumber + ' berhasil diubah (' + label + ').',
                            icon: 'success',
                            timer: 1300,
                            showConfirmButton: false,
                        }).then(function () {
                            window.location.reload();
                        });
                    })
                    .catch(function () {
                        button.disabled = false;
                        button.innerHTML = originalHtml;
                        Swal.fire({
                            title: 'Koneksi Bermasalah',
                            text: 'Tidak dapat terhubung ke server. Silakan coba lagi.',
                            icon: 'error',
                            confirmButtonColor: '#007D88',
                            confirmButtonText: 'Tutup',
                        });
                    });
            }

            // Handler tombol ubah status kamar (Mulai Dibersihkan, Siap Disewakan, Laporkan Kerusakan, Selesai Perbaikan)
            document.querySelectorAll('[data-room-status]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var roomNumber = button.dataset.roomNumber;
                    var label = button.dataset.label;
                    var desc = button.dataset.desc || '';
                    var needsNote = button.dataset.needsNote === '1';

                    if (needsNote) {
                        Swal.fire({
                            title: 'Laporkan Kerusakan Kamar ' + roomNumber,
                            text: desc || 'Tuliskan detail kerusakan agar segera ditangani tim teknisi.',
                            icon: 'warning',
                            input: 'textarea',
                            inputLabel: 'Keterangan Kerusakan',
                            inputPlaceholder: 'Contoh: AC tidak dingin, keran kamar mandi bocor, lampu utama mati...',
                            inputAttributes: {
                                maxlength: 500,
                                rows: 3,
                            },
                            showCancelButton: true,
                            reverseButtons: true,
                            confirmButtonText: 'Kirim Laporan',
                            cancelButtonText: 'Batal',
                            confirmButtonColor: '#dc3545',
                            cancelButtonColor: '#6c757d',
                            inputValidator: function (value) {
                                if (!value || value.trim() === '') {
                                    return 'Mohon tuliskan keterangan kerusakan terlebih dahulu.';
                                }
                            },
                        }).then(function (result) {
                            var confirmed = result && (result.isConfirmed || (result.dismiss === undefined && result.value !== undefined));
                            if (confirmed) {
                                submitRoomStatus(button, String(result.value || '').trim());
                            }
                        });
                        return;
                    }

                    Swal.fire({
                        title: 'Ubah Status Kamar ' + roomNumber + '?',
                        text: desc || ('Ubah status kamar menjadi "' + label + '".'),
                        icon: 'question',
                        showCancelButton: true,
                        reverseButtons: true,
                        confirmButtonText: 'Ya, ' + label,
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#007D88',
                        cancelButtonColor: '#6c757d',
                    }).then(function (result) {
                        var confirmed = result && (result.isConfirmed || (result.dismiss === undefined && result.value === true));
                        if (confirmed) {
                            submitRoomStatus(button, null);
                        }
                    });
                });
            });

            // Handler info kamar yang sedang dipakai (occupied)
            document.querySelectorAll('[data-occupied-info]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var roomNumber = button.dataset.roomNumber;
                    var occupant = button.dataset.occupant;
                    var frontdeskUrl = button.dataset.frontdeskUrl;
                    var editUrl = button.dataset.editUrl;

                    var detailText = occupant
                        ? 'Kamar ' + roomNumber + ' sedang ditempati oleh ' + occupant + '. Status otomatis berubah menjadi Kotor saat tamu check-out di Front Desk.'
                        : 'Kamar ' + roomNumber + ' berstatus Sedang Dipakai. Status otomatis berubah menjadi Kotor setelah proses check-out di Front Desk.';

                    var config = {
                        title: 'Kamar ' + roomNumber + ' Sedang Dipakai',
                        text: detailText,
                        icon: 'info',
                        confirmButtonColor: '#007D88',
                        confirmButtonText: frontdeskUrl ? 'Buka Front Desk Check-out' : 'Mengerti',
                        showCancelButton: Boolean(frontdeskUrl),
                        cancelButtonText: 'Tutup',
                        reverseButtons: true,
                    };

                    if (editUrl) {
                        config.showDenyButton = true;
                        config.denyButtonText = 'Ubah Status Manual (Admin)';
                        config.denyButtonColor = '#6c757d';
                    }

                    Swal.fire(config).then(function (result) {
                        var confirmed = result && (result.isConfirmed || result.value === true);
                        if (confirmed && frontdeskUrl) {
                            window.location.href = frontdeskUrl;
                        } else if (result && result.isDenied && editUrl) {
                            window.location.href = editUrl;
                        }
                    });
                });
            });
        })();
    </script>
@endpush
@endif
