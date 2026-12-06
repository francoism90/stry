<?php

use Illuminate\Support\Facades\Config;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        if (! $this->migrator->exists('playback.url_lifetime')) {
            $this->migrator->add('playback.url_lifetime', Config::integer('media.delivery.url_lifetime', 14400));
        }
    }
};
