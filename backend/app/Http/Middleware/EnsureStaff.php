<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()?->isStaff()) {
            return response()->json([
                'message' => 'Forbidden. Staff or Admin access required.',
            ], 403);
        }

        return $next($request);
    }
}