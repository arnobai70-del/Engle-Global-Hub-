<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SiteImagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_site_photo_is_webp_under_300kb_and_credited(): void
    {
        $credits = (string) file_get_contents(base_path('docs/IMAGE_CREDITS.md'));
        $files = glob(public_path('images/{malaysia,singapore,pages,polish,home,study}/*'), GLOB_BRACE);

        $this->assertNotEmpty($files);
        foreach ($files as $file) {
            $name = 'public/images/'.basename(dirname($file)).'/'.basename($file);
            $this->assertStringEndsWith('.webp', $file);
            $this->assertSame('image/webp', getimagesize($file)['mime'] ?? null, $name);
            $this->assertLessThan(300 * 1000, filesize($file), $name.' is over 300 KB');
            $original = str_replace('-mobile.webp', '.webp', $name);
            $this->assertFileExists(base_path($original), $name.' is a smaller copy of nothing');
            $this->assertStringContainsString('`'.$original.'`', $credits, $name.' has no credit');
        }
        $this->assertStringContainsString('Unsplash License', $credits);
    }

    public function test_homepage_hero_shows_a_person_in_front_of_kuala_lumpur(): void
    {
        $html = (string) $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('<img  src="'.asset('images/home/hero-kuala-lumpur.webp').'"', $html);
        $this->assertStringContainsString('<img  src="'.asset('images/home/hero-student.webp').'" alt="A young man with a backpack and books"', $html);
        $this->assertStringContainsString('<meta property="og:image" content="'.asset('images/malaysia/petronas-towers-night.webp').'">', $html);
    }

    public function test_public_pages_use_only_local_credited_photos(): void
    {
        foreach (['home', 'consultancy.malaysia', 'consultancy.singapore', 'why-us', 'about', 'consultancy.guides.index', 'consultancy.malaysia.guides.index'] as $page) {
            $this->assertStringNotContainsString('images.unsplash.com', (string) $this->get(route($page))->assertOk()->getContent(), $page);
        }
        $this->assertStringNotContainsString('images.unsplash.com', (string) file_get_contents(public_path('css/egh-sg.css')));
    }
}
