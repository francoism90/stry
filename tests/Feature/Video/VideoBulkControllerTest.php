<?php

declare(strict_types=1);

use Domain\Tags\Models\Tag;
use Domain\Transcodes\Models\Transcode;
use Domain\Users\Models\User;
use Domain\Videos\Events\VideoHasBeenUpdatedEvent;
use Domain\Videos\Jobs\TranscodeVideo;
use Domain\Videos\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Modules\Web\Videos\Controllers\VideoBulkController;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super-admin');
});

it('deletes the selected videos', function () {
    $videos = Video::factory()->count(2)->create();
    $other = Video::factory()->create();

    $response = $this->actingAs($this->admin)->post(action(VideoBulkController::class), [
        'action' => 'delete',
        'videos' => $videos->pluck('ulid')->all(),
    ]);

    $response->assertRedirect();
    $videos->each(fn (Video $video) => $this->assertSoftDeleted($video));
    $this->assertNotSoftDeleted($other);
});

it('attaches tags to the selected videos', function () {
    $videos = Video::factory()->count(2)->create();
    $tag = Tag::factory()->create();

    $response = $this->actingAs($this->admin)->post(action(VideoBulkController::class), [
        'action' => 'attach-tags',
        'videos' => $videos->pluck('ulid')->all(),
        'tags' => [['id' => $tag->ulid]],
    ]);

    $response->assertRedirect();
    $videos->each(fn (Video $video) => expect($video->fresh()->tags->modelKeys())->toBe([$tag->getKey()]));
});

it('detaches tags from the selected videos and keeps the others', function () {
    $video = Video::factory()->create();
    [$detached, $kept] = Tag::factory()->count(2)->create()->all();
    $video->attachTags([$detached, $kept]);

    $response = $this->actingAs($this->admin)->post(action(VideoBulkController::class), [
        'action' => 'detach-tags',
        'videos' => [$video->ulid],
        'tags' => [['id' => $detached->ulid]],
    ]);

    $response->assertRedirect();
    expect($video->fresh()->tags->modelKeys())->toBe([$kept->getKey()]);
});

it('queues the selected videos for processing', function () {
    Event::fake([VideoHasBeenUpdatedEvent::class]);

    $videos = Video::factory()->count(2)->create();

    $response = $this->actingAs($this->admin)->post(action(VideoBulkController::class), [
        'action' => 'process',
        'videos' => $videos->pluck('ulid')->all(),
    ]);

    $response->assertRedirect();
    Event::assertDispatchedTimes(VideoHasBeenUpdatedEvent::class, 2);
});

it('queues only the selected videos without a transcode for transcoding', function () {
    Bus::fake([TranscodeVideo::class]);

    $pending = Video::factory()->create();
    $transcoded = Video::factory()->create();
    Transcode::factory()->for($transcoded, 'transcodable')->create();

    $response = $this->actingAs($this->admin)->post(action(VideoBulkController::class), [
        'action' => 'transcode',
        'videos' => [$pending->ulid, $transcoded->ulid],
    ]);

    $response->assertRedirect();
    Bus::assertDispatchedTimes(TranscodeVideo::class, 1);
    Bus::assertDispatched(TranscodeVideo::class, fn (TranscodeVideo $job): bool => $job->video->is($pending));
});

it('requires tags to attach or detach', function (string $action) {
    $video = Video::factory()->create();

    $response = $this->actingAs($this->admin)->post(action(VideoBulkController::class), [
        'action' => $action,
        'videos' => [$video->ulid],
    ]);

    $response->assertInvalid(['tags' => 'The tags field is required.']);
})->with(['attach-tags', 'detach-tags']);

it('rejects an unknown action and unknown videos', function () {
    $response = $this->actingAs($this->admin)->post(action(VideoBulkController::class), [
        'action' => 'publish',
        'videos' => ['unknown'],
    ]);

    $response->assertInvalid([
        'action' => 'The selected action is invalid.',
        'videos.0' => 'The selected videos.0 is invalid.',
    ]);
});

it('forbids users who are not super admins', function () {
    $user = User::factory()->create();
    $video = Video::factory()->create(['user_id' => $user->getKey()]);

    $response = $this->actingAs($user)->post(action(VideoBulkController::class), [
        'action' => 'delete',
        'videos' => [$video->ulid],
    ]);

    $response->assertForbidden();
    $this->assertNotSoftDeleted($video);
});
