<?php

declare(strict_types=1);

namespace Domain\Videos\Commands;

use Domain\Videos\Models\Video;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Isolatable;
use Illuminate\Support\Number;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\info;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\table;

class ClearVideoCommand extends Command implements Isolatable
{
    /**
     * @var string
     */
    protected $signature = 'videos:clear
        {--force : Skip the confirmation prompt}';

    /**
     * @var string
     */
    protected $description = 'Force delete all trashed videos';

    public function handle(): void
    {
        $videos = spin(
            message: 'Retrieving deleted videos...',
            callback: fn () => Video::onlyTrashed()->with('media')->get(),
        );

        if ($videos->isEmpty()) {
            info('No videos found for deletion.');

            return;
        }

        table(
            headers: ['ID', 'Name', 'File Size'],
            rows: $videos->map(fn (Video $video) => [
                (string) $video->getKey(),
                (string) $video->title,
                (string) $video->filesize,
            ])->all(),
        );

        $count = trans_choice(':count video|:count videos', $videos->count());
        $totalSize = Number::fileSize($videos->totalSizeInBytes());

        info("{$count}, {$totalSize} in total");

        if ($this->option('force') || confirm("Force-delete {$count} ({$totalSize})?")) {
            $videos->each(function (Video $video) {
                if (! $video->trashed()) {
                    return;
                }

                info("deleting video `{$video->title}` ({$video->getKey()})");

                $video->forceDelete();
            });
        }
    }
}
