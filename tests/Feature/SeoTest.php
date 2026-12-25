<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Movie;
use App\Support\Seo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The search-facing contract of the public pages: robots.txt, the document
 * language, one address per page, canonical handling of the catalogue and
 * structured data that cannot break out of its script tag.
 */
class SeoTest extends TestCase
{
    use RefreshDatabase;

    private function movie(array $overrides = []): Movie
    {
        $category = Category::query()->firstOrCreate(['species' => 'Dramat']);

        return Movie::query()->create(array_merge([
            'title' => 'Film testowy',
            'description' => 'Opis filmu testowego. Drugie zdanie opisu.',
            'category_id' => $category->id,
            'director' => 'Reżyser Testowy',
            'release_year' => 2020,
            'duration' => 120,
            'rate' => 7.5,
            'img_path' => 'img/test.jpg',
            'video_path' => 'video/test.mp4',
            'price_day' => 9.99,
            'available' => 'dostępny',
        ], $overrides));
    }

    /** @return string[] */
    private function jsonLdBlocks(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return $m[1];
    }

    public function test_robots_txt_names_the_sitemap_with_a_full_url(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Sitemap: '.route('sitemap'), false);

        $this->assertMatchesRegularExpression('#^https?://#', route('sitemap'));
    }

    public function test_shared_links_show_a_picture_that_exists(): void
    {
        [$width, $height] = getimagesize(public_path('og-image.jpg'));
        $this->assertSame([1200, 630], [$width, $height]);

        $this->get('/')->assertOk()
            ->assertSee('<meta property="og:image" content="'.asset('og-image.jpg').'">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('property="og:image:alt"', false);

        $this->get('/movie/'.$this->movie()->id)->assertOk()
            ->assertSee('<meta property="og:image" content="'.asset('storage/img/test.jpg'), false)
            ->assertDontSee('og:image:width', false);
    }

    public function test_pages_are_served_in_polish(): void
    {
        $this->get('/')->assertOk()->assertSee('<html lang="pl"', false);
    }

    public function test_home_has_one_address(): void
    {
        $this->get('/home')->assertStatus(301)->assertRedirect('/');
    }

    public function test_filtered_catalogue_is_noindexed_and_canonical_to_the_catalogue(): void
    {
        $this->movie();

        $this->get('/movies?sort_by=rate1')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<link rel="canonical" href="'.route('movies.index').'">', false);

        $this->get('/movies')
            ->assertSee('<meta name="robots" content="index, follow">', false)
            ->assertSee('"@type":"ItemList"', false);
    }

    public function test_sitemap_dates_every_url(): void
    {
        $this->movie();
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertSame(substr_count($xml, '<url>'), substr_count($xml, '<lastmod>'));
    }

    public function test_a_script_tag_in_a_title_cannot_escape_the_json_ld_block(): void
    {
        $hostile = '</script><script>alert(1)</script>';
        $movie = $this->movie(['title' => $hostile, 'description' => $hostile]);

        $html = $this->get('/movie/'.$movie->id)->assertOk()->getContent();
        $blocks = $this->jsonLdBlocks($html);

        $this->assertNotEmpty($blocks);
        foreach ($blocks as $block) {
            $this->assertStringNotContainsStringIgnoringCase('</script', $block);
            $this->assertIsArray(json_decode($block, true, flags: JSON_THROW_ON_ERROR));
        }
        $this->assertStringContainsString('"@type":"Movie"', $html);
    }

    public function test_seo_helper_lengths(): void
    {
        $title = Seo::title('Regulamin', ['zasady wypożyczalni filmów online']);
        $this->assertGreaterThanOrEqual(50, mb_strlen($title));
        $this->assertLessThanOrEqual(60, mb_strlen($title));

        $description = Seo::description('Krótki opis strony z filmami do wypożyczenia online, z cenami, oceną i długością każdego filmu w katalogu.');
        $this->assertGreaterThanOrEqual(140, mb_strlen($description));
        $this->assertLessThanOrEqual(160, mb_strlen($description));

        $this->assertStringNotContainsString('</script', Seo::jsonLd(['x' => '</script>']));
    }
}
