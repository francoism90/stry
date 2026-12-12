<?php

declare(strict_types=1);

use Domain\Shared\Enums\Locale;
use Domain\Shared\Enums\Logging;
use Domain\Users\Models\User;
use Foundation\Settings\GeneralSettings;
use Modules\Web\Settings\Controllers\ApplicationSettingsController;

it('allows a super-admin to fetch application settings', function () {
    $user = User::factory()->create();
    $user->assignRole('super-admin');

    $response = $this->actingAs($user)->get(action([ApplicationSettingsController::class, 'show']));

    $response->assertOk();
    $response->assertJson([
        ...app(GeneralSettings::class)->toArray(),
        'default_locale' => Locale::EnUs->value,
        'logging' => app(GeneralSettings::class)->logging->value,
    ]);
});

it('denies a regular user from fetching application settings', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(action([ApplicationSettingsController::class, 'show']));

    $response->assertForbidden();
});

it('allows a super-admin to update application settings', function () {
    $user = User::factory()->create();
    $user->assignRole('super-admin');

    $response = $this->actingAs($user)->patch(action([ApplicationSettingsController::class, 'update']), [
        'site_name' => 'Stry',
        'allow_registration' => true,
    ]);

    $response->assertRedirect();
    $response->assertInertiaFlash('type', 'success');

    $settings = app(GeneralSettings::class);

    expect($settings->site_name)->toBe('Stry')
        ->and($settings->allow_registration)->toBeTrue()
        ->and($settings->timezone)->toBe('Europe/Amsterdam');
});

it('denies a regular user from updating application settings', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->patch(action([ApplicationSettingsController::class, 'update']), [
        'site_name' => 'Stry',
    ]);

    $response->assertForbidden();
});

it('saves what Stry logs', function () {
    $user = User::factory()->create()->assignRole('super-admin');

    $this->actingAs($user)
        ->patch(action([ApplicationSettingsController::class, 'update']), ['logging' => 'everything'])
        ->assertRedirect()
        ->assertInertiaFlash('type', 'success');

    expect(app(GeneralSettings::class)->logging)->toBe(Logging::Everything);
});

it('refuses a logging choice that is not one of the choices', function () {
    $user = User::factory()->create()->assignRole('super-admin');
    $logging = app(GeneralSettings::class)->logging;

    $this->actingAs($user)
        ->patch(action([ApplicationSettingsController::class, 'update']), ['logging' => 'debug'])
        ->assertSessionHasErrors('logging');

    expect(app(GeneralSettings::class)->logging)->toBe($logging);
});
