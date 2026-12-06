<?php

declare(strict_types=1);

use Domain\Shared\DataObjects\StorageDisk;
use Domain\Shared\Enums\DiskContent;
use Foundation\Settings\StorageSettings;

function migratePreviewsDisk(): StorageSettings
{
    (require database_path('settings/2026_12_06_160000_add_previews_disk_to_storage_settings.php'))->up();

    return app(StorageSettings::class)->refresh();
}

it('stores previews on the disk that is the default for thumbnails', function () {
    $settings = app(StorageSettings::class);
    $settings->disks = [
        StorageDisk::from(['name' => 'media', 'label' => 'Media', 'driver' => 's3', 'contents' => ['videos'], 'default_for' => ['videos']]),
        StorageDisk::from(['name' => 'conversions', 'label' => 'Conversions', 'driver' => 's3', 'serve' => true, 'contents' => ['conversions', 'thumbnails'], 'default_for' => ['conversions', 'thumbnails']]),
    ];
    $settings->save();

    $settings = migratePreviewsDisk();

    expect($settings->defaultDiskFor(DiskContent::Previews)?->name)->toBe('conversions')
        ->and($settings->find('conversions')?->contents)->toBe(['conversions', 'thumbnails', 'previews'])
        ->and($settings->find('media')?->contents)->toBe(['videos']);
});

it('leaves a disk that is already the default for previews alone', function () {
    $settings = app(StorageSettings::class);
    $settings->disks = [
        StorageDisk::from(['name' => 'conversions', 'label' => 'Conversions', 'driver' => 's3', 'serve' => true, 'contents' => ['thumbnails'], 'default_for' => ['thumbnails']]),
        StorageDisk::from(['name' => 'previews', 'label' => 'Previews', 'driver' => 's3', 'serve' => true, 'contents' => ['previews'], 'default_for' => ['previews']]),
    ];
    $settings->save();
    $disks = collect($settings->disks)->map->toArray()->all();

    expect(collect(migratePreviewsDisk()->disks)->map->toArray()->all())->toBe($disks);
});
