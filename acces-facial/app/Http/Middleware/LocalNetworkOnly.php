<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LocalNetworkOnly
{
    private const ALLOWED = ['127.', '::1', '192.168.', '10.', '172.16.'];

    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->ip();
        foreach (self::ALLOWED as $prefix) {
            if (str_starts_with($ip, $prefix)) return $next($request);
        }
        return response()->json([
            'success' => false,
            'message' => 'Accès refusé — réseau local uniquement.',
        ], 403);
    }
}
