<?php

declare(strict_types=1);

namespace Modules\Api\Transcodes\Resources;

use Domain\Transcodes\Models\Transcode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Api\Shared\Resources\ModelResource;

/**
 * @mixin Transcode
 */
class TranscodeResource extends JsonResource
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
            'resource' => ModelResource::make($this->whenLoaded('transcodable')),
            'encoder' => $this->encoder,
            'size' => $this->file_size,
            'file_size' => $this->human_file_size,
            'failed' => $this->isFailed(),
            'completed' => $this->isCompleted(),
            'processing' => $this->isProcessing(),
            'state' => $this->state->toArray(),
            'started_at' => $this->started_at?->toDateTimeString(),
            'transcoded_at' => $this->transcoded_at?->toDateTimeString(),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
