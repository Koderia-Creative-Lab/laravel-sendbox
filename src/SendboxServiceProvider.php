<?php

namespace Koderia\Sendbox;

use Illuminate\Support\ServiceProvider;

class SendboxServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/sendbox.php', 'sendbox');

        $this->app->singleton('sendbox', function ($app) {
            $config = $app['config']->get('sendbox', []);

            // Seamless fallback if user has configuration under services.sendbox
            if (empty($config['api_token']) && $app['config']->has('services.sendbox')) {
                $legacy = $app['config']->get('services.sendbox', []);
                $config['api_token'] = $legacy['api_token'] ?? null;
                $config['api_secret'] = $legacy['api_secret'] ?? null;
                $config['url'] = $legacy['url'] ?? $config['url'];
            }

            return new SendboxClient($config);
        });

        $this->app->alias('sendbox', SendboxClient::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/sendbox.php' => config_path('sendbox.php'),
            ], 'sendbox-config');
        }
    }
}
