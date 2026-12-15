@extends('admin.layouts.app')

@section('content')
    @php
        $statusLabels = [
            'available' => 'Tersedia',
            'occupied' => 'Terisi',
            'dirty' => 'Kotor',
            'cleaning' => 'Dibersihkan',
            'maintenance' => 'Perbaikan',
        ];
        // Aksi cepat yang sah dari tiap status (docs/KONTRAK-DATA.md §6.3).
        $actions = [
            'dirty' => [['status' => 'cleaning', 'label' => 'Mulai Bersihkan', 'class' => 'btn-primary']],
            'cleaning' => [
                ['status' => 'available', 'label' => 'Selesai Bersihkan', 'class' => 'btn-success'],
                ['status' => 'maintenance', 'label' => 'Laporkan Kerusakan', 'class' => 'btn-outline-danger', 'note' => true],
            ],
            'available' => [
                ['status' => 'maintenance', 'label' => 'Laporkan Kerusakan', 'class' => 'btn-outline-danger', 'note' => true],
            ],
            'maintenance' => [['status' => 'available', 'label' => 'Selesai Perbaikan', 'class' => 'btn-success']],
            'occupied' => [],
        ];

            $today = now()->toDateString();
            $checkInToday = [];
            $checkOutToday = [];
            foreach (\App\Models\BookingDetail::with('booking')
                ->join('bookings', 'bookings.id', '=', 'booking_details.booking_id')
                ->whereNotNull('booking_details.room_id')
                ->get() as $detail) {
                if ($detail->booking->check_in_date === $today) {
                    $checkInToday[$detail->room_id][] = $detail->booking;
                }
                if ($detail->booking->check_out_date === $today) {
                    $checkOutToday[$detail->room_id][] = $detail->booking;
                }
            }
        @endphp

    <div class="container-xxl">
        <div class="hk-pg-header pt-7">
            <div class="d-flex flex-wrap justify-content-between align-items-end">
                <div>
                    <h1 class="pg-title">Papan Status Kamar</h1>
                    <p>Perbarui kondisi fisik kamar. Perubahan langsung tersimpan dan tercatat di log.</p>
                </div>
                <span class="fs-7 text-muted">Diperbarui {{ now()->translatedFormat('d M Y H:i') }}</span>
            </div>
        </div>

        <div class="hk-pg-body">
            {{-- Ringkasan --}}
            <div class="row g-2 mb-3">
                <div class="col">
                    <a href="{{ route('staff.housekeeping.index') }}" class="text-decoration-none">
                        <div class="card card-border mb-0 text-center {{ $status ? '' : 'border-primary' }}">
                            <div class="card-body py-3">
                                <div class="fs-7 text-muted">Semua Kamar</div>
                                <div class="fs-4 fw-medium text-dark">{{ array_sum($summary) }}</div>
                            </div>
                        </div>
                    </a>
                </div>
                @foreach ($statusLabels as $key => $label)
                    <div class="col">
                        <a href="{{ route('staff.housekeeping.index', ['status' => $key]) }}" class="text-decoration-none">
                            <div class="card card-border mb-0 text-center {{ $status === $key ? 'border-primary' : '' }}">
                                <div class="card-body py-3">
                                    <x-status-badge :status="$key" />
                                    <div class="fs-4 fw-medium text-dark mt-2">{{ $summary[$key] ?? 0 }}</div>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
                    {{-- Ringkasan kedatangan & keberangkatan hari ini --}}
                    <div class="col">
                        <div class="card card-border mb-0 text-center border-success">
                            <div class="card-body py-3">
                                <div class="fs-7 text-muted text-success">Check-in Hari Ini</div>
                                <div class="fs-4 fw-medium text-success">{{ count($checkInToday) }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="card card-border mb-0 text-center border-danger">
                            <div class="card-body py-3">
                                <div class="fs-7 text-muted text-danger">Check-out Hari Ini</div>
                                <div class="fs-4 fw-medium text-danger">{{ count($checkOutToday) }}</div>
                            </div>
                        </div>
                    </div>
                </div>

            {{-- Grid per lantai --}}
            @forelse ($roomsByFloor as $floor => $rooms)
                <div class="mb-4">
                    <h6 class="text-muted mb-2">Lantai {{ $floor ?? '—' }}</h6>
                    <div class="row g-3">
                        @foreach ($rooms as $room)
                            <div class="col-6 col-md-4 col-xl-3" id="room-card-{{ $room->id }}">
                                <div class="card card-border h-100 mb-0">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <div class="fs-4 fw-medium text-dark lh-1">{{ $room->room_number }}</div>
                                                <div class="fs-8 text-muted">{{ $room->roomType?->name }}</div>
                                                {{-- Info tamu saat kamar terisi --}}
                                                @php($occupant = $occupiedBookings[$room->id] ?? null)
                                                @if ($occupant && $room->status === 'occupied')
                                                    <div class="mt-1 fs-7 text-primary">
                                                        <span class="badge bg-primary text-white">{{ count($occupant) }} Tamu</span>
                                                        @foreach ($occupant as $detail)
                                                            <div class="fs-8 text-truncate">
                                                                {{ $detail->booking?->customer_name }} · {{ $detail->booking?->booking_code }}
                                                            </div>
                                                        @endforeach
                                                        @if (isset($checkOutToday[$room->id]) && count($checkOutToday[$room->id]) > 0)
                                                            <div class="fs-8 text-warning">
                                                                {{ count($checkOutToday[$room->id]) }} check-out hari ini
                                                            </div>
                                                        @endif
                                                    </div>
                                                @elseif ($room->status === 'available')
                                                    <div class="fs-8 text-success">
                                                        Kamar kembali ke katalog setelah status tersedia.
                                                    </div>
                                                @endif
                                            </div>
                                            <div data-room-badge>
                                                <x-status-badge :status="$room->status" />
                                            </div>
                                        </div>

                                        @if (filled($room->notes))
                                            <div class="fs-8 text-muted mb-2">{{ $room->notes }}</div>
                                        @endif

                                        <div class="d-grid gap-2 mt-3">
                                            @forelse ($actions[$room->status] ?? [] as $action)
                                                <button type="button"
                                                    class="btn btn-sm {{ $action['class'] }}"
                                                    data-room-status
                                                    data-room-id="{{ $room->id }}"
                                                    data-room-number="{{ $room->room_number }}"
                                                    data-status="{{ $action['status'] }}"
                                                    data-label="{{ $action['label'] }}"
                                                    @if (! empty($action['note'])) data-needs-note="1" @endif>
                                                    {{ $action['label'] }}
                                                </button>
                                            @empty
                                                <span class="fs-8 text-muted text-center">
                                                    {{ $room->status === 'occupied' ? 'Menunggu check-out tamu.' : 'Tidak ada aksi.' }}
                                                </span>
                                            @endforelse
                                        </div>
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

    <div class="toast-container position-fixed bottom-0 end-0 p-3" id="roomToastWrap"></div>
@endsection

@push('scripts')
    <script>
        (function () {
            var csrf = document.querySelector('meta[name="csrf-token"]');
            // Layout admin tidak memuat meta csrf; ambil dari form logout di topbar.
            var token = csrf ? csrf.content : (document.querySelector('input[name="_token"]') || {}).value;

            function toast(message, isError) {
                var wrap = document.getElementById('roomToastWrap');
                var el = document.createElement('div');
                el.className = 'toast align-items-center border-0 ' + (isError ? 'text-bg-danger' : 'text-bg-success');
                el.setAttribute('role', 'alert');
                el.innerHTML = '<div class="d-flex"><div class="toast-body">' + message +
                    '</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button></div>';
                wrap.appendChild(el);
                new bootstrap.Toast(el, { delay: 2500 }).show();
            }

            document.querySelectorAll('[data-room-status]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var notes = null;

                    if (button.dataset.needsNote) {
                        notes = window.prompt('Keterangan kerusakan kamar ' + button.dataset.roomNumber + ':');
                        if (notes === null || notes.trim() === '') {
                            return;
                        }
                    }

                    var roomId = button.dataset.roomId;
                    var label = button.dataset.label;
                    var original = button.textContent;
                    button.disabled = true;
                    button.textContent = 'Menyimpan…';

                    fetch('{{ url('/housekeeping/rooms') }}/' + roomId + '/status', {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                        body: JSON.stringify({ status: button.dataset.status, notes: notes }),
                    })
                        .then(function (response) {
                            return response.json().catch(function () { return {}; })
                                .then(function (body) { return { ok: response.ok, status: response.status, body: body }; });
                        })
                        .then(function (result) {
                            if (!result.ok) {
                                toast(result.body.message || 'Gagal memperbarui status kamar.', true);
                                setTimeout(function () { window.location.reload(); }, 1200);
                                return;
                            }

                            toast('Kamar ' + button.dataset.roomNumber + ': ' + label.toLowerCase() + ' berhasil.');
                            setTimeout(function () { window.location.reload(); }, 700);
                        })
                        .catch(function () {
                            toast('Koneksi bermasalah. Silakan coba lagi.', true);
                            button.disabled = false;
                            button.textContent = original;
                        });
                });
            });
        })();
    </script>
@endpush
