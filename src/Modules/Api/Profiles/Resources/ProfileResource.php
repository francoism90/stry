<?php

declare(strict_types=1);

namespace Modules\Api\Profiles\Resources;

use Domain\Profiles\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Profile
 */
class ProfileResource extends JsonResource
{
    /**
     * @var bool
     */
    public $preserveKeys = true;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->getRouteKey(),
            'name' => $this->name,
            'avatar' => $this->avatar,
            'is_kids' => $this->is_kids,
            'is_primary' => $this->is_primary,
            'state' => $this->state->toArray(),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
