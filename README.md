# laravel-schedulerx

SchedulerX 定时任务分发网关的 Laravel 扩展：内置**验签接口**、按 `code` 路由到业务 Handler、结构化日志。支持 Laravel 5.4 – 11。

## 安装

支持 Laravel 5.4 – 11，要求 PHP `^7.1.3`。先引入包：

```bash
composer config repositories.schedulerx vcs git@github.com:archerzdip/laravel-schedulerx.git
composer require archerzdip/laravel-schedulerx
```

### 服务提供者注册（按版本）

| Laravel 版本 | 注册方式 | 说明 |
| --- | --- | --- |
| 5.5 – 11 | **自动发现**，无需手动配置 | 包已声明 `extra.laravel.providers` |
| 5.4 | **需手动注册** | 5.4 还没有包自动发现机制 |

**Laravel 5.4 手动注册**：在 `config/app.php` 的 `providers` 数组中加入：

```php
'providers' => [
    // ...
    Archerzdip\Schedulerx\SchedulerxServiceProvider::class,
],
```

### 发布配置

Laravel 5.4 – 11 命令相同：

```bash
php artisan vendor:publish --provider="Archerzdip\Schedulerx\SchedulerxServiceProvider" --tag=schedulerx-config
```

### 版本注意事项

- **PHP 版本**：Laravel 5.4 项目若运行在 PHP 7.0 / 5.6，需先升级到 PHP 7.1+（本包要求 `^7.1.3`）。
- **Laravel 5.4 – 5.7 安全维护已结束**：使用 Composer 2.7+ 安装时可能被安全公告拦截，可临时加 `--no-security-blocking` 完成安装；生产环境建议升级到 5.8+。
- **Laravel 5.4 / 5.5 日志通道**：这两个版本没有 `Log::channel()`，`SCHEDULERX_LOG_CHANNEL` 会被忽略，日志回退到默认通道。

`.env`：

```dotenv
SCHEDULERX_ENABLED=true
SCHEDULERX_ROUTE=api/cron/dispatch
SCHEDULERX_APP_ID=1
SCHEDULERX_APP_SECRET=你的密钥
# 可选
# SCHEDULERX_LOG_CHANNEL=daily
# SCHEDULERX_LOG_PARAMS=false
# SCHEDULERX_LOG_SNIPPET=0          # 请求体片段字节数，0=关闭（默认）
# SCHEDULERX_DEDUPE_TTL=86400
```

## 接入业务

1. 新建 Handler：

```php
namespace App\Schedulerx;

use Archerzdip\Schedulerx\Contracts\SchedulerxHandler;
use Archerzdip\Schedulerx\Data\DispatchPayload;

class SyncEmployeeHandler implements SchedulerxHandler
{
    public function handle(DispatchPayload $payload)
    {
        $date = $payload->param('bizDate', $payload->triggeredAt()->toDateString());
        // ... 业务逻辑
    }
}
```

2. 在 `config/schedulerx.php` 登记（`code` 必须与调度平台任务一致）：

```php
'handlers' => [
    'syncEmployee' => App\Schedulerx\SyncEmployeeHandler::class,
],
```

## 调度平台侧配置

- 处理器（任务名）：通道对应的处理器，如 `HrCommonOneDispatchChannel`
- 任务参数：`dispatchCode=xxxxxxxxxx`
- 服务 `domain + uri` 必须与 `SCHEDULERX_ROUTE` 完全一致（`uri` 即签名 path；不一致时用 `SCHEDULERX_SIGN_PATH` 对齐）

## 请求与验签

```
POST {SCHEDULERX_ROUTE}
X-App-Id / X-Timestamp / X-Nonce / X-Sign / X-Trace-Id
```

```
canonical = app_id \n timestamp \n nonce \n METHOD \n path \n query \n sha256hex(body)
sign      = lowercase hex HMAC-SHA256(secret, canonical)
```

校验项：app_id 存在、时间戳偏差 ≤ `timestamp_tolerance`、签名一致、nonce 未使用（`nonce_ttl`）。

## 日志

每次调用记录一条 `schedulerx.dispatch`：

```
status / app_id / code / trace_id / instance_id / channel / triggered_at
http_status / latency_ms / params_size / request_snippet（默认关闭，>0 时记录前 N 字节）/ error
```

建议在 `config/logging.php` 增加独立通道：

```php
'schedulerx' => [
    'driver' => 'daily',
    'path'   => storage_path('logs/schedulerx.log'),
    'level'  => 'info',
    'days'   => 14,
],
```

## 响应约定

| 场景 | HTTP | 说明 |
| --- | --- | --- |
| 成功 / 重复 | 200 | `{"success":true}`，重复时带 `duplicate:true` |
| 验签失败 | 401 | `reason`: missing_signature / unknown_app / expired / bad_sign / replay |
| code 未配置 | 404 | `reason: unknown_code` |
| 参数非法 | 422 | `code 不能为空` |
| Handler 异常 | 500 | 带脱敏错误摘要 |

调度平台把非 2xx 视为失败，按配置的重试次数重试。

## 测试

包含与 Go 端真实请求一致的签名黄金向量、接口成功/验签失败/过期/重放/未知 code 用例。

默认会解析到当前 PHP 可用的最高 Laravel 版本：

```bash
composer install
vendor/bin/phpunit
```

### Laravel 5.4 / 5.5 兼容性测试

这两个版本需要 `orchestra/testbench` 的 3.4.x / 3.5.x（分别对应 Laravel 5.4 / 5.5），且 testbench 3.4 不锁定 PHPUnit，需在临时副本中显式指定兼容组合（需 PHP 7.x）：

```bash
rsync -a --exclude vendor --exclude composer.lock ./ /tmp/laravel-schedulerx-54/
cd /tmp/laravel-schedulerx-54
composer require --dev "orchestra/testbench:3.4.*" "phpunit/phpunit:^7.5" --no-security-blocking
vendor/bin/phpunit
```

> `--no-security-blocking` 用于跳过 Composer 对已停止安全维护的 Laravel 5.4/5.5 的安装拦截，仅建议用于本地兼容性验证；5.5 将 `3.4.*` 换成 `3.5.*` 即可。

## 兼容性

PHP `^7.1.3 || ^8.0`，Laravel `^5.4` 至 `^11`。

> **Laravel 5.4 / 5.5 注意**：这两个版本的 `Log` 没有 `channel()`，若配置了 `SCHEDULERX_LOG_CHANNEL` 会被忽略，日志回退到默认通道；验签、防重放、幂等等功能均不受影响。