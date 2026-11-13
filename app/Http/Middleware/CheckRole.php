<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Memeriksa apakah user yang sedang login memiliki salah satu role yang diizinkan.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles  Daftar role yang diizinkan (contoh: 'admin', 'operator')
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        // 1. Cek apakah pengguna sudah login (Authenticated)
        if (!$request->user()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated: Silakan login terlebih dahulu.',
                ], 401);
            }

            return redirect()->route('login');
        }

        // 2. Cek apakah role pengguna ada di dalam daftar role yang diizinkan
        $userRole = $request->user()->role;
        if (!in_array($userRole, $roles, true)) {
            // Jika request melalui REST API, kembalikan HTTP 403 Forbidden format JSON
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Forbidden: Anda tidak memiliki wewenang (role) untuk mengakses resource ini.',
                    'your_role' => $userRole,
                    'required_roles' => $roles,
                ], 403);
            }

            // Jika melalui Web Browser, tampilkan halaman error HTTP 403 standar
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk membuka halaman ini.');
        }

        return $next($request);
    }
}