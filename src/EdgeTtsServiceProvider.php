<?php

namespace Nosun\EdgeTts;

use Illuminate\Support\ServiceProvider;

class EdgeTtsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/edge-tts.php', 'edge-tts'
        );

        $this->app->singleton('edge-tts', function ($app) {
            return new EdgeTts($app['config']['edge-tts']);
        });

        $this->app->alias('edge-tts', EdgeTts::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/edge-tts.php' => config_path('edge-tts.php'),
            ], 'config');

            $this->commands([
                Commands\SynthesizeCommand::class,
                Commands\ListVoicesCommand::class,
            ]);
        }
    }
}
