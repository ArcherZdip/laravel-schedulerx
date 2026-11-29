<?php

namespace Archerzdip\Schedulerx;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Archerzdip\Schedulerx\Http\Middleware\VerifySchedulerxSignature;
use Archerzdip\Schedulerx\Support\DispatchLogger;
use Archerzdip\Schedulerx\Support\NonceStore;

class SchedulerxServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/schedulerx.php', 'schedulerx');

        $this->app->singleton(SchedulerxManager::class, function () {
            return new SchedulerxManager();
        });
        $this->app->singleton(NonceStore::class, function () {
            return new NonceStore();
        });
        $this->app->singleton(DispatchLogger::class, function () {
            return new DispatchLogger();
        });
    }

    public function boot()
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/schedulerx.php' => config_path('schedulerx.php'),
            ], 'schedulerx-config');
        }

        $this->registerMiddlewareAlias();
        $this->registerRoutes();
    }

    private function registerMiddlewareAlias()
    {
        $router = $this->app->make('router');
        if (method_exists($router, 'aliasMiddleware')) {
            $router->aliasMiddleware('schedulerx.sign', VerifySchedulerxSignature::class);
        }
    }

    private function registerRoutes()
    {
        if (!config('schedulerx.enabled', true)) {
            return;
        }

        $route = (array) config('schedulerx.route', []);
        $prefix = isset($route['prefix']) && $route['prefix'] !== ''
            ? trim((string) $route['prefix'], '/')
            : 'api/cron/dispatch';
        $middleware = isset($route['middleware']) ? (array) $route['middleware'] : ['api'];
        $middleware[] = VerifySchedulerxSignature::class;

        $attributes = [
            'middleware' => $middleware,
            'prefix'     => $prefix,
        ];
        if (!empty($route['domain'])) {
            $attributes['domain'] = (string) $route['domain'];
        }

        Route::group($attributes, __DIR__ . '/../routes/schedulerx.php');
    }
}