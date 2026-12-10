<?php

declare(strict_types=1);

use Domain\Transcodes\Models\Transcode;
use Domain\Users\Models\User;
use Illuminate\Support\Facades\Storage;
use Modules\Web\Transcodes\Controllers\TranscodeBulkDeleteController;

beforeEach(fn () => Storage::fake('transcodes'));

it('deletes the selected transcodes', function () {
    $admin = User::factory()->create()->assignRole('super-admin');
    $transcodes = Transcode::factory()->count(2)->create();
    $other = Transcode::factory()->create();

    $response = $this->actingAs($admin)->post(action(TranscodeBulkDeleteController::class), [
        'transcodes' => $transcodes->pluck('ulid')->all(),
    ]);

    $response->assertRedirect();
    $transcodes->each(fn (Transcode $transcode) => expect(Transcode::query()->find($transcode->getKey()))->toBeNull());
    expect(Transcode::query()->find($other->getKey()))->not->toBeNull();
});

it('forbids deleting transcodes the user does not own', function () {
    $user = User::factory()->create();
    $own = Transcode::factory()->create(['user_id' => $user->getKey()]);
    $foreign = Transcode::factory()->create(['user_id' => User::factory()->create()->getKey()]);

    $response = $this->actingAs($user)->post(action(TranscodeBulkDeleteController::class), [
        'transcodes' => [$own->ulid, $foreign->ulid],
    ]);

    $response->assertForbidden();
    expect(Transcode::query()->find($own->getKey()))->not->toBeNull()
        ->and(Transcode::query()->find($foreign->getKey()))->not->toBeNull();
});

it('requires transcodes to delete', function () {
    $admin = User::factory()->create()->assignRole('super-admin');

    $response = $this->actingAs($admin)->post(action(TranscodeBulkDeleteController::class), []);

    $response->assertInvalid(['transcodes' => 'The transcodes field is required.']);
});
