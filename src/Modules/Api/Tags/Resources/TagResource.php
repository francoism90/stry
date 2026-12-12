<?php

declare(strict_types=1);

namespace Modules\Api\Tags\Resources;

use Domain\Tags\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Tag
 */
class TagResource extends JsonResource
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
            'id' => $this->getRouteKey(),
            'name' => $this->name,
            'slug' => $this->slug,
            'summary' => $this->summary,
            'category' => $this->category,
            'type' => $this->type,
            'adult' => $this->adult,
            'description' => $this->whenAppended('description'),
            'avatar' => $this->whenAppended('avatar'),
            'thumb' => $this->whenAppended('thumb'),
            'videos' => $this->whenCounted('videos'),
            'related' => TagResource::collection($this->whenAppended('relates')),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
