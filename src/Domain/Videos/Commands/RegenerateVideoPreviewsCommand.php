<?php

declare(strict_types=1);

namespace Domain\Videos\Commands;

use Domain\Videos\Models\Video;
use Domain\Videos\Pipes\CreateVideoPreview;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Isolatable;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\info;
use function Laravel\Prompts\progress;
use function Laravel\Prompts\warning;

class RegenerateVideoPreviewsCommand extends Command implements Isolatable
{
    /**
     * @var string
     */
    protected $signature = 'videos:previews
        {video?* : The IDs of the videos to regenerate; every video by default}
        {--missing : Only videos without a preview}
        {--force : Skip the confirmation prompt}';

    /**
     * @var string
     */
    protected $description = 'Regenerate the hover previews of videos';

    public function handle(CreateVideoPreview $previews): int
    {
        $ids = (array) $this->argument('video');

        $videos = Video::query()
            ->whereHas('media', fn ($query) => $query->where('collection_name', 'clips'))
            ->when($ids !== [], fn ($query) => $query->whereKey($ids))
            ->when($this->option('missing'), fn ($query) => $query->whereDoesntHave('media', fn ($query) => $query->where('collection_name', 'previews')))
            ->get();

        if ($videos->isEmpty()) {
            info('No videos found to regenerate.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! confirm("Regenerate the previews of {$videos->count()} videos?")) {
            return self::SUCCESS;
        }

        $failed = 0;

        progress(
            label: 'Regenerating previews',
            steps: $videos,
            callback: function (Video $video) use ($previews, &$failed): void {
                $clip = $video->getClips()->first();

                if ($clip === null || $previews->create($video, $clip) === null) {
                    $failed++;
                }
            },
        );

        if ($failed > 0) {
            warning("{$failed} videos could not be previewed.");
        }

        info("Regenerated the previews of {$videos->count()} videos.");

        return self::SUCCESS;
    }
}
