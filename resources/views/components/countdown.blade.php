@props(['expiresAt' => null])

{{-- Countdown batas bayar (PRD-Frontend §4.5). Sumber waktu: expires_at server. --}}
<span class="fw-bold fs-20" data-countdown="{{ optional($expiresAt)->toIso8601String() }}">--:--:--</span>

@once
    <script>
        // Satu listener untuk semua elemen [data-countdown] di halaman.
        document.addEventListener('DOMContentLoaded', function () {
            function tick() {
                document.querySelectorAll('[data-countdown]').forEach(function (el) {
                    var target = new Date(el.dataset.countdown).getTime();

                    if (!el.dataset.countdown || isNaN(target)) {
                        el.textContent = '--:--:--';
                        return;
                    }

                    var diff = Math.max(0, target - Date.now());
                    var hours = Math.floor(diff / 3600000);
                    var minutes = Math.floor((diff % 3600000) / 60000);
                    var seconds = Math.floor((diff % 60000) / 1000);

                    el.textContent = [hours, minutes, seconds]
                        .map(function (n) { return String(n).padStart(2, '0'); })
                        .join(':');

                    // Merah saat < 15 menit, abu saat habis.
                    el.classList.toggle('text-danger', diff > 0 && diff < 900000);
                    el.classList.toggle('text-muted', diff === 0);
                });
            }

            tick();
            setInterval(tick, 1000);
        });
    </script>
@endonce
