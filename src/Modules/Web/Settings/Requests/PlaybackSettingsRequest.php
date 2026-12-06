<?php

declare(strict_types=1);

namespace Modules\Web\Settings\Requests;

use Domain\Shared\Enums\Language;
use Domain\Videos\Settings\PlaybackSettings;
use Foxws\Media\Encoding\Ladder;
use Foxws\Media\Encoding\Rendition;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class PlaybackSettingsRequest extends FormRequest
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
        $settings = app(PlaybackSettings::class);

        return [
            'text_language' => ['sometimes', new Enum(Language::class)],
            'encryption' => ['sometimes', 'boolean'],
            'url_lifetime' => ['sometimes', 'integer', 'min:60', 'gt:'.$this->numericInput('refresh_before', $settings->refresh_before)],
            'refresh_before' => ['sometimes', 'integer', 'min:0', 'lt:'.$this->numericInput('url_lifetime', $settings->url_lifetime)],
            'completion_threshold' => ['sometimes', 'numeric', 'between:0.5,1'],
            'renditions' => ['sometimes', 'array'],
            'renditions.*' => ['integer', 'distinct', Rule::in(array_map(fn (Rendition $rendition): int => $rendition->height, Ladder::uhd()->renditions))],
        ];
    }

    /**
     * The submitted number, or the saved one when it's missing or not a number, so the URL lifetime
     * and the refresh can be compared when only one of them changes.
     */
    protected function numericInput(string $key, int $saved): int
    {
        $value = $this->input($key);

        return is_numeric($value) ? (int) $value : $saved;
    }
}
