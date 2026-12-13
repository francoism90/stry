<?php

declare(strict_types=1);

namespace Domain\Media\Listeners;

use Domain\Media\Actions\SetMediaStreams;
use Domain\Media\Models\Media;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

#[Connection('redis-long')]
#[Queue('processing')]
class ProcessMedia implements ShouldQueueAfterCommit
{
    use InteractsWithQueue;

    /**
     * @var int
     */
    public $tries = 3;

    /**
     * @var int
     */
    public $maxExceptions = 1;

    /**
     * @var int
     */
    public $timeout = 90;

    /**
     * @var bool
     */
    public $failOnTimeout = true;

    /**
     * @var bool
     */
    public $deleteWhenMissingModels = true;

    public function handle(MediaHasBeenAddedEvent $event): void
    {
        if (! $event->media instanceof Media) {
            return;
        }

        app(SetMediaStreams::class)->handle($event->media);
    }

    /**
     * @return array<int, object>
     */
    public function middleware(MediaHasBeenAddedEvent $event): array
    {
        return [
            (new WithoutOverlapping($event->media->getKey()))->dontRelease(),
        ];
    }
}
