<?php

namespace Archerzdip\Schedulerx\Tests;

use PHPUnit\Framework\TestCase;
use Archerzdip\Schedulerx\Support\Signature;

class SignatureTest extends TestCase
{
    /**
     * 黄金向量：来自 Go Worker 真实发出的请求（已抓包核对）。
     */
    public function testGoldenVectorMatchesGoWorker()
    {
        $body = '{"code":"commonSmoke","triggered_at":"2026-11-28T15:08:30+08:00","trace_id":"ccc3425f9b349a6ded1118f037f5952e","schedulerx_instance_id":"local-ccc3425f9b349a6ded1118f037f5952e","params":{"d":"2026-11-28","biz":"demo"}}';

        $canonical = Signature::canonical(
            'commonSmoke',
            '1795849711',
            'e720c090bf1e2679022193fc53016509',
            'POST',
            '/hook',
            '',
            $body
        );

        $this->assertSame(
            'a2a7296238a638a36501350b85cd600e1ccd8b67360b931792cb8bc1b427141e',
            Signature::sign($canonical, 'secret123')
        );
        $this->assertTrue(Signature::verify($canonical, 'secret123', 'a2a7296238a638a36501350b85cd600e1ccd8b67360b931792cb8bc1b427141e'));
    }

    public function testTamperedBodyFails()
    {
        $canonical = Signature::canonical('app', '1700000000', 'nonce', 'POST', '/api/cron/dispatch', '', '{"a":1}');
        $sign = Signature::sign($canonical, 'secret');

        $other = Signature::canonical('app', '1700000000', 'nonce', 'POST', '/api/cron/dispatch', '', '{"a":2}');
        $this->assertFalse(Signature::verify($other, 'secret', $sign));
    }

    public function testSignatureIsCaseInsensitiveHex()
    {
        $canonical = Signature::canonical('app', '1700000000', 'nonce', 'POST', '/x', '', '{}');
        $sign = Signature::sign($canonical, 'secret');

        $this->assertTrue(Signature::verify($canonical, 'secret', strtoupper($sign)));
    }
}