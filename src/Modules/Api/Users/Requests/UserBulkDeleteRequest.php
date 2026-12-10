<?php

declare(strict_types=1);

namespace Modules\Api\Users\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UserBulkDeleteRequest extends FormRequest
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
            'users' => ['required', 'array', 'max:100'],
            'users.*' => ['required', 'string', 'distinct', 'exists:users,ulid'],
        ];
    }

    /**
     * @return array<int, string>
     */
    public function userIds(): array
    {
        return $this->safe()->array('users');
    }
}
