<?php

declare(strict_types=1);

namespace Domain\Videos\Pipes;

use Closure;
use Domain\Media\Models\Media;
use Domain\Videos\Models\Video;
use Domain\Videos\Settings\ProcessingSettings;
use Foxws\Media\Encoding\Format;
use Foxws\Media\Exceptions\InvalidMediaException;
use Foxws\Media\MediaFactory;
use Illuminate\Support\Str;

/**
 * Joins evenly spaced moments of the best clip into a short, silent H.264 video, kept in the video's "previews"
 * collection and looped when its card is hovered. Browsers decode it on the GPU, and it's a fraction of the size of
 * an animated image. HDR clips are tone mapped, so the preview doesn't look washed out.
 */
class CreateVideoPreview
{
    /**
     * Seconds ffmpeg may run, below the processing job's timeout.
     */
    public const int TIMEOUT = 300;

    public const int MOMENTS = 6;

    public const float MOMENT_DURATION = 1.0;

    public const int WIDTH = 640;

    public const float FPS = 24;

    public const int QUALITY = 28;

    public function __construct(
        private readonly ProcessingSettings $settings,
        private readonly MediaFactory $media,
    ) {}

    public function handle(Video $video, Closure $next): mixed
    {
        $clip = $video->getClips()->first();

        if (! $this->settings->create_previews || $clip === null || $video->hasPreview()) {
            return $next($video);
        }

        $this->create($video, $clip);

        return $next($video);
    }

    /**
     * Make the preview from the clip and keep it on the video, replacing its previous one. Clips
     * without a duration get none.
     */
    public function create(Video $video, Media $clip): ?Media
    {
        $path = 'previews/'.Str::ulid().'.mp4';

        try {
            $this->media->fromDisk($clip->disk)
                ->open($clip->getPathRelativeToRoot())
                ->preview(self::MOMENTS, self::MOMENT_DURATION, self::WIDTH, self::FPS, $this->format())
                ->toneMap()
                ->withContext(['video_id' => $video->getKey()])
                ->timeout(self::TIMEOUT)
                ->save($path);
        } catch (InvalidMediaException) {
            return null;
        }

        /** @var Media */
        return $video
            ->addMediaFromDisk($path, $clip->disk)
            ->usingName((string) $video->title)
            ->usingFileName("{$video->getRouteKey()}.mp4")
            ->toMediaCollection('previews');
    }

    /**
     * Silent 8-bit H.264 that every browser plays, with the index up front so playback starts
     * while it downloads.
     */
    protected function format(): Format
    {
        return Format::h264(crf: self::QUALITY)
            ->withoutAudio()
            ->withArguments(['-pix_fmt', 'yuv420p', '-movflags', '+faststart']);
    }
}
