<?php

return [
    // 是否注册调度接口；关闭后路由不暴露
    'enabled' => env('SCHEDULERX_ENABLED', true),

    'route' => [
        // 必须与调度平台「服务」配置里的 uri 保持一致（签名 path 用它校验）
        'prefix'     => env('SCHEDULERX_ROUTE', 'api/cron/dispatch'),
        'middleware' => ['api'],
        'domain'     => env('SCHEDULERX_DOMAIN', null),
    ],

    // 多项目/多应用共用：app_id => 密钥；轮换期可给数组，任一匹配即通过
    'apps' => [
        env('SCHEDULERX_APP_ID', '1') => [env('SCHEDULERX_APP_SECRET', '')],
    ],

    // 时间戳允许偏差（秒）
    'timestamp_tolerance' => (int) env('SCHEDULERX_TIMESTAMP_TOLERANCE', 300),

    // nonce 防重放缓存时长（秒），0 表示不校验
    'nonce_ttl' => (int) env('SCHEDULERX_NONCE_TTL', 600),

    // >0 时按 schedulerx_instance_id 幂等，重复请求直接返回 success+duplicate
    'dedupe_ttl' => (int) env('SCHEDULERX_DEDUPE_TTL', 0),

    // 路由被网关改写导致 path 不一致时，显式指定与调度平台 uri 相同的值
    'sign_path' => env('SCHEDULERX_SIGN_PATH', null),

    'log' => [
        // 留空用默认通道；建议在 config/logging.php 增加 schedulerx daily 通道
        'channel'         => env('SCHEDULERX_LOG_CHANNEL', null),
        // 默认关闭：>0 时记录请求体前 N 字节，可能含业务敏感数据，按需开启
        'request_snippet' => (int) env('SCHEDULERX_LOG_SNIPPET', 0),
        'log_params'      => (bool) env('SCHEDULERX_LOG_PARAMS', false),
    ],

    // code => Handler 类名（必须实现 Archerzdip\Schedulerx\Contracts\SchedulerxHandler）
    'handlers' => [
        // 'syncEmployee' => App\Schedulerx\SyncEmployeeHandler::class,
    ],

    // 可选：配置队列名后接口只投递任务并立即返回 202
    // 'queue' => 'schedulerx',
];