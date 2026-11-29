<?php

namespace Archerzdip\Schedulerx\Support;

use Illuminate\Support\Facades\Log;
use Archerzdip\Schedulerx\Data\DispatchPayload;

class DispatchLogger
{
    public function succeeded(DispatchPayload $payload, $seconds)
    {
        $this->write('success', $payload, 200, $seconds);
    }

    public function duplicate(DispatchPayload $payload)
    {
        $this->write('duplicate', $payload, 200, 0);
    }

    public function failed(DispatchPayload $payload, $reason, $message, $status, $seconds)
    {
        $this->write($reason, $payload, $status, $seconds, $message);
    }

    private function write($status, DispatchPayload $payload, $httpStatus, $seconds, $error = null)
    {
        $context = [
            'event'        => 'schedulerx.dispatch',
            'status'       => $status,
            'app_id'       => $payload->appId(),
            'code'         => $payload->code(),
            'trace_id'     => $payload->traceId(),
            'instance_id'  => $payload->schedulerxInstanceId(),
            'channel'      => $payload->channel(),
            'triggered_at' => $payload->triggeredAt()->toIso8601String(),
            'http_status'  => (int) $httpStatus,
            'latency_ms'   => (int) round($seconds * 1000),
            'params_size'  => strlen((string) json_encode($payload->params())),
        ];

        if ($error !== null) {
            $context['error'] = $this->truncate($error, 1024);
        }
        if (config('schedulerx.log.log_params', false)) {
            $context['params'] = $payload->params();
        }
        $snippetLimit = (int) config('schedulerx.log.request_snippet', 2048);
        if ($snippetLimit > 0) {
            $context['request_snippet'] = $this->truncate($payload->rawBody(), $snippetLimit);
        }

        $channel = config('schedulerx.log.channel');
        // Laravel 5.4/5.5 的 Log 没有 channel()，配置了独立通道时回退默认通道
        if (!empty($channel) && method_exists(Log::getFacadeRoot(), 'channel')) {
            Log::channel($channel)->info('schedulerx.dispatch', $context);
        } else {
            Log::info('schedulerx.dispatch', $context);
        }
    }

    private function truncate($value, $limit)
    {
        $value = (string) $value;
        if ($limit <= 0 || strlen($value) <= $limit) {
            return $value;
        }

        return function_exists('mb_strcut')
            ? mb_strcut($value, 0, $limit, 'UTF-8')
            : substr($value, 0, $limit);
    }
}