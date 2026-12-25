<?php

declare(strict_types=1);

namespace Modules\Web\Users\Responses;

use Domain\Users\Models\User;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Inertia\PropertyContext;
use Inertia\ProvidesInertiaProperty;

readonly class UserResourceProperty implements ProvidesInertiaProperty
{
    /**
     * @param  list<string>|null  $appends
     */
    public function __construct(
        protected ?User $user = null,
        protected ?array $appends = null,
    ) {}

    public function toInertiaProperty(PropertyContext $context): mixed
    {
        return once(fn (): ?JsonResource => $this->getResource());
    }

    protected function getResource(): ?JsonResource
    {
        if (! $this->user) {
            return null;
        }

        if (Gate::allows('update', $this->user)) {
            $this->user->loadMissing('roles', 'permissions');
        }

        return $this->user->append($this->appends ?? [])->toResource();
    }
}
