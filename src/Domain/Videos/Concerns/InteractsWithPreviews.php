<?php

declare(strict_types=1);

namespace Domain\Videos\Concerns;

use Domain\Media\Models\Media;
use Domain\Shared\Enums\DiskContent;

/**
 * A short, silent, looping animated WebP of evenly spaced moments of the video, kept in the "previews" collection
 * and played when its card is hovered.
 */
trait InteractsWithPreviews
{
    public static function getPreviewsDisk(): string
    {
        return DiskContent::Thumbnails->disk();
    }

    public function hasPreview(): bool
    {
        return $this->hasMedia('previews');
    }

    public function getPreview(): ?Media
    {
        return $this->getFirstMedia('previews');
    }

    public function getPreviewUrl(): ?string
    {
        return $this->temporaryMediaUrl($this->getPreview());
    }
}
