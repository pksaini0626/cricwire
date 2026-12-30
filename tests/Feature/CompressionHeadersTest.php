<?php

namespace Tests\Feature;

use App\Services\Cricket\StaticJsonCacheWriter;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class CompressionHeadersTest extends TestCase
{
    public function test_homepage_returns_a_compressible_html_content_type_without_no_transform(): void
    {
        $response = $this->get('/');

        $contentType = strtolower((string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('text/html', $contentType);

        $cacheControl = strtolower((string) $response->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('no-transform', $cacheControl);
    }

    public function test_sample_json_endpoint_returns_a_compressible_json_content_type_without_no_transform(): void
    {
        $response = $this->get('/api/firebase/config');

        $this->assertSame(200, $response->getStatusCode());

        $contentType = strtolower((string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('application/json', $contentType);

        $cacheControl = strtolower((string) $response->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('no-transform', $cacheControl);
    }

    public function test_static_json_cache_headers_use_application_json_charset_and_compressible_cache_control(): void
    {
        $this->assertTrue(StaticJsonCacheWriter::ensureHeadersFile());

        $htaccess = File::get(StaticJsonCacheWriter::getStorageDir() . '/.htaccess');

        $this->assertStringContainsString('AddType application/json .json', $htaccess);
        $this->assertStringContainsString('AddCharset UTF-8 .json', $htaccess);
        $this->assertStringContainsString('Cache-Control "public, max-age=60', $htaccess);
        $this->assertStringNotContainsString('no-transform', strtolower($htaccess));
    }

    public function test_root_htaccess_enables_brotli_and_gzip_for_html_css_js_json_and_svg(): void
    {
        $htaccess = File::get(public_path('.htaccess'));

        $this->assertStringContainsString('mod_brotli.c', $htaccess);
        $this->assertStringContainsString('BROTLI_COMPRESS', $htaccess);
        $this->assertStringContainsString('mod_deflate.c', $htaccess);
        $this->assertStringContainsString('DEFLATE', $htaccess);

        foreach (['text/html', 'text/css', 'application/javascript', 'application/json', 'image/svg+xml'] as $type) {
            $this->assertStringContainsString($type, $htaccess);
        }

        $this->assertStringNotContainsString('no-transform', strtolower($htaccess));
    }
}
