<?php

namespace Tests\Feature;

use Tests\TestCase;

class MetricsEndpointTest extends TestCase
{
    public function test_metrics_endpoint_exposes_prometheus_exposition_format(): void
    {
        $this->get('/api/health');

        $response = $this->get('/metrics');

        $response->assertStatus(200);
        $this->assertStringContainsString('text/plain', (string) $response->headers->get('Content-Type'));
        $response->assertSee('# TYPE http_requests_total counter', false);
        $response->assertSee('laravel_pos_up 1', false);
    }
}
