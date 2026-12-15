@props([
    'title' => 'Data tidak ditemukan',
    'message' => null,
])

<div class="bg-white rounded-1 p-40 text-center shadow-soft border border-light">
    <span class="circle bg-color-op-2 d-inline-flex align-items-center justify-content-center mb-3"
        style="width:72px;height:72px;">
        <i class="icofont-search-2 fs-32 id-color"></i>
    </span>
    <h4 class="mb-2">{{ $title }}</h4>
    <p class="text-muted mb-0 mx-auto" style="max-width: 460px;">
        {{ $message ?? 'Coba ubah tanggal atau filter pencarian Anda.' }}
    </p>
    @if ($slot->isNotEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
