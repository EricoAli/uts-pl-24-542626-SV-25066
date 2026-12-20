<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class MetricsController extends Controller
{
    public function __invoke(): Response
    {
        $path = storage_path('framework/metrics_requests.json');
        $data = [];
        if (file_exists($path)) {
            $raw = @file_get_contents($path);
            $decoded = $raw ? json_decode($raw, true) : [];
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }

        $lines = [
            '# HELP http_requests_total Total number of HTTP requests handled by Laravel POS.',
            '# TYPE http_requests_total counter',
        ];

        if (empty($data)) {
            $lines[] = 'http_requests_total{method="GET",status="200"} 0';
        } else {
            foreach ($data as $key => $count) {
                [$method, $status] = array_pad(explode('|', $key, 2), 2, '200');
                $lines[] = sprintf(
                    'http_requests_total{method="%s",status="%s"} %d',
                    addslashes($method),
                    addslashes($status),
                    (int) $count
                );
            }
        }

        $lines[] = '# HELP laravel_pos_up Availability status of the Laravel POS application.';
        $lines[] = '# TYPE laravel_pos_up gauge';
        $lines[] = 'laravel_pos_up 1';

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; version=0.0.4; charset=utf-8',
        ]);
    }
}
