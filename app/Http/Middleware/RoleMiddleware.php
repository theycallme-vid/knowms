<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles  Nama-nama role yang diizinkan, dipisah koma
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // Ambil user yang sedang login
        $user = $request->user();

        // Pastikan unit / user sudah login dan akunnya aktif
        if (!$user || !$user->is_active) {
            if ($user) {
                \Illuminate\Support\Facades\Auth::logout();
            }
            abort(403, 'Akun Anda tidak aktif atau Anda belum login.');
        }

        // Pastikan unit / fakultas staf tidak sedang dinonaktifkan (kecuali Super Admin)
        $user->loadMissing('direktorat');
        if (!$user->isAdmin() && $user->direktorat && !$user->direktorat->is_active) {
            \Illuminate\Support\Facades\Auth::logout();
            abort(403, 'Unit / Fakultas akun Anda sedang dinonaktifkan.');
        }

        // Cek apakah role user ada di dalam daftar role yang diizinkan
        if (!in_array($user->getRoleName(), $roles, true)) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        // Lolos pengecekan, lanjutkan request
        return $next($request);
    }
}
