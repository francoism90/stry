<?php

declare(strict_types=1);

namespace Domain\Videos\Actions;

use Domain\Tags\Models\Tag;
use Domain\Videos\Collections\VideoCollection;
use Domain\Videos\Enums\VideoBulkAction;
use Domain\Videos\Events\VideoHasBeenUpdatedEvent;
use Domain\Videos\Jobs\TranscodeVideo;
use Domain\Videos\Models\Video;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PerformVideoBulkAction
{
    /**
     * @param  Collection<int, Tag>|null  $tags
     */
    public function handle(VideoCollection $videos, VideoBulkAction $action, ?Collection $tags = null): void
    {
        match ($action) {
            VideoBulkAction::Delete => $videos->each(fn (Video $video) => $video->deleteOrFail()),
            VideoBulkAction::AttachTags => $this->syncTags($videos, fn (Video $video) => $video->attachTags($tags ?? [])),
            VideoBulkAction::DetachTags => $this->syncTags($videos, fn (Video $video) => $video->detachTags($tags ?? [])),
            VideoBulkAction::Process => $videos->each(fn (Video $video) => VideoHasBeenUpdatedEvent::dispatch($video)),
            VideoBulkAction::Transcode => $videos->each(fn (Video $video) => TranscodeVideo::dispatchIf(! $video->hasTranscode(), $video)),
        };
    }

    /**
     * @param  callable(Video): mixed  $callback
     */
    protected function syncTags(VideoCollection $videos, callable $callback): void
    {
        DB::transaction(function () use ($videos, $callback): void {
            $videos->each($callback);

            // Changing the pivot fires no model events, while the search index and cached tag responses include tags
            DB::afterCommit(function () use ($videos): void {
                $videos->each(fn (Video $video) => $video->searchable());

                Tag::clearResponseCache();
            });
        });
    }
}
