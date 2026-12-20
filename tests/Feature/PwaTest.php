<?php

namespace Tests\Feature;

use Tests\TestCase;

class PwaTest extends TestCase
{
    public function test_manifest_is_installable(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('Daily Read', $manifest['name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/', $manifest['start_url']);
        // System bars use the page background, not the orange brand colour.
        $this->assertSame('#FAFAF9', $manifest['theme_color']);
        $this->assertSame('#FAFAF9', $manifest['background_color']);

        $sizes = collect($manifest['icons'])->pluck('sizes')->all();
        $this->assertContains('192x192', $sizes);
        $this->assertContains('512x512', $sizes);
        $this->assertTrue(collect($manifest['icons'])->contains(fn ($i) => ($i['purpose'] ?? '') === 'maskable'));

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }

    public function test_service_worker_and_offline_page_exist(): void
    {
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
    }

    public function test_layout_links_manifest(): void
    {
        $this->get('/login')->assertSee('rel="manifest" href="/manifest.json"', false);
    }

    public function test_service_worker_never_caches_auth_pages_and_clears_pages_on_auth_changes(): void
    {
        $sw = file_get_contents(public_path('sw.js'));

        $this->assertMatchesRegularExpression("/AUTH_PATHS = \\[[^\\]]*'\\/register'/", $sw);
        $this->assertMatchesRegularExpression("/AUTH_PATHS = \\[[^\\]]*'\\/login'/", $sw);
        $this->assertStringContainsString("request.method === 'POST' && AUTH_PATHS.includes(url.pathname)", $sw);
    }
}
