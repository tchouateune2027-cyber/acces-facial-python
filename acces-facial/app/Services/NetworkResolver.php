<?php

namespace App\Services;

use Illuminate\Http\Request;

class NetworkResolver
{
    public function resolve(Request $request = null): array
    {
        $accessPoint = $this->detectAccessPoint($request);
        $default = config('network.access_points.default', []);
        $addresses = config("network.access_points.{$accessPoint}", []);

        return array_merge($default, $addresses);
    }

    public function get(string $key, Request $request = null): mixed
    {
        $addresses = $this->resolve($request);

        return $addresses[$key] ?? null;
    }

    public function detectAccessPoint(Request $request = null): string
    {
        $default = config('network.default_access_point', 'default');
        $prefixMap = config('network.access_point_map', []);

        if ($request === null) {
            return $default;
        }

        $ip = $request->ip();
        if (!is_string($ip) || $ip === '') {
            return $default;
        }

        foreach ($prefixMap as $prefix => $accessPoint) {
            if (str_starts_with($ip, $prefix)) {
                return $accessPoint;
            }
        }

        return $default;
    }
}
