<?php

declare(strict_types=1);

namespace Domain\Videos\Jobs;

use Carbon\CarbonInterface;
use Domain\Users\Models\User;
use Domain\Videos\Actions\ExportVideoMedia;
use Domain\Videos\Models\Video;
use Domain\Videos\Notifications\VideoExportedNotification;
use Domain\Videos\Notifications\VideoExportFailedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Throwable;

#[Connection('redis-long')]
#[Queue('processing')]
class ExportVideo implements ShouldBeUniqueUntilProcessing, ShouldQueueAfterCommit
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @var int
     */
    public $timeout = 3600;

    /**
     * @var int
     */
    public $uniqueFor = 1800;

    /**
     * @var int
     */
    public $maxExceptions = 3;

    /**
     * @var array<int, int>
     */
    public $backoff = [10, 30, 60];

    /**
     * @var bool
     */
    public $failOnTimeout = true;

    /**
     * @var bool
     */
    public $deleteWhenMissingModels = true;

    public function __construct(
        public Video $video,
        public User $user,
        public bool $deleteAfterExport = false,
    ) {}

    public function handle(): void
    {
        app(ExportVideoMedia::class)->handle($this->video);

        if ($this->deleteAfterExport) {
            $this->video->deleteOrFail();
        }

        $this->user->notify(new VideoExportedNotification($this->video, $this->deleteAfterExport));
    }

    public function failed(?Throwable $exception): void
    {
        $this->user->notify(new VideoExportFailedNotification($this->video));
    }

    public function retryUntil(): CarbonInterface
    {
        return now()->addSeconds($this->timeout);
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping($this->uniqueId()))
                ->expireAfter($this->timeout)
                ->releaseAfter(30),
        ];
    }

    public function uniqueId(): string
    {
        return (string) $this->video->getKey();
    }
}
