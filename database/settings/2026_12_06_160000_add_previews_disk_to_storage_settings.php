<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Previews were stored on the default disk for thumbnails, which now also becomes their default disk.
     * Without a default disk for previews, the storage settings can't be saved.
     */
    public function up(): void
    {
        if (! $this->migrator->exists('storage.disks')) {
            return;
        }

        $this->migrator->update('storage.disks', function (array $disks): array {
            $disks = array_map(fn (mixed $disk): array => (array) json_decode((string) json_encode($disk), true), $disks);

            if (collect($disks)->contains(fn (array $disk): bool => in_array('previews', $disk['default_for'] ?? [], true))) {
                return $disks;
            }

            return array_map(function (array $disk): array {
                if (! in_array('thumbnails', $disk['default_for'] ?? [], true)) {
                    return $disk;
                }

                return [
                    ...$disk,
                    'contents' => array_values(array_unique([...$disk['contents'] ?? [], 'previews'])),
                    'default_for' => [...$disk['default_for'], 'previews'],
                ];
            }, $disks);
        });
    }
};
