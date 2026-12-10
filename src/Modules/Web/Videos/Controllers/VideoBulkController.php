<?php

declare(strict_types=1);

namespace Modules\Web\Videos\Controllers;

use Domain\Videos\Actions\PerformVideoBulkAction;
use Domain\Videos\Enums\VideoBulkAction;
use Domain\Videos\Models\Video;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Gate;
use Modules\Api\Videos\Requests\VideoBulkRequest;

class VideoBulkController implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            new Middleware('verified'),
            new Middleware('role:super-admin'),
        ];
    }

    public function __invoke(VideoBulkRequest $request, PerformVideoBulkAction $performBulkAction): RedirectResponse
    {
        $action = $request->bulkAction();

        $videos = Video::query()
            ->whereUlid($request->videoIds())
            ->get();

        $videos->each(fn (Video $video) => Gate::authorize($action->ability(), $video));

        $performBulkAction->handle(
            videos: $videos,
            action: $action,
            tags: $action->needsTags() ? $request->tags() : null,
        );

        toast(
            title: trans_choice(':count video|:count videos', $videos->count()),
            description: $this->description($action),
            type: $action === VideoBulkAction::Delete ? 'warning' : 'info',
        );

        return back();
    }

    protected function description(VideoBulkAction $action): string
    {
        return match ($action) {
            VideoBulkAction::Delete => __('The videos have been deleted.'),
            VideoBulkAction::AttachTags => __('The tags have been attached.'),
            VideoBulkAction::DetachTags => __('The tags have been detached.'),
            VideoBulkAction::Process => __('Queued for processing.'),
            VideoBulkAction::Transcode => __('Queued for transcoding.'),
        };
    }
}
