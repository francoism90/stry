<?php

declare(strict_types=1);

namespace Domain\Videos\Listeners;

use Domain\Videos\Events\VideoHasBeenAddedEvent;
use Domain\Videos\Events\VideoHasBeenUpdatedEvent;
use Domain\Videos\Pipes\CreateVideoPreview;
use Domain\Videos\Pipes\ExtractVideoCaptions;
use Domain\Videos\Pipes\ExtractVideoChapters;
use Domain\Videos\Pipes\ExtractVideoThumbnails;
use Domain\Videos\Pipes\MarkVideoAsVerified;
use Domain\Videos\Pipes\QueueVideoReel;
use Domain\Videos\Pipes\QueueVideoStream;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Pipeline;

#[Connection('redis-long')]
#[Queue('processing')]
class ProcessVideo implements ShouldQueueAfterCommit
{
    use InteractsWithQueue;

    /**
     * @var int
     */
    public $tries = 3;

    /**
     * @var int
     */
    public $maxExceptions = 3;

    /**
     * @var array<int, int>
     */
    public $backoff = [10, 30, 60, 90];

    /**
     * @var int
     */
    public $timeout = 600;

    /**
     * @var bool
     */
    public $failOnTimeout = true;

    /**
     * @var bool
     */
    public $deleteWhenMissingModels = true;

    public function handle(VideoHasBeenAddedEvent|VideoHasBeenUpdatedEvent $event): void
    {
        // Send the video through the pipeline of actions
        Pipeline::send($event->video)
            ->through([
                ExtractVideoCaptions::class,
                ExtractVideoChapters::class,
                ExtractVideoThumbnails::class,
                CreateVideoPreview::class,
                QueueVideoReel::class,
                QueueVideoStream::class,
                MarkVideoAsVerified::class,
            ])
            ->thenReturn();
    }

    /**
     * @return array<int, object>
     */
    public function middleware(VideoHasBeenAddedEvent|VideoHasBeenUpdatedEvent $event): array
    {
        return [
            (new WithoutOverlapping($event->video->getKey()))
                ->expireAfter($this->timeout)
                ->releaseAfter(30),
        ];
    }
}
