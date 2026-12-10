<?php

declare(strict_types=1);

namespace Modules\Api\Transcodes\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TranscodeBulkDeleteRequest extends FormRequest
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
            'transcodes' => ['required', 'array', 'max:100'],
            'transcodes.*' => ['required', 'string', 'distinct', 'exists:transcodes,ulid'],
        ];
    }

    /**
     * @return array<int, string>
     */
    public function transcodeIds(): array
    {
        return $this->safe()->array('transcodes');
    }
}
