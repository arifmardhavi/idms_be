<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;

class EnsureFileAccess
{
    /**
     * Link file dibuka langsung oleh browser, jadi token bisa datang dari
     * header Authorization (fetch) maupun cookie (navigasi biasa). Keduanya
     * dicoba terpisah: header yang kedaluwarsa tidak boleh menghalangi cookie
     * yang masih valid. Parameter permission boleh berisi beberapa permission
     * dipisah "|" dan user cukup memiliki salah satunya (OR).
     *
     * Semua kegagalan sengaja jadi 404 agar eksistensi file tidak bisa
     * diketahui pihak yang tidak berhak.
     */
    public function handle(Request $request, Closure $next, ?string $permissions = null)
    {
        $required = $permissions === null || $permissions === ''
            ? []
            : array_values(array_filter(explode('|', $permissions), fn ($permission) => $permission !== ''));

        $tokens = array_filter(
            [$request->bearerToken(), $request->cookie(config('file_access.cookie'))],
            fn ($token) => is_string($token) && $token !== ''
        );

        foreach ($tokens as $token) {
            try {
                $user = JWTAuth::setToken($token)->authenticate();
            } catch (\Throwable $exception) {
                continue;
            }

            if (!$user || $user->status != 1) {
                continue;
            }

            if ($required !== [] && !$this->hasAnyPermission($user, $required)) {
                continue;
            }

            return $next($request);
        }

        abort(404);
    }

    private function hasAnyPermission($user, array $required): bool
    {
        if (in_array($user->username, config('file_access.superusers'), true)) {
            return true;
        }

        return $user->hak_akses()
            ->whereHas('hak_akses', function ($query) use ($required) {
                $query->whereIn('hak_akses', $required);
            })
            ->exists();
    }
}
