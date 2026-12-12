<?php

use Domain\Shared\Enums\Logging;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Starts with what LOG_LEVEL wrote, which the setting replaces.
     */
    public function up(): void
    {
        if (! $this->migrator->exists('general.logging')) {
            $this->migrator->add('general.logging', Logging::fromLevel((string) config('logging.channels.stderr.level', 'error'))->value);
        }
    }
};
