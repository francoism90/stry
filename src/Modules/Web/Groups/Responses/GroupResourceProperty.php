<?php

declare(strict_types=1);

namespace Modules\Web\Groups\Responses;

use Domain\Groups\Models\Group;
use Illuminate\Http\Resources\Json\JsonResource;
use Inertia\PropertyContext;
use Inertia\ProvidesInertiaProperty;

readonly class GroupResourceProperty implements ProvidesInertiaProperty
{
    /**
     * @param  list<string>|null  $appends
     */
    public function __construct(
        protected ?Group $group = null,
        protected ?array $appends = null,
    ) {}

    public function toInertiaProperty(PropertyContext $context): mixed
    {
        return once(fn (): ?JsonResource => $this->getResource());
    }

    protected function getResource(): ?JsonResource
    {
        if (! $this->group) {
            return null;
        }

        return $this->group->loadCount('groupables')->append($this->appends ?? [])->toResource();
    }
}
