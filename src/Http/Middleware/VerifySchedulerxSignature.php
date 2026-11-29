<?php

namespace Archerzdip\Schedulerx\Http\Middleware;

use Closure;
use Archerzdip\Schedulerx\Exceptions\InvalidSignatureException;
use Archerzdip\Schedulerx\Support\NonceStore;
use Archerzdip\Schedulerx\Support\Signature;

class VerifySchedulerxSignature
{
    /** @var NonceStore */
    private $nonces;

    public function __construct(NonceStore $nonces)
    {
        $this->nonces = $nonces;
    }

    public function handle($request, Closure $next)
    {
        try {
            $this->verify($request);
        } catch (InvalidSignatureException $e) {
            // 显式渲染：Laravel 5.4 不会自动调用异常类的 render() 方法
            return $e->render($request);
        }

        return $next($request);
    }

    /**
     * 校验签名与防重放，失败时抛出 InvalidSignatureException。
     *
     * @param \Illuminate\Http\Request $request
     * @return void
     */
    private function verify($request)
    {
        if (!config('schedulerx.enabled', true)) {
            abort(404);
        }

        $appId = (string) $request->header('X-App-Id', '');
        $timestamp = (string) $request->header('X-Timestamp', '');
        $nonce = (string) $request->header('X-Nonce', '');
        $signature = (string) $request->header('X-Sign', '');

        if ($appId === '' || $timestamp === '' || $nonce === '' || $signature === '') {
            throw new InvalidSignatureException('缺少签名参数', 'missing_signature');
        }

        $secrets = $this->secrets($appId);
        if (!$secrets) {
            throw new InvalidSignatureException('未知 app_id', 'unknown_app');
        }

        $tolerance = (int) config('schedulerx.timestamp_tolerance', 300);
        if (!ctype_digit($timestamp) || abs(time() - (int) $timestamp) > $tolerance) {
            throw new InvalidSignatureException('时间戳超出允许范围', 'expired');
        }

        $canonical = Signature::canonical(
            $appId,
            $timestamp,
            $nonce,
            $request->getMethod(),
            $this->signPath($request),
            (string) $request->getQueryString(),
            (string) $request->getContent()
        );

        $valid = false;
        foreach ($secrets as $secret) {
            if (Signature::verify($canonical, $secret, $signature)) {
                $valid = true;
                break;
            }
        }
        if (!$valid) {
            throw new InvalidSignatureException('签名校验失败', 'bad_sign');
        }

        $nonceTtl = (int) config('schedulerx.nonce_ttl', 600);
        if (!$this->nonces->remember($appId, $nonce, $nonceTtl)) {
            throw new InvalidSignatureException('重复请求（nonce 已使用）', 'replay');
        }
    }

    /**
     * @param string $appId
     * @return array
     */
    private function secrets($appId)
    {
        $apps = (array) config('schedulerx.apps', []);
        if (!isset($apps[$appId])) {
            return [];
        }

        $secrets = is_array($apps[$appId]) ? $apps[$appId] : [$apps[$appId]];
        $result = [];
        foreach ($secrets as $secret) {
            $secret = (string) $secret;
            if ($secret !== '') {
                $result[] = $secret;
            }
        }

        return $result;
    }

    /**
     * 优先使用配置的 sign_path，保证与调度平台服务 uri 完全一致。
     *
     * @return string
     */
    private function signPath($request)
    {
        $configured = config('schedulerx.sign_path');
        if (is_string($configured) && $configured !== '') {
            return '/' . ltrim($configured, '/');
        }

        $path = '/' . ltrim($request->path(), '/');

        return $path === '' ? '/' : $path;
    }
}