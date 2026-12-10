<?php

declare(strict_types=1);

namespace Modules\Api\Videos\Requests;

use Domain\Tags\Models\Tag;
use Domain\Videos\Enums\VideoBulkAction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VideoBulkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::enum(VideoBulkAction::class)],
            'videos' => ['required', 'array', 'max:100'],
            'videos.*' => ['required', 'string', 'distinct', 'exists:videos,ulid'],
            'tags' => [Rule::requiredIf(fn (): bool => $this->enum('action', VideoBulkAction::class)?->needsTags() ?? false), 'array', 'max:15'],
            'tags.*.id' => ['required', 'string', 'exists:tags,ulid'],
        ];
    }

    public function bulkAction(): VideoBulkAction
    {
        return VideoBulkAction::from($this->safe()->string('action')->value());
    }

    /**
     * @return array<int, string>
     */
    public function videoIds(): array
    {
        return $this->safe()->array('videos');
    }

    /**
     * @return Collection<int, Tag>
     */
    public function tags(): Collection
    {
        return Tag::query()
            ->options(data_get($this->safe()->all(), 'tags.*.id', []))
            ->get();
    }
}
