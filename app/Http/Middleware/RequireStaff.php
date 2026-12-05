<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireStaff
{
    public function handle(Request $request, Closure $next, string $mode = 'active'): Response
    {
        abort_unless($request->user()?->is_staff, 403, 'Akses ini dikhaskan untuk petugas.');
        abort_if($mode === 'active' && $request->user()->must_change_password, 403, 'Tukar kata laluan sementara anda dahulu.');

        return $next($request);
    }
}
