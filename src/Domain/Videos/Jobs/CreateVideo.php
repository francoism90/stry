<?php

declare(strict_types=1);

namespace Domain\Videos\Jobs;

use Carbon\CarbonInterface;
use Domain\Users\Models\User;
use Domain\Videos\Actions\CreateVideoByImport;
use Domain\Videos\DataObjects\VideoFile;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;

#[Connection('redis-long')]
#[Queue('processing')]
class CreateVideo implements ShouldBeUniqueUntilProcessing, ShouldQueueAfterCommit
{
    use Batchable;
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
    public $maxExceptions = 4;

    /**
     * @var array<int, int>
     */
    public $backoff = [10, 30, 60, 90];

    /**
     * @var bool
     */
    public $failOnTimeout = true;

    /**
     * @var bool
     */
    public $deleteWhenMissingModels = true;

    public function __construct(
        public User $user,
        public VideoFile $file,
    ) {}

    public function retryUntil(): CarbonInterface
    {
        return now()->addSeconds($this->timeout);
    }

    public function handle(): void
    {
        app(CreateVideoByImport::class)->handle($this->user, $this->file);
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
        return hash('xxh128', "{$this->file->disk}:{$this->file->path}");
    }
}
