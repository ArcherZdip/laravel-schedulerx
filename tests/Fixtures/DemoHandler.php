<?php

namespace Archerzdip\Schedulerx\Tests\Fixtures;

use Archerzdip\Schedulerx\Contracts\SchedulerxHandler;
use Archerzdip\Schedulerx\Data\DispatchPayload;
use Archerzdip\Schedulerx\Data\DispatchResult;

class DemoHandler implements SchedulerxHandler
{
    /** @var array */
    public static $handled = [];

    public function handle(DispatchPayload $payload)
    {
        self::$handled[] = [
            'code'   => $payload->code(),
            'params' => $payload->params(),
            'trace'  => $payload->traceId(),
        ];

        return DispatchResult::ok();
    }
}