<?php

declare(strict_types=1);

namespace Support\Logging;

use Illuminate\Log\Logger;
use Monolog\Handler\AbstractHandler;
use Monolog\Level;

/**
 * Lets a log channel write what Admin, Application, Logging asks for (a channel's `tap`), in place of LOG_LEVEL.
 */
class FollowLoggingSetting
{
    public function __invoke(Logger $logger): void
    {
        /** @var \Monolog\Logger $monolog */
        $monolog = $logger->getLogger();

        $monolog->setHandlers(array_map(function ($handler): LoggingSettingHandler {
            if ($handler instanceof AbstractHandler) {
                $handler->setLevel(Level::Debug);
            }

            return new LoggingSettingHandler($handler);
        }, $monolog->getHandlers()));
    }
}
