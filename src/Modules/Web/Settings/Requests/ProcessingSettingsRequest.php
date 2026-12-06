<?php

declare(strict_types=1);

namespace Modules\Web\Settings\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProcessingSettingsRequest extends FormRequest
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
            'extract_captions' => ['sometimes', 'boolean'],
            'extract_chapters' => ['sometimes', 'boolean'],
            'extract_storyboard' => ['sometimes', 'boolean'],
            'create_previews' => ['sometimes', 'boolean'],
            'create_renditions' => ['sometimes', 'boolean'],
            'warm_streams' => ['sometimes', 'boolean'],
            'import_batch_size' => ['sometimes', 'integer', 'min:1', 'max:500'],
        ];
    }
}
