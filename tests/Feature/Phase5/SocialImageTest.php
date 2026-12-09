<?php

declare(strict_types=1);

namespace Tests\Feature\Phase5;

use App\Models\Event;
use App\Models\Media;
use App\Services\Seo\SocialImage;
use Illuminate\Support\Facades\Storage;

/** Image sociale 1200×630 par défaut et par entité, validation d'URL absolue (plan 5.2). */
class SocialImageTest extends Phase5TestCase
{
    private function fakeMedia(string $name = 'photo-test'): Media
    {
        Storage::fake('public');
        $img = imagecreatetruecolor(900, 900);
        imagefill($img, 0, 0, (int) imagecolorallocate($img, 120, 40, 200));
        ob_start();
        imagejpeg($img);
        Storage::disk('public')->put("media/img/{$name}-900.jpg", (string) ob_get_clean());

        return Media::factory()->create(['directory' => 'media/img', 'base_name' => $name, 'extension' => 'jpg', 'widths' => [900], 'width' => 900, 'height' => 900, 'mime' => 'image/jpeg', 'checksum' => str_repeat('a', 64), 'alt' => 'Une photo de test']);
    }

    public function test_image_par_defaut_en_1200_par_630(): void
    {
        $default = app(SocialImage::class)->default();
        $this->assertSame(self::BASE.'/assets/img/og-default.jpg', $default['url']);
        [$w, $h] = getimagesize(public_path('assets/img/og-default.jpg'));
        $this->assertSame([1200, 630], [$w, $h]);
    }

    public function test_image_d_entite_recadree_en_1200_par_630(): void
    {
        $media = $this->fakeMedia();
        $result = app(SocialImage::class)->forMedia($media);
        $this->assertSame(self::BASE.'/storage/social/'.$media->uuid.'-aaaaaaaa.jpg', $result['url']);
        $this->assertSame('Une photo de test', $result['alt']);
        $size = getimagesizefromstring(Storage::disk('public')->get('social/'.$media->uuid.'-aaaaaaaa.jpg'));
        $this->assertSame([1200, 630], [$size[0], $size[1]]);
    }

    public function test_og_image_de_l_evenement_dans_la_page(): void
    {
        $media = $this->fakeMedia('og-evenement');
        Event::query()->where('slug', '1er-mars-zero-discrimination')->first()->update(['og_image_media_id' => $media->id]);
        $html = (string) $this->get('/evenements/1er-mars-zero-discrimination')->getContent();
        $this->assertSame(self::BASE.'/storage/social/'.$media->uuid.'-aaaaaaaa.jpg', $this->meta($html, 'property', 'og:image'));
        $this->assertSame('1200', $this->meta($html, 'property', 'og:image:width'));
    }

    public function test_repli_sur_l_image_par_defaut_si_le_fichier_est_absent(): void
    {
        Storage::fake('public');
        $media = Media::factory()->create(['directory' => 'media/img', 'base_name' => 'absent', 'widths' => [640]]);
        $this->assertSame(app(SocialImage::class)->default()['url'], app(SocialImage::class)->forMedia($media)['url']);
        $this->assertSame(app(SocialImage::class)->default()['url'], app(SocialImage::class)->forMedia(null)['url']);
    }

    public function test_validation_d_url_absolue(): void
    {
        $this->assertTrue(SocialImage::isAbsolute('https://exemple.org/a.jpg'));
        $this->assertTrue(SocialImage::isAbsolute('http://exemple.org/a.jpg'));
        foreach (['/a.jpg', 'a.jpg', '//exemple.org/a.jpg', 'javascript:alert(1)', 'ftp://exemple.org/a.jpg', ''] as $bad) {
            $this->assertFalse(SocialImage::isAbsolute($bad), $bad);
        }
    }
}
