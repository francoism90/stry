<?php

declare(strict_types=1);

use Domain\Videos\Models\Video;
use Domain\Videos\Pipes\CreateVideoPreview;
use Domain\Videos\Settings\ProcessingSettings;
use Foxws\Media\Executables\Executable;
use Foxws\Media\Facades\Media;
use Foxws\Media\Testing\FakeProbe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\Api\Videos\Resources\VideoResource;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('media');
    Storage::fake('conversions');
    Media::fake(['clip.mp4' => FakeProbe::video(duration: 120)]);
});

function createPreviewClip(Video $video): Domain\Media\Models\Media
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

it('joins evenly spaced moments of the clip into a silent h264 video kept on the video', function () {
    $video = Video::factory()->create();
    createPreviewClip($video);

    app(CreateVideoPreview::class)->handle($video, fn (Video $video) => $video);

    $preview = $video->fresh()->getPreview();

    expect($preview)->not->toBeNull()
        ->and($preview->disk)->toBe('conversions')
        ->and($preview->file_name)->toBe("{$video->getRouteKey()}.mp4");
    Storage::disk('conversions')->assertExists($preview->getPathRelativeToRoot());
    Media::assertRan(Executable::FFMpeg, fn (array $arguments): bool => str_contains(implode(' ', $arguments), 'concat=n=6:v=1:a=0[joined];[joined]scale=640:-2[v]')
        && str_contains(implode(' ', $arguments), '-c:v libx264 -crf 28')
        && substr_count(implode(' ', $arguments), '-pix_fmt yuv420p') === 1
        && substr_count(implode(' ', $arguments), '-movflags +faststart') === 1
        && in_array('-an', $arguments, true));
});

it('offers the preview with the video', function () {
    $video = Video::factory()->create();
    createPreviewClip($video);

    expect(VideoResource::make($video)->resolve()['preview'])->toBeNull();

    app(CreateVideoPreview::class)->handle($video, fn (Video $video) => $video);

    expect(VideoResource::make($video->fresh())->resolve()['preview'])->toBeString();
});

it('replaces the previous preview', function () {
    $video = Video::factory()->create();
    $clip = createPreviewClip($video);

    $first = app(CreateVideoPreview::class)->create($video, $clip);
    $second = app(CreateVideoPreview::class)->create($video->fresh(), $clip);

    expect($video->fresh()->getMedia('previews'))->toHaveCount(1)
        ->and($video->fresh()->getPreview()?->is($second))->toBeTrue();
    Storage::disk('conversions')->assertMissing($first->getPathRelativeToRoot());
});

it('makes no preview when it is turned off, already made, or there is no clip or duration', function (bool $enabled, bool $hasClip, bool $hasPreview, float $duration) {
    ProcessingSettings::fake(['create_previews' => $enabled]);
    Media::fake(['clip.mp4' => FakeProbe::video(duration: $duration)]);
    $video = Video::factory()->create();

    if ($hasClip) {
        $clip = createPreviewClip($video);
    }

    if ($hasPreview) {
        app(CreateVideoPreview::class)->create($video, $clip);
    }

    Media::fake(['clip.mp4' => FakeProbe::video(duration: $duration)]);

    app(CreateVideoPreview::class)->handle($video->fresh(), fn (Video $video) => $video);

    Media::assertRanTimes(Executable::FFMpeg, 0);
})->with([
    'turned off' => [false, true, false, 120],
    'already made' => [true, true, true, 120],
    'no clip' => [true, false, false, 120],
    'no duration' => [true, true, false, 0],
]);
