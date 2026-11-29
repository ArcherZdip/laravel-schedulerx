<?php

namespace Archerzdip\Schedulerx\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Archerzdip\Schedulerx\Data\DispatchPayload;
use Archerzdip\Schedulerx\Exceptions\UnknownCodeException;
use Archerzdip\Schedulerx\SchedulerxManager;
use Archerzdip\Schedulerx\Support\DispatchLogger;

class DispatchController extends Controller
{
    public function __invoke(Request $request, SchedulerxManager $manager, DispatchLogger $logger)
    {
        $payload = DispatchPayload::fromRequest($request);

        if ($payload->code() === '') {
            return response()->json([
                'success'  => false,
                'error'    => 'code 不能为空',
                'trace_id' => $payload->traceId(),
            ], 422);
        }

        if (!$this->rememberInstance($payload)) {
            $logger->duplicate($payload);

            return response()->json([
                'success'   => true,
                'duplicate' => true,
                'trace_id'  => $payload->traceId(),
            ]);
        }

        $start = microtime(true);
        try {
            $handler = $manager->resolve($payload->code());
            $handler->handle($payload);
        } catch (UnknownCodeException $e) {
            $logger->failed($payload, 'unknown_code', $e->getMessage(), 404, microtime(true) - $start);

            // 显式渲染：Laravel 5.4 不会自动调用异常类的 render() 方法
            return $e->render($request);
        } catch (\Throwable $e) {
            // 详细异常只写日志，响应仅返回通用提示，避免泄露内部错误信息
            $logger->failed($payload, 'handler_error', $e->getMessage(), 500, microtime(true) - $start);

            return response()->json([
                'success'  => false,
                'error'    => '任务处理失败',
                'trace_id' => $payload->traceId(),
            ], 500);
        }

        $logger->succeeded($payload, microtime(true) - $start);

        return response()->json([
            'success'  => true,
            'trace_id' => $payload->traceId(),
        ]);
    }

    /**
     * 幂等：同一 schedulerx_instance_id 在 TTL 内只处理一次。
     *
     * @return bool false 表示重复
     */
    private function rememberInstance(DispatchPayload $payload)
    {
        $ttl = (int) config('schedulerx.dedupe_ttl', 0);
        if ($ttl <= 0 || $payload->schedulerxInstanceId() === '') {
            return true;
        }

        // 传 DateTimeInterface 而非整数：5.4 的 Cache TTL 单位是分钟，5.8+ 是秒
        return Cache::add(
            'schedulerx:instance:' . $payload->schedulerxInstanceId(),
            1,
            Carbon::now()->addSeconds($ttl)
        );
    }
}