<?php

declare(strict_types=1);

namespace Modules\Web\Tags\Responses;

use Domain\Tags\Models\Tag;
use Illuminate\Http\Resources\Json\JsonResource;
use Inertia\PropertyContext;
use Inertia\ProvidesInertiaProperty;

readonly class TagResourceProperty implements ProvidesInertiaProperty
{
    /**
     * @param  list<string>|null  $appends
     */
    public function __construct(
        protected ?Tag $tag = null,
        protected ?array $appends = null,
    ) {}

    public function toInertiaProperty(PropertyContext $context): mixed
    {
        return once(fn (): ?JsonResource => $this->getResource());
    }

    protected function getResource(): ?JsonResource
    {
        if (! $this->tag) {
            return null;
        }

        return $this->tag
            ->loadMissing('relatables.related')
            ->loadCount('videos')
            ->append($this->appends ?? [])
            ->toResource();
    }
}
