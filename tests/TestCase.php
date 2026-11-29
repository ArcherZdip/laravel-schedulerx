<?php

namespace Archerzdip\Schedulerx\Tests;

use Orchestra\Testbench\TestCase as OrchestraTestCase;
use Archerzdip\Schedulerx\SchedulerxServiceProvider;
use Archerzdip\Schedulerx\Tests\Fixtures\DemoHandler;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app)
    {
        return [SchedulerxServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('schedulerx.enabled', true);
        $app['config']->set('schedulerx.route.prefix', 'api/cron/dispatch');
        // Testbench 不保证存在 api 中间件组，测试里只保留验签中间件
        $app['config']->set('schedulerx.route.middleware', []);
        $app['config']->set('schedulerx.apps', [
            'test-app' => ['secret-123', 'secret-old'],
        ]);
        $app['config']->set('schedulerx.handlers', [
            'demo' => DemoHandler::class,
        ]);
        $app['config']->set('schedulerx.timestamp_tolerance', 300);
        $app['config']->set('schedulerx.nonce_ttl', 600);
        $app['config']->set('schedulerx.dedupe_ttl', 0);
        $app['config']->set('schedulerx.log.channel', null);
        $app['config']->set('cache.default', 'array');
    }

    /**
     * 兼容不同 Laravel 版本：5.4 的 TestResponse::json() 不支持传 key。
     *
     * @param \Illuminate\Foundation\Testing\TestResponse|\Illuminate\Testing\TestResponse $response
     * @return mixed
     */
    protected function jsonReason($response)
    {
        $body = json_decode($response->getContent(), true);

        return isset($body['reason']) ? $body['reason'] : null;
    }
}