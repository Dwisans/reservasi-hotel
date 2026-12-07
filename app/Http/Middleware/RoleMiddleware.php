<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi route berdasarkan `users.role`.
 *
 * Pemakaian di route: `role:admin|receptionist` atau `role:admin,receptionist`.
 * Keduanya didukung karena dokumen kontrak memakai notasi pipa, sedangkan
 * Laravel memecah parameter middleware dengan koma.
 *
 * Sumber: PRD-Backend.md §4, docs/KONTRAK-ROUTING.md §1.
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $allowed = array_filter(array_map('trim', explode('|', implode(',', $roles))));

        $user = $request->user();

        // Belum login atau role tidak diizinkan → 403, bukan redirect,
        // supaya tidak membocorkan keberadaan halaman staf.
        if (! $user || ! in_array($user->role, $allowed, true)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
