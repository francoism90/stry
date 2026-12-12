<?php

declare(strict_types=1);

namespace Support\Logging;

use Domain\Shared\Enums\Logging;
use Monolog\Handler\HandlerWrapper;
use Monolog\LogRecord;

/**
 * Drops the entries below the level of the Logging setting, read for each entry: Octane and Horizon workers keep
 * their channels between requests and jobs, so a level read once would ignore a change until the worker restarts.
 */
class LoggingSettingHandler extends HandlerWrapper
{
    public function isHandling(LogRecord $record): bool
    {
        return Logging::configured()->level()->includes($record->level) && parent::isHandling($record);
    }

    public function handle(LogRecord $record): bool
    {
        if (! $this->isHandling($record)) {
            return false;
        }

        return parent::handle($record);
    }

    /**
     * @param  array<LogRecord>  $records
     */
    public function handleBatch(array $records): void
    {
        parent::handleBatch(array_values(array_filter($records, $this->isHandling(...))));
    }
}
