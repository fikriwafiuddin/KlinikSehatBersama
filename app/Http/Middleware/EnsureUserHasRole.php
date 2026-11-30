<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): SymfonyResponse  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): SymfonyResponse
    {
        $allowedRoles = array_filter(
            array_map(fn (string $role): ?UserRole => UserRole::tryFrom($role), $roles),
        );

        /** @var User|null $user */
        $user = $request->user();

        if ($user === null || $user->peran === null || ! in_array($user->peran, $allowedRoles, true)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Anda tidak memiliki akses ke halaman tersebut.',
            ]);

            return to_route('dashboard');
        }

        return $next($request);
    }
}
