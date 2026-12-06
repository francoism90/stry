<?php

declare(strict_types=1);

namespace Domain\Videos\Concerns;

use Carbon\CarbonInterface;
use Domain\Videos\Settings\PlaybackSettings;
use Foxws\Media\Facades\MediaStream;

/**
 * Plays the video straight from its best clip through the "videos" media stream, with signed
 * URLs that last the URL lifetime in the playback settings and that the player renews before
 * they expire.
 */
trait InteractsWithDirectPlay
{
    public function canDirectPlay(): bool
    {
        return $this->hasMedia('clips');
    }

    /**
     * The signed URL of the DASH manifest.
     */
    public function getDirectPlayDashUrl(): string
    {
        return MediaStream::dashUrl('videos', ['video' => $this], $this->getDirectPlayExpiresAt());
    }

    /**
     * The signed URL of the HLS playlist with fragmented MP4 (CMAF) segments.
     */
    public function getDirectPlayHlsUrl(): string
    {
        return MediaStream::url('videos', ['video' => $this], $this->getDirectPlayExpiresAt());
    }

    /**
     * The signed URL of the chapters as WebVTT, for the player's seek bar.
     */
    public function getDirectPlayChaptersUrl(): string
    {
        return MediaStream::chaptersUrl('videos', ['video' => $this], $this->getDirectPlayExpiresAt());
    }

    /**
     * Seconds until the player should fetch new URLs, some time before the signatures expire.
     */
    public function getDirectPlayRefreshIn(): int
    {
        $settings = app(PlaybackSettings::class);

        return max($settings->url_lifetime - $settings->refresh_before, 0);
    }

    /**
     * When the signed URLs expire, the URL lifetime in the playback settings from now. The URLs in
     * the playlists they lead to expire with them.
     */
    public function getDirectPlayExpiresAt(): CarbonInterface
    {
        return now()->addSeconds(app(PlaybackSettings::class)->url_lifetime);
    }
}
