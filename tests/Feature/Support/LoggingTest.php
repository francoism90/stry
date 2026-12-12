<?php

declare(strict_types=1);

use Domain\Shared\Enums\Logging;
use Foundation\Settings\GeneralSettings;
use Illuminate\Support\Facades\Log;
use Monolog\Handler\TestHandler;
use Monolog\LogRecord;
use Support\Logging\FollowLoggingSetting;

/**
 * Makes the default channel one that follows the Logging setting, as the stderr channel does in production,
 * and returns what it writes.
 */
function journal(): TestHandler
{
    config([
        'logging.default' => 'journal',
        'logging.channels.journal' => [
            'driver' => 'monolog',
            'handler' => TestHandler::class,
            'level' => 'error',
            'tap' => [FollowLoggingSetting::class],
        ],
    ]);

    $follower = Log::channel('journal')->getLogger()->getHandlers()[0];

    return (fn (): TestHandler => $this->handler)->call($follower);
}

function chooseLogging(Logging $logging): void
{
    $settings = app(GeneralSettings::class);
    $settings->logging = $logging;
    $settings->save();
}

/**
 * @return list<string>
 */
function journalLevels(TestHandler $journal): array
{
    return array_map(fn (LogRecord $record): string => $record->level->getName(), $journal->getRecords());
}

it('writes only the entries at or above the chosen level, whatever the channel\'s level', function (Logging $logging, array $levels) {
    $journal = journal();
    chooseLogging($logging);

    Log::debug('A mail sent through the log mailer.');
    Log::info('Transcoding video');
    Log::warning('Something odd.');
    Log::error('Something broke.');

    expect(journalLevels($journal))->toBe($levels);
})->with([
    'errors' => [Logging::Errors, ['ERROR']],
    'warnings' => [Logging::Warnings, ['WARNING', 'ERROR']],
    'everything' => [Logging::Everything, ['DEBUG', 'INFO', 'WARNING', 'ERROR']],
]);

it('follows a change without a new channel, as a worker keeps its channels', function () {
    $journal = journal();
    chooseLogging(Logging::Errors);

    Log::warning('Left out.');

    chooseLogging(Logging::Everything);
    app()->forgetScopedInstances();

    Log::warning('Written.');

    expect($journal->getRecords())->toHaveCount(1)
        ->and($journal->getRecords()[0]->message)->toBe('Written.');
});

it('starts with what LOG_LEVEL wrote', function (string $level, Logging $logging) {
    expect(Logging::fromLevel($level))->toBe($logging);
})->with([
    ['emergency', Logging::Errors],
    ['error', Logging::Errors],
    ['warning', Logging::Warnings],
    ['notice', Logging::Warnings],
    ['info', Logging::Everything],
    ['debug', Logging::Everything],
]);
