<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tolak (403) request dari user yang tidak punya permission route ini.
 * Dipasang di route, contoh ->middleware('permission:drivers:create').
 */
class EnsureUserHasPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        abort_unless($user?->allows($permission), 403, 'Anda tidak memiliki akses untuk aksi ini.');

        return $next($request);
    }
}
