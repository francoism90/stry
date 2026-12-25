<?php

declare(strict_types=1);

namespace Modules\Web\Transcodes\Responses;

use Domain\Transcodes\Models\Transcode;
use Illuminate\Http\Resources\Json\JsonResource;
use Inertia\PropertyContext;
use Inertia\ProvidesInertiaProperty;

readonly class TranscodeResourceProperty implements ProvidesInertiaProperty
{
    public function __construct(
        protected ?Transcode $transcode = null,
    ) {}

    public function toInertiaProperty(PropertyContext $context): mixed
    {
        return once(fn (): ?JsonResource => $this->getResource());
    }

    protected function getResource(): ?JsonResource
    {
        if (! $this->transcode) {
            return null;
        }

        return $this->transcode->loadMissing('transcodable')->toResource();
    }
}
