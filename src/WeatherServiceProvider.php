<?php

namespace MHaggag\LaravelWeather;

use Illuminate\Support\ServiceProvider;
use MHaggag\LaravelWeather\Services\WeatherService;

class WeatherServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/weather.php', 'weather');
        $this->loadTranslationsFrom(__DIR__ . '/../lang', 'weather');

        $this->app->singleton(WeatherService::class, function ($app) {
            return new WeatherService();
        });
    }

    public function boot()
    {
        if (config('weather.enable_demo_route')) {
            $this->loadViewsFrom(__DIR__ . '/../resources/views', 'weather');
            $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/weather.php' => config_path('weather.php'),
            ], 'weather-config');
            $this->publishes([
                __DIR__ . '/../lang' => lang_path('vendor/weather'),
            ], 'weather-translations');
            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/weather'),
            ], 'weather-views');
        }
    }
}
