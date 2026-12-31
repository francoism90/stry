<?php

declare(strict_types=1);

use Domain\Videos\Models\Video;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Foundation\Testing\WithCachedCommands;
use Illuminate\Foundation\Testing\WithCachedConfig;
use Illuminate\Foundation\Testing\WithCachedConnections;
use Illuminate\Foundation\Testing\WithCachedEvents;
use Illuminate\Foundation\Testing\WithCachedRoutes;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Support\Filesystem\RegisterStorageDisks;
use Tests\CreatesApplication;

expect()
    ->extend('toBeSameModel', fn (Model $model) => $this->is($model)->toBeTrue());

uses(
    TestCase::class,
    CreatesApplication::class,
    RefreshDatabase::class,
    WithCachedCommands::class,
    WithCachedConfig::class,
    WithCachedConnections::class,
    WithCachedEvents::class,
    WithCachedRoutes::class,
)
    ->beforeEach(function () {
        // Make sure we do not run on production
        throw_if(app()->environment() === 'production');

        // Fake instances
        Bus::fake();
        Mail::fake();
        Notification::fake();
        Queue::fake();
        Storage::fake();

        // Keep laravel-media's temporary files inside the test storage
        config(['media.temporary_files.root' => storage_path('framework/testing/media')]);

        // Setup database
        $this->seed();

        // Give each parallel worker its own disks, Redis keys and search collections
        if (ParallelTesting::token()) {
            setUpParallelWorker();
        }
    })
    ->in(__DIR__);

/**
 * The disks come from the storage settings, which the application reads when it boots. A parallel
 * worker only switches to its own database after that, so the disks are registered again. Redis
 * and Typesense are shared by all workers, whose databases give out the same ids.
 */
function setUpParallelWorker(): void
{
    $disks = app(RegisterStorageDisks::class);
    $disks->handle();

    $prefix = 'test_'.ParallelTesting::token().'_';

    config([
        'filesystems.fingerprint' => $disks->fingerprint(),
        'database.redis.options.prefix' => config('database.redis.options.prefix').$prefix,
        'scout.prefix' => config('scout.prefix').$prefix,
    ]);

    app()->forgetInstance('redis');
    Redis::clearResolvedInstance('redis');
}

/**
 * Gives the video a clip record, so it counts as having a thumbnail.
 */
function createClipFor(Video $video): void
{
    $video->media()->create([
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
