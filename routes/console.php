<?php

declare(strict_types=1);

use Domain\Groups\Models\Group;
use Domain\Shared\Enums\SnapshotFrequency;
use Domain\Transcodes\Models\Transcode;
use Foxws\Media\Commands\CleanCommand as CleanMediaCommand;
use Foxws\Media\Commands\PruneCommand as PruneMediaCommand;
use Illuminate\Auth\Console\ClearResetsCommand;
use Illuminate\Cache\Console\PruneStaleTagsCommand;
use Illuminate\Database\Console\PruneCommand;
use Illuminate\Support\Facades\Schedule;
use Laravel\Horizon\Console\SnapshotCommand;
use Laravel\Sanctum\Console\Commands\PruneExpired;
use Support\System\Commands\CreateSnapshotCommand;

/**
 * The scheduler container runs `schedule:work` all the time, also while the app sleeps. Stopping
 * or updating it kills any task still running, so give withoutOverlapping() a short expiry: a
 * killed task then doesn't keep its lock for a day.
 *
 * Tasks due in the same minute run one after another, so each night hour gets one kind of work:
 * quick cleanup at 01:00, media at 02:00 and the database snapshot alone at 03:00.
 */
Schedule::command(SnapshotCommand::class)
    ->environments('production')
    ->hourly();

Schedule::command(PruneStaleTagsCommand::class)
    ->dailyAt('01:00');

Schedule::command(ClearResetsCommand::class)
    ->dailyAt('01:00');

Schedule::command(PruneExpired::class, ['--hours=24'])
    ->withoutOverlapping(10)
    ->dailyAt('01:00');

Schedule::command(PruneCommand::class, [
    '--model' => [
        Group::class,
        Transcode::class,
    ]])
    ->withoutOverlapping(10)
    ->dailyAt('01:00');

Schedule::command(CleanMediaCommand::class)
    ->dailyAt('02:00');

Schedule::command(PruneMediaCommand::class, ['--older-than' => 10080])
    ->withoutOverlapping(10)
    ->dailyAt('02:00');

if ($snapshotExpression = SnapshotFrequency::configured()->expression()) {
    Schedule::command(CreateSnapshotCommand::class)
        ->cron($snapshotExpression);
}
