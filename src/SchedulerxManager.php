<?php

namespace Archerzdip\Schedulerx;

use RuntimeException;
use Archerzdip\Schedulerx\Contracts\SchedulerxHandler;
use Archerzdip\Schedulerx\Exceptions\UnknownCodeException;

class SchedulerxManager
{
    /**
     * @return array code => handler
     */
    public function handlers()
    {
        return (array) config('schedulerx.handlers', []);
    }

    public function has($code)
    {
        $handlers = $this->handlers();

        return isset($handlers[$code]);
    }

    /**
     * @param string $code
     * @return SchedulerxHandler
     */
    public function resolve($code)
    {
        $handlers = $this->handlers();
        if (!isset($handlers[$code])) {
            throw new UnknownCodeException('未配置处理器: ' . $code);
        }

        $target = $handlers[$code];
        if ($target instanceof SchedulerxHandler) {
            return $target;
        }
        if (is_string($target) && class_exists($target)) {
            $target = app($target);
        }
        if (!$target instanceof SchedulerxHandler) {
            throw new RuntimeException('处理器必须实现 ' . SchedulerxHandler::class . '：' . $code);
        }

        return $target;
    }
}