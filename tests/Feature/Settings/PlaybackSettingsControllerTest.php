<?php

declare(strict_types=1);

use Domain\Shared\Enums\Language;
use Domain\Users\Models\User;
use Domain\Videos\Settings\PlaybackSettings;
use Modules\Web\Settings\Controllers\PlaybackSettingsController;

it('allows a super-admin to fetch playback settings', function () {
    $user = User::factory()->create();
    $user->assignRole('super-admin');

    $response = $this->actingAs($user)->get(action([PlaybackSettingsController::class, 'show']));

    $response->assertOk();
    $response->assertExactJson([
        'text_language' => Language::English->value,
        'encryption' => false,
        'url_lifetime' => 14400,
        'refresh_before' => 300,
        'completion_threshold' => 0.95,
        'renditions' => [],
        'rendition_options' => [
            ['value' => 2160, 'label' => '2160p'],
            ['value' => 1440, 'label' => '1440p'],
            ['value' => 1080, 'label' => '1080p'],
            ['value' => 720, 'label' => '720p'],
            ['value' => 480, 'label' => '480p'],
            ['value' => 360, 'label' => '360p'],
        ],
    ]);
});

it('denies a regular user from fetching playback settings', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(action([PlaybackSettingsController::class, 'show']));

    $response->assertForbidden();
});

it('allows a super-admin to update playback settings', function () {
    $user = User::factory()->create();
    $user->assignRole('super-admin');

    $response = $this->actingAs($user)->patch(action([PlaybackSettingsController::class, 'update']), [
        'text_language' => 'nl',
        'encryption' => true,
        'url_lifetime' => 1800,
        'refresh_before' => 120,
        'completion_threshold' => 0.9,
        'renditions' => [480, '2160', 1440],
    ]);

    $response->assertRedirect();
    $response->assertInertiaFlash('type', 'success');

    $settings = app(PlaybackSettings::class);

    expect($settings->text_language)->toBe(Language::Dutch)
        ->and($settings->encryption)->toBeTrue()
        ->and($settings->url_lifetime)->toBe(1800)
        ->and($settings->refresh_before)->toBe(120)
        ->and($settings->completion_threshold)->toBe(0.9)
        ->and($settings->renditions)->toBe([2160, 1440, 480]);
});

it('denies a regular user from updating playback settings', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->patch(action([PlaybackSettingsController::class, 'update']), [
        'encryption' => true,
    ]);

    $response->assertForbidden();
});

it('rejects an invalid text language', function () {
    $user = User::factory()->create();
    $user->assignRole('super-admin');

    $response = $this->actingAs($user)->patch(action([PlaybackSettingsController::class, 'update']), [
        'text_language' => 'invalid',
    ]);

    $response->assertInvalid(['text_language']);
});

it('rejects renditions of other sizes', function () {
    $user = User::factory()->create();
    $user->assignRole('super-admin');

    $response = $this->actingAs($user)->patch(action([PlaybackSettingsController::class, 'update']), [
        'renditions' => [540],
    ]);

    $response->assertInvalid(['renditions.0']);
});

it('rejects a completion threshold outside the allowed range', function () {
    $user = User::factory()->create();
    $user->assignRole('super-admin');

    $response = $this->actingAs($user)->patch(action([PlaybackSettingsController::class, 'update']), [
        'completion_threshold' => 1.5,
    ]);

    $response->assertInvalid(['completion_threshold']);
});

it('rejects a url lifetime the player cannot refresh in time', function (array $input, string $field) {
    PlaybackSettings::fake(['url_lifetime' => 1800, 'refresh_before' => 300]);
    $user = User::factory()->create();
    $user->assignRole('super-admin');

    $response = $this->actingAs($user)->patch(action([PlaybackSettingsController::class, 'update']), $input);

    $response->assertInvalid([$field]);
})->with([
    'shorter than a minute' => [['url_lifetime' => 30, 'refresh_before' => 0], 'url_lifetime'],
    'not longer than the saved refresh' => [['url_lifetime' => 300], 'url_lifetime'],
    'a refresh not shorter than the saved lifetime' => [['refresh_before' => 1800], 'refresh_before'],
    'a refresh not shorter than the new lifetime' => [['url_lifetime' => 600, 'refresh_before' => 900], 'refresh_before'],
]);
