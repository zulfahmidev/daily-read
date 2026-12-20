<?php

namespace Tests\Feature;

use Tests\TestCase;

class DeploymentConfigTest extends TestCase
{
    public function test_compose_passes_app_timezone(): void
    {
        $this->assertMatchesRegularExpression('/APP_TIMEZONE:\s*\$\{APP_TIMEZONE/', file_get_contents(base_path('docker-compose.yml')));
    }

    public function test_nginx_access_log_redacts_mcp_token_path(): void
    {
        $http = file_get_contents(base_path('docker/nginx/conf.d/daily-read-log.conf'));
        $server = file_get_contents(base_path('docker/nginx/server-opts.d/daily-read-log.conf'));

        $this->assertStringContainsString('/mcp/[redacted]', $http);
        $this->assertStringNotContainsString('$request ', $http.$server);
        $this->assertStringContainsString('access_log', $server);
        $this->assertStringContainsString('docker/nginx/conf.d/', file_get_contents(base_path('Dockerfile')));
        $this->assertStringContainsString('docker/nginx/server-opts.d/', file_get_contents(base_path('Dockerfile')));
    }
}
