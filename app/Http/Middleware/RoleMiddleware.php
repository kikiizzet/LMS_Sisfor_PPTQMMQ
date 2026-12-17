<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user || !in_array($user->role ?? 'admin', $roles, true)) {
            if ($user && ($user->role ?? '') === 'kepala_pesantren') {
                return redirect()->route('admin.spk.index')
                    ->with('error', 'Akses dibatasi: Kepala Pesantren hanya dapat melihat hasil SPK Fuzzy-SAW.');
            }
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        return $next($request);
    }
}
