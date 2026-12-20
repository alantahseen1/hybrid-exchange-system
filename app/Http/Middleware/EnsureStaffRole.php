<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $staff = Auth::guard('web')->user();

        abort_unless(
            $staff !== null
                && $staff->role !== null
                && in_array($staff->role->name, $roles, true),
            Response::HTTP_FORBIDDEN,
        );

        return $next($request);
    }
}
