<?php

declare(strict_types=1);

namespace Modules\Web\Profiles\Responses;

use Domain\Profiles\Models\Profile;
use Illuminate\Http\Resources\Json\JsonResource;
use Inertia\PropertyContext;
use Inertia\ProvidesInertiaProperty;

readonly class ProfileResourceProperty implements ProvidesInertiaProperty
{
    public function toInertiaProperty(PropertyContext $context): mixed
    {
        return once(fn (): ?JsonResource => $this->getResource());
    }

    protected function getResource(): ?JsonResource
    {
        $profile = Profile::current();

        if (! $profile instanceof Profile) {
            return null;
        }

        return $profile->toResource();
    }
}
