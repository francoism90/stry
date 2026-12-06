<?php

declare(strict_types=1);

use Domain\Videos\Models\Video;
use Domain\Videos\Pipes\CreateVideoPreview;
use Domain\Videos\Settings\ProcessingSettings;
use Foxws\Media\Executables\Executable;
use Foxws\Media\Facades\Media;
use Foxws\Media\Testing\FakeProbe;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('media');
    Storage::fake('conversions');
    Media::fake(['clip.mp4' => FakeProbe::video(duration: 120)]);
});

function createPreviewedClip(Video $video): Domain\Media\Models\Media
{
    return $video->media()->create([
        'collection_name' => 'clips',
        'name' => 'clip',
        'file_name' => 'clip.mp4',
        'mime_type' => 'video/mp4',
        'disk' => 'media',
        'size' => 1,
        'manipulations' => [],
        'custom_properties' => [],
        'generated_conversions' => [],
        'responsive_images' => [],
    ]);
}

it('regenerates the previews of every video with a clip, also when processing makes none', function () {
    ProcessingSettings::fake(['create_previews' => false]);
    createPreviewedClip($first = Video::factory()->create());
    createPreviewedClip($second = Video::factory()->create());
    Video::factory()->create();

    $this->artisan('videos:previews', ['--force' => true])->assertSuccessful();

    expect($first->fresh()->hasPreview())->toBeTrue()
        ->and($second->fresh()->hasPreview())->toBeTrue();
    Media::assertRanTimes(Executable::FFMpeg, 2);
});

it('regenerates only the given videos or those without a preview', function () {
    $previewed = createPreviewedClip($withPreview = Video::factory()->create());
    app(CreateVideoPreview::class)->create($withPreview, $previewed);
    createPreviewedClip($withoutPreview = Video::factory()->create());
    createPreviewedClip($other = Video::factory()->create());

    Media::fake(['clip.mp4' => FakeProbe::video(duration: 120)]);
    $this->artisan('videos:previews', ['video' => [$withoutPreview->getKey()], '--force' => true])->assertSuccessful();

    expect($withoutPreview->fresh()->hasPreview())->toBeTrue()
        ->and($other->fresh()->hasPreview())->toBeFalse();

    Media::fake(['clip.mp4' => FakeProbe::video(duration: 120)]);
    $this->artisan('videos:previews', ['--missing' => true, '--force' => true])->assertSuccessful();

    expect($other->fresh()->hasPreview())->toBeTrue();
    Media::assertRanTimes(Executable::FFMpeg, 1);
});

it('asks before regenerating', function () {
    createPreviewedClip($video = Video::factory()->create());

    $this->artisan('videos:previews')
        ->expectsConfirmation('Regenerate the previews of 1 videos?', 'no')
        ->assertSuccessful();

    expect($video->fresh()->hasPreview())->toBeFalse();
});

it('reports videos that could not be previewed', function () {
    Media::fake(['clip.mp4' => FakeProbe::video(duration: 0)]);
    createPreviewedClip(Video::factory()->create());

    $this->artisan('videos:previews', ['--force' => true])
        ->expectsOutputToContain('1 videos could not be previewed.')
        ->assertSuccessful();
});
