<?php

namespace MHaggag\LaravelWeather\Facades;

use Illuminate\Support\Facades\Facade;
use MHaggag\LaravelWeather\Services\WeatherService;

/**
 * @method static array get(float $lat, float $lon, array $options = [])
 * @method static array format(array $data, array $options = [])
 * @method static array getAsFormatted(float $lat, float $lon, array $options = [])
 * @method static array current(float $lat, float $lon, array $options = [])
 * @method static string getSuggestion(array $data, array $options = [])
 * @method static string mapWeatherCodeToCondition(int $code, ?string $locale = null)
 * @method static string mapWeatherCodeToIcon(int $code)
 * @method static void clearCache(float $lat, float $lon, array $query = [])
 *
 * @see \MHaggag\LaravelWeather\Services\WeatherService
 */
class Weather extends Facade
{
    protected static function getFacadeAccessor()
    {
        return WeatherService::class;
    }
}
