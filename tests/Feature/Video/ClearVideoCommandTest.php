<?php

declare(strict_types=1);

use Domain\Videos\Models\Video;

it('force deletes trashed videos on confirmation', function () {
    $video = Video::factory()->create();
    $video->delete();

    $this->artisan('videos:clear')
        ->expectsConfirmation('Force-delete 1 video (0 B)?', 'yes')
        ->assertSuccessful();

    expect(Video::withTrashed()->count())->toBe(0);
});

it('force deletes trashed videos without confirmation when using --force', function () {
    $video = Video::factory()->create();
    $video->delete();

    $this->artisan('videos:clear --force')
        ->assertSuccessful();

    expect(Video::withTrashed()->count())->toBe(0);
});

it('summarizes the number and total size of the trashed videos', function () {
    $videos = Video::factory()->count(2)->create();

    $videos->each(function (Video $video, int $index): void {
        $video->media()->create([
            'collection_name' => 'clips',
            'name' => 'clip',
            'file_name' => 'clip.mp4',
            'mime_type' => 'video/mp4',
            'disk' => 'media',
            'size' => ($index + 1) * 1024,
            'manipulations' => [],
            'custom_properties' => [],
            'generated_conversions' => [],
            'responsive_images' => [],
        ]);

        $video->delete();
    });

    $this->artisan('videos:clear')
        ->expectsOutputToContain('2 videos, 3 KB in total')
        ->expectsConfirmation('Force-delete 2 videos (3 KB)?', 'no')
        ->assertSuccessful();

    expect(Video::onlyTrashed()->count())->toBe(2);
});
