<?php

namespace Archerzdip\Schedulerx\Tests;

use Archerzdip\Schedulerx\Support\Signature;
use Archerzdip\Schedulerx\Tests\Fixtures\DemoHandler;

class DispatchEndpointTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DemoHandler::$handled = [];
    }

    public function testValidSignatureDispatchesToHandler()
    {
        $response = $this->signedCall($this->body('demo', ['bizDate' => '2026-11-28']));

        $response->assertStatus(200);
        $this->assertCount(1, DemoHandler::$handled);
        $this->assertSame(['bizDate' => '2026-11-28'], DemoHandler::$handled[0]['params']);
    }

    public function testBadSignatureIsRejected()
    {
        $body = $this->body('demo');
        $headers = $this->signHeaders($body);
        $headers['X-Sign'] = str_repeat('0', 64);

        $response = $this->call('POST', '/api/cron/dispatch', [], [], [], $this->serverFrom($headers), $body);

        $response->assertStatus(401);
        $this->assertCount(0, DemoHandler::$handled);
    }

    public function testExpiredTimestampIsRejected()
    {
        $body = $this->body('demo');
        $headers = $this->signHeaders($body, (string) (time() - 3600));

        $response = $this->call('POST', '/api/cron/dispatch', [], [], [], $this->serverFrom($headers), $body);

        $response->assertStatus(401);
        $this->assertSame('expired', $this->jsonReason($response));
    }

    public function testReplayedNonceIsRejected()
    {
        $body = $this->body('demo');
        $nonce = 'fixed-nonce-for-replay';
        $headers = $this->signHeaders($body, (string) time(), $nonce);
        $server = $this->serverFrom($headers);

        $this->call('POST', '/api/cron/dispatch', [], [], [], $server, $body)->assertStatus(200);
        $second = $this->call('POST', '/api/cron/dispatch', [], [], [], $server, $body);

        $second->assertStatus(401);
        $this->assertSame('replay', $this->jsonReason($second));
    }

    public function testUnknownCodeReturns404()
    {
        $response = $this->signedCall($this->body('not-configured'));

        $response->assertStatus(404);
        $this->assertSame('unknown_code', $this->jsonReason($response));
    }

    private function signedCall($body)
    {
        $headers = $this->signHeaders($body);

        return $this->call('POST', '/api/cron/dispatch', [], [], [], $this->serverFrom($headers), $body);
    }

    private function body($code, array $params = [])
    {
        return json_encode([
            'code'                   => $code,
            'triggered_at'           => '2026-11-28T20:09:38+08:00',
            'trace_id'               => 'trace-123',
            'schedulerx_instance_id' => 'instance-123',
            'params'                 => $params,
        ]);
    }

    private function signHeaders($body, $timestamp = null, $nonce = null)
    {
        $timestamp = $timestamp === null ? (string) time() : (string) $timestamp;
        $nonce = $nonce === null ? bin2hex(random_bytes(8)) : $nonce;
        $canonical = Signature::canonical(
            'test-app',
            $timestamp,
            $nonce,
            'POST',
            '/api/cron/dispatch',
            '',
            $body
        );

        return [
            'X-App-Id'    => 'test-app',
            'X-Timestamp' => $timestamp,
            'X-Nonce'     => $nonce,
            'X-Sign'      => Signature::sign($canonical, 'secret-123'),
        ];
    }

    private function serverFrom(array $headers)
    {
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
        foreach ($headers as $name => $value) {
            $server['HTTP_' . strtoupper(str_replace('-', '_', $name))] = $value;
        }

        return $server;
    }
}