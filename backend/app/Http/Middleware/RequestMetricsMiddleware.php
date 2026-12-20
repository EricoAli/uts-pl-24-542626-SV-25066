<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequestMetricsMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is('metrics')) {
            return $response;
        }

        $path = storage_path('framework/metrics_requests.json');
        $dir = dirname($path);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $fp = @fopen($path, 'c+');
        if ($fp !== false) {
            if (flock($fp, LOCK_EX)) {
                $raw = stream_get_contents($fp);
                $data = $raw ? json_decode($raw, true) : [];
                if (! is_array($data)) {
                    $data = [];
                }
                $key = strtoupper($request->method()).'|'.$response->getStatusCode();
                $data[$key] = ($data[$key] ?? 0) + 1;
                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, json_encode($data));
                fflush($fp);
                flock($fp, LOCK_UN);
            }
            fclose($fp);
        }

        return $response;
    }
}
