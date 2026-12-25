<?php

declare(strict_types=1);

namespace Modules\Web\Videos\Responses;

use Domain\Videos\Models\Video;
use Illuminate\Http\Resources\Json\JsonResource;
use Inertia\PropertyContext;
use Inertia\ProvidesInertiaProperty;

readonly class VideoResourceProperty implements ProvidesInertiaProperty
{
    /**
     * @param  list<string>|null  $appends
     */
    public function __construct(
        protected ?Video $video = null,
        protected ?array $appends = null,
    ) {}

    public function toInertiaProperty(PropertyContext $context): mixed
    {
        return once(fn (): ?JsonResource => $this->getResource());
    }

    protected function getResource(): ?JsonResource
    {
        if (! $this->video) {
            return null;
        }

        return $this->video
            ->loadMissing('media', 'tags', 'user', 'chapters')
            ->append($this->appends ?? [])
            ->toResource();
    }
}
