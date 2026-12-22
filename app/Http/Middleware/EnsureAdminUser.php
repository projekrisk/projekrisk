<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Silakan masuk sebagai admin terlebih dahulu.',
            ], 401);
        }

        if (($user->role ?? 'user') !== 'admin') {
            return response()->json([
                'message' => 'Akses ditolak. Halaman ini khusus untuk admin.',
            ], 403);
        }

        return $next($request);
    }
}
