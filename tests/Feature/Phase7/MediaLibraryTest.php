<?php

declare(strict_types=1);

namespace Tests\Feature\Phase7;

use App\Jobs\GenerateMediaVariants;
use App\Livewire\Admin\Media\Library;
use App\Models\Event;
use App\Models\Media;
use App\Services\Media\MediaLibrary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/** TP-ADM-04 : médiathèque (alt et titre obligatoires, EXIF supprimé, variantes en file, usages). */
class MediaLibraryTest extends Phase7TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function jpegWithExif(): UploadedFile
    {
        $im = imagecreatetruecolor(2000, 1000);
        imagefill($im, 0, 0, imagecolorallocate($im, 90, 40, 180));
        ob_start();
        imagejpeg($im);
        $jpeg = (string) ob_get_clean();
        // Insère un segment APP1 « Exif » factice (position GPS) juste après le SOI
        $exif = "Exif\0\0".str_repeat('GPS-SECRET-', 6);
        $segment = "\xFF\xE1".pack('n', strlen($exif) + 2).$exif;
        $jpeg = substr($jpeg, 0, 2).$segment.substr($jpeg, 2);

        return UploadedFile::fake()->createWithContent('Photo Atelier été.jpg', $jpeg);
    }

    public function test_upload_without_alt_or_title_is_refused(): void
    {
        Livewire::actingAs($this->editor())->test(Library::class)->call('openUpload')->set('upload', $this->jpegWithExif())
            ->call('save')->assertHasErrors(['form.alt', 'form.title']);
        $this->assertSame(0, Media::query()->where('base_name', 'like', 'photo-atelier%')->count());
    }

    public function test_upload_reencodes_strips_metadata_and_queues_variants(): void
    {
        Queue::fake();
        $t = Livewire::actingAs($this->editor())->test(Library::class)->call('openUpload')->set('upload', $this->jpegWithExif())
            ->set('form.alt', 'Participants à un atelier')->set('form.title', 'Atelier de test')->set('form.collection', 'event')->call('save')->assertHasNoErrors();
        $media = Media::query()->where('title', 'Atelier de test')->firstOrFail();
        $this->assertSame('webp', $media->extension);
        $this->assertSame(1600, $media->width);
        $this->assertSame([1600], $media->widths);
        $this->assertTrue($media->isReadyForPublic());
        $file = Storage::disk('public')->get($media->path(1600));
        $this->assertStringNotContainsString('GPS-SECRET', $file);
        $this->assertStringNotContainsString('Exif', substr($file, 0, 2000));
        Queue::assertPushed(GenerateMediaVariants::class);

        (new GenerateMediaVariants($media->id))->handle(app(MediaLibrary::class));
        $this->assertSame([320, 640, 960, 1280, 1600], $media->fresh()->widths);
        $this->assertTrue(Storage::disk('public')->exists($media->path(640)));
        $t->assertSee('Atelier de test');
    }

    public function test_a_file_that_is_not_an_image_is_rejected(): void
    {
        Livewire::actingAs($this->editor())->test(Library::class)->call('openUpload')->set('upload', UploadedFile::fake()->createWithContent('faux.jpg', '<?php echo 1;'))
            ->set('form.alt', 'x')->set('form.title', 'Faux')->call('save')->assertHasErrors();
        $this->assertSame(0, Media::query()->where('title', 'Faux')->count());
    }

    public function test_a_used_media_cannot_be_deleted_but_a_free_one_can_and_be_restored(): void
    {
        $used = Media::factory()->create(['title' => 'Média utilisé', 'alt' => 'a']);
        Event::factory()->create(['card_media_id' => $used->id, 'title' => 'Fiche utilisatrice']);
        $free = Media::factory()->create(['title' => 'Média libre', 'alt' => 'b']);
        $t = Livewire::actingAs($this->editor())->test(Library::class);
        $t->call('remove', $used->id);
        $this->assertNull($used->fresh()->deleted_at);
        $t->call('edit', $used->id)->assertSee('Événement : Fiche utilisatrice');
        $t->call('remove', $free->id);
        $this->assertNotNull($free->fresh()->deleted_at);
        $t->set('filters.trashed', 'trashed')->assertSee('Média libre')->call('restore', $free->id);
        $this->assertNull($free->fresh()->deleted_at);
    }

    public function test_alt_and_title_are_required_when_editing_too_and_viewer_cannot_edit(): void
    {
        $m = Media::factory()->create(['title' => 'T', 'alt' => 'A']);
        Livewire::actingAs($this->editor())->test(Library::class)->call('edit', $m->id)->set('form.alt', '')->call('save')->assertHasErrors('form.alt');
        Livewire::actingAs($this->viewer())->test(Library::class)->call('edit', $m->id)->assertForbidden();
        Livewire::actingAs($this->viewer())->test(Library::class)->call('openUpload')->assertForbidden();
    }
}
