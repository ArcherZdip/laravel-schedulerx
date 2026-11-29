<?php

namespace Archerzdip\Schedulerx\Contracts;

use Archerzdip\Schedulerx\Data\DispatchPayload;

interface SchedulerxHandler
{
    /**
     * 处理一次调度调用。
     *
     * @param DispatchPayload $payload
     * @return mixed
     */
    public function handle(DispatchPayload $payload);
}