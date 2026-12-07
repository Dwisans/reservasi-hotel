@props([
    'title' => 'Data tidak ditemukan',
    'message' => null,
])

<div class="bg-white rounded-1 p-40 text-center shadow-soft">
    <i class="icofont-search-2 fs-48 id-color d-block mb-3"></i>
    <h4 class="mb-2">{{ $title }}</h4>
    <p class="text-muted mb-0">{{ $message ?? 'Coba ubah tanggal atau filter pencarian Anda.' }}</p>
    @if ($slot->isNotEmpty())
        <div class="mt-3">{{ $slot }}</div>
    @endif
</div>
