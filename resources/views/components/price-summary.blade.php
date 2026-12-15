@props([
    'nights' => [],
    'rooms' => 1,
    'available' => null,
])

@php
    $total = array_sum(array_column($nights, 'price')) * max(1, (int) $rooms);
@endphp

{{-- Ringkasan biaya kamar pada sidebar detail (belum termasuk add-on/pajak). --}}
<div class="bg-white rounded-1 p-4 shadow-soft">
    @if ($available !== null)
        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <span class="fs-14 fw-600 text-dark">Ketersediaan</span>
            <span class="badge {{ $available > 0 ? 'bg-success' : 'bg-danger' }} px-3 py-2 fs-12">
                {{ $available > 0 ? 'Sisa ' . $available . ' kamar' : 'Kamar habis' }}
            </span>
        </div>
    @endif

    @if ($nights === [])
        <p class="fs-14 text-muted mb-0">Pilih tanggal menginap untuk melihat total biaya kamar.</p>
    @else
        <table class="table table-sm fs-14 mb-3">
            <tbody>
                @foreach ($nights as $night)
                    <tr>
                        <td class="text-muted">
                            {{ \Illuminate\Support\Carbon::parse($night['date'])->locale('id')->translatedFormat('d M Y') }}
                        </td>
                        <td class="text-end fw-600">Rp {{ number_format($night['price'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="d-flex justify-content-between fs-14 text-muted">
            <span>Kamar × {{ max(1, (int) $rooms) }}</span>
            <span>× {{ max(1, (int) $rooms) }}</span>
        </div>
        <div class="d-flex justify-content-between align-items-center border-top pt-3 mt-2">
            <span class="fw-600 text-dark">Total kamar</span>
            <span class="fw-bold fs-20 id-color">Rp {{ number_format($total, 0, ',', '.') }}</span>
        </div>
        <small class="text-muted d-block mt-2">Belum termasuk add-on dan pajak; total akhir tampil di checkout.</small>
    @endif
</div>
