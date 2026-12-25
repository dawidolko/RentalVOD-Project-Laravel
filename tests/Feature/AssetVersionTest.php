<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every stylesheet and script of a page carries the hash of its content, so a new release is never shown with the
 * files a browser kept from the old one.
 */
class AssetVersionTest extends TestCase
{
    use RefreshDatabase;

    public function test_styles_and_scripts_carry_the_hash_of_their_content(): void
    {
        $html = $this->get('/regulamin')->assertOk()->getContent();

        preg_match_all('~(?:href|src)="([^"]+\.(?:css|js)(?:\?[^"]*)?)"~', $html, $found);
        $this->assertNotEmpty($found[1]);

        foreach ($found[1] as $url) {
            $file = public_path(ltrim((string) parse_url($url, PHP_URL_PATH), '/'));
            $this->assertStringEndsWith('?v='.substr(md5_file($file), 0, 10), $url);
        }
    }

    public function test_no_view_links_a_file_without_a_version(): void
    {
        $views = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS));

        foreach ($views as $view) {
            $this->assertDoesNotMatchRegularExpression(
                '~\basset\([\'"][^\'"]+\.(?:css|js)[\'"]|(?:href|src)="/[^"{]+\.(?:css|js)"~',
                file_get_contents($view->getPathname()),
                $view->getPathname(),
            );
        }
    }
}
