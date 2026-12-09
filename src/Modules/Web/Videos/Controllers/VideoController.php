<?php

declare(strict_types=1);

namespace Modules\Web\Videos\Controllers;

use Domain\Videos\Actions\UpdateVideoDetails;
use Domain\Videos\Enums\VideoLibraryScope;
use Domain\Videos\Enums\VideoSorter;
use Domain\Videos\Filters\VideoLibraryScopeFilter;
use Domain\Videos\Models\Video;
use Domain\Videos\Scopes\VideoManageScope;
use Domain\Videos\Scopes\VideoProfileScope;
use Foundation\Http\Properties\ScoutBuilderProperties;
use Foxws\ScoutBuilder\AllowedFilter;
use Foxws\ScoutBuilder\AllowedSort;
use Foxws\ScoutBuilder\ScoutBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Api\Videos\Requests\VideoUpdateRequest;
use Modules\Api\Videos\Resources\VideoResource;
use Modules\Web\Chapters\Responses\ChapterTypeOptionsProperty;
use Modules\Web\Videos\Responses\VideoDirectPlayProperty;
use Modules\Web\Videos\Responses\VideoDisksProperty;
use Modules\Web\Videos\Responses\VideoGroupsProperty;
use Modules\Web\Videos\Responses\VideoMediaProperty;
use Modules\Web\Videos\Responses\VideoProgressProperty;
use Modules\Web\Videos\Responses\VideoQueueProperty;
use Modules\Web\Videos\Responses\VideoResourceProperty;
use Modules\Web\Videos\Responses\VideoTranscodesProperty;
use Spatie\LaravelOptions\Options;
use Support\Scout\Filters;

class VideoController implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            new Middleware('verified'),
            new Middleware('precognitive'),
        ];
    }

    public function index(): Response
    {
        Gate::authorize('viewAny', Video::class);

        // Newest first by default
        $defaultSort = AllowedSort::latest('newest', 'created_at');

        // Scout builder
        $scout = ScoutBuilder::for(Video::class)
            ->tap(new VideoProfileScope)
            ->tap(new VideoManageScope)
            ->allowedFilters(
                AllowedFilter::exact('captioned'),
                AllowedFilter::custom('scope', new VideoLibraryScopeFilter),
                AllowedFilter::custom('tagged', new Filters\FilterTagged),
            )
            ->allowedSorts(
                $defaultSort,
                AllowedSort::oldest('oldest', 'created_at'),
                AllowedSort::field('ordered', 'title'),
                AllowedSort::field('shortest', 'duration'),
                AllowedSort::field('longest', 'duration')->defaultDescending(),
                AllowedSort::field('filesize')->defaultDescending(),
            )
            ->defaultSort($defaultSort)
            ->jsonSimplePaginate(defaultSize: 16);

        collect($scout->items())->each(fn (Video $video) => $video->append(['filesize', 'disk', 'codec', 'resolution', 'bitrate']));

        return Inertia::render('Videos/VideoLibrary', [
            'scopes' => fn () => Options::forEnum(VideoLibraryScope::class),
            'sorters' => fn () => Options::forEnum(VideoSorter::class)->except(VideoSorter::Recommended),
            'chapters' => fn () => new ChapterTypeOptionsProperty,
            'items' => Inertia::scroll(fn () => VideoResource::collection($scout)),
            new ScoutBuilderProperties('videos'),
        ]);
    }

    public function show(Video $video): Response
    {
        Gate::authorize('view', $video);

        return Inertia::render('Videos/VideoView', [
            'video' => fn () => new VideoResourceProperty(video: $video, appends: ['titles', 'summary', 'snapshot']),
            'playlist' => fn () => new VideoDirectPlayProperty(video: $video),
            'progress' => fn () => new VideoProgressProperty(video: $video, user: Auth::user()),
            'chapters' => fn () => new ChapterTypeOptionsProperty,
            'groups' => Inertia::defer(fn () => new VideoGroupsProperty($video, Auth::user())),
            'media' => Inertia::defer(fn () => new VideoMediaProperty($video)),
            'transcodes' => Inertia::defer(fn () => new VideoTranscodesProperty($video)),
            'disks' => Inertia::defer(fn () => new VideoDisksProperty($video, Auth::user())),
            'queue' => Inertia::defer(fn () => new VideoQueueProperty($video))->deepMerge()->matchOn('data.id'),
            new ScoutBuilderProperties('videos'),
        ]);
    }

    public function update(Video $video, VideoUpdateRequest $request): RedirectResponse
    {
        Gate::authorize('update', $video);

        // Update video details
        app(UpdateVideoDetails::class)->handle(
            video: $video,
            attributes: $request->safe()->all()
        );

        // Notify the user
        toast(title: (string) $video->name, description: __('The video has been updated.'));

        return back();
    }

    public function destroy(Video $video, Request $request): RedirectResponse
    {
        Gate::authorize('delete', $video);

        // Delete the video
        $video->deleteOrFail();

        // Notify the user
        toast(title: (string) $video->name, description: __('The video has been deleted.'), type: 'warning');

        if (Str::before((string) $request->header('referer'), '?') === route('videos.show', $video)) {
            return redirect()->route('home');
        }

        return back();
    }
}
