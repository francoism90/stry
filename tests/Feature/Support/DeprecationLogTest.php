<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Log;
use Monolog\Handler\NullHandler;

it('defines the deprecations channel up front, so an Octane request finds it', function () {
    expect(config('logging.channels.deprecations'))->toBe([
        'driver' => 'stack',
        'channels' => ['null'],
        'ignore_exceptions' => false,
    ]);

    $handlers = Log::channel('deprecations')->getLogger()->getHandlers();

    expect($handlers)->toHaveCount(1)
        ->and($handlers[0])->toBeInstanceOf(NullHandler::class);
});
