<?php

declare(strict_types=1);

use Domain\Users\Models\User;
use Domain\Videos\Actions\ProcessVideoImport;
use Domain\Videos\Jobs\CreateVideo;
use Domain\Videos\Models\Video;
use Illuminate\Bus\PendingBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('queues one batch of video creations on the processing queue', function () {
    Bus::fake([CreateVideo::class]);
    Storage::fake(Video::getImportDisk())->put('clip.mp4', 'video');

    $user = User::factory()->create();

    app(ProcessVideoImport::class)->handle($user, Video::getImportDisk());

    Bus::assertBatched(fn (PendingBatch $batch): bool => $batch->connection() === 'redis-long'
        && $batch->queue() === 'processing'
        && $batch->jobs->count() === 1
        && $batch->jobs->first() instanceof CreateVideo
        && $batch->jobs->first()->user->is($user)
        && $batch->jobs->first()->file->path === 'clip.mp4');
    Bus::assertNotDispatched(CreateVideo::class);
});
