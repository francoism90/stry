<?php

declare(strict_types=1);

namespace Foundation\Settings;

use Domain\Shared\Enums\Locale;
use Domain\Shared\Enums\Logging;
use Spatie\LaravelSettings\Settings;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript(name: 'ApplicationSettings')]
class GeneralSettings extends Settings
{
    public string $site_name = 'Stry';

    public string $timezone = 'Europe/Amsterdam';

    public Locale $default_locale = Locale::EnUs;

    public bool $allow_registration = false;

    public ?int $max_profiles_per_user = null;

    public ?string $maintenance_message = null;

    public Logging $logging = Logging::Errors;

    public static function group(): string
    {
        return 'general';
    }
}
