<?php

declare(strict_types=1);

namespace MHaggag\LaravelWeather\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use MHaggag\LaravelWeather\Exceptions\WeatherException;

class WeatherService
{
    protected string $baseUrl;
    protected int $cacheTtl;

    public function __construct()
    {
        $this->baseUrl = config('weather.open-meteo.url', 'https://api.open-meteo.com/v1');
        $this->cacheTtl = (int) config('weather.cache_ttl', 300); // seconds
    }

    /**
     * Fetch weather data from Open-Meteo for given coordinates.
     *
     * $options supports:
     *  - timezone (string, default from config or 'auto')
     *  - units: 'metric'|'imperial' (affects temperature/windspeed query) default 'metric'
     *  - hourly: array of hourly fields to request
     *  - daily: array of daily fields to request
     *  - include_current: bool (default true)
     *  - cache: bool (default true)
     *
     * Returns raw API response array.
     *
     * @throws WeatherException
     */
    public function get(float $lat, float $lon, array $options = []): array
    {
        $options = array_merge([
            'timezone' => config('weather.default_timezone', 'auto'),
            'units' => config('weather.default_units', 'metric'),
            'hourly' => config('weather.default_hourly', ['temperature_2m', 'relativehumidity_2m']),
            'daily' => config('weather.default_daily', ['temperature_2m_max', 'temperature_2m_min', 'precipitation_sum']),
            'include_current' => true,
            'cache' => true,
            'cache_ttl' => $this->cacheTtl,
        ], $options);

        $query = $this->buildQuery($lat, $lon, $options);
        $cacheKey = $this->cacheKey($lat, $lon, $query);

        if ($options['cache'] === true) {
            return Cache::remember($cacheKey, $options['cache_ttl'], fn() => $this->fetch($query));
        }

        return $this->fetch($query);
    }

    protected function buildQuery(float $lat, float $lon, array $options): array
    {
        $query = [
            'latitude' => (string) $lat,
            'longitude' => (string) $lon,
            'timezone' => $options['timezone'],
        ];

        // Units mapping for Open-Meteo
        if ($options['units'] === 'imperial') {
            $query['temperature_unit'] = 'fahrenheit';
            $query['windspeed_unit'] = 'mph';
            $query['precipitation_unit'] = 'inch';
        } else {
            $query['temperature_unit'] = 'celsius';
            $query['windspeed_unit'] = 'kmh';
            $query['precipitation_unit'] = 'mm';
        }

        if (!empty($options['hourly'])) {
            $query['hourly'] = implode(',', (array) $options['hourly']);
        }

        if (!empty($options['daily'])) {
            $query['daily'] = implode(',', (array) $options['daily']);
        }

        if ($options['include_current'] ?? false) {
            $query['current_weather'] = 'true';
        }

        // allow passing additional query params via options
        if (!empty($options['extra'])) {
            $query = array_merge($query, $options['extra']);
        }

        return $query;
    }

    protected function fetch(array $query): array
    {
        $url = rtrim($this->baseUrl, '/') . '/forecast';

        try {
            // Retry transient errors a few times, timeout at 8s
            $response = Http::retry(3, 200)
                ->timeout((int) config('weather.http_timeout', 8))
                ->get($url, $query);
        } catch (\Throwable $e) {
            Log::error('WeatherService HTTP failure', ['exception' => $e]);
            throw new WeatherException(trans('weather::messages.errors.connect_failed', ['message' => $e->getMessage()]), 0, $e);
        }

        if (! $response->successful()) {
            $message = trans('weather::messages.errors.request_failed', ['status' => $response->status()]);
            Log::warning('WeatherService non-success status', ['status' => $response->status(), 'body' => $response->body()]);
            throw new WeatherException($message);
        }

        $data = $response->json();

        if (!is_array($data)) {
            throw new WeatherException(trans('weather::messages.errors.invalid_response'));
        }

        // basic validation
        if (!isset($data['current_weather']) && !isset($data['hourly']) && !isset($data['daily'])) {
            throw new WeatherException(trans('weather::messages.errors.invalid_data'));
        }

        return $data;
    }

    /**
     * Format the API response into a consistent structure for display or API responses.
     *
     * @param array $data raw API response
     * @param array $options ['units' => 'metric'|'imperial', 'locale' => 'en']
     */
    public function format(array $data, array $options = []): array
    {
        $options = array_merge([
            'units' => config('weather.default_units', 'metric'),
            'locale' => config('app.locale', 'en'),
        ], $options);

        $units = $options['units'] === 'imperial'
            ? ['temperature' => '°F', 'windspeed' => 'mph']
            : ['temperature' => '°C', 'windspeed' => 'km/h'];

        $formatted = [];

        if (isset($data['current_weather'])) {
            $cw = $data['current_weather'];
            $condition = $this->mapWeatherCodeToCondition((int) ($cw['weathercode'] ?? -1), $options['locale']);
            $formatted['current'] = [
                'temperature' => $this->formatNumber($cw['temperature']) . ' ' . $units['temperature'],
                'windspeed' => $this->formatNumber($cw['windspeed']) . ' ' . $units['windspeed'],
                'winddirection' => $cw['winddirection'] ?? null,
                'time' => $cw['time'] ?? null,
                'condition' => $condition,
                'icon' => $this->mapWeatherCodeToIcon((int) ($cw['weathercode'] ?? -1)),
                'raw' => $cw,
            ];
        }

        if (isset($data['hourly'])) {
            $formatted['hourly'] = $data['hourly']; // keep raw hourly for client side to display; you can pre-process if needed
        }

        if (isset($data['daily'])) {
            $formatted['daily'] = $data['daily'];
        }

        // optionally include suggestions
        $formatted['suggestion'] = $this->getSuggestion($data, $options);

        return $formatted;
    }

    /**
     * Get weather as formatted.
     */
    public function getAsFormatted(float $lat, float $lon, array $options = []): array
    {
        $data = $this->get($lat, $lon, $options);
        return $this->format($data, $options);
    }

    /**
     * Get just the current weather, formatted.
     */
    public function current(float $lat, float $lon, array $options = []): array
    {
        $data = $this->get($lat, $lon, ['include_current' => true] + $options);
        $formatted = $this->format($data, $options);
        return $formatted['current'] ?? [];
    }

    protected function formatNumber($value): string
    {
        // keep two decimals if float-ish, otherwise integer
        if (is_numeric($value) && (int)$value != $value) {
            return number_format((float)$value, 1);
        }

        return (string) $value;
    }

    /**
     * Get a human suggestion based on weather data.
     * Suggestion rules are configurable via config('weather.suggestions').
     *
     * @param array $data raw API response
     * @param array $options override thresholds or units if required
     */
    public function getSuggestion(array $data, array $options = []): string
    {
        $options = array_merge([
            'units' => config('weather.default_units', 'metric'),
            'locale' => config('app.locale', 'en'),
        ], $options);

        $rules = config('weather.suggestions', []);

        // fallback simple suggestion logic if current_weather exists
        $temp = $data['current_weather']['temperature'] ?? null;
        $code = $data['current_weather']['weathercode'] ?? null;

        if ($temp !== null && $code !== null) {
            // use configured thresholds first
            foreach ($rules as $rule) {
                // rule example: ['condition' => 'Clear', 'min_temp' => 30, 'message' => '...']
                $matchCondition = empty($rule['condition']) || $this->mapWeatherCodeToCondition((int)$code, 'en') === $rule['condition'];
                $minOk = !isset($rule['min_temp']) || $temp >= $rule['min_temp'];
                $maxOk = !isset($rule['max_temp']) || $temp <= $rule['max_temp'];

                if ($matchCondition && $minOk && $maxOk) {
                    return (string) $rule['message'];
                }
            }

            // default heuristics if no rule matched
            // Use codes for logic instead of strings to be language agnostic

            // Code 0 = Clear
            if ($code === 0 && $temp >= ($options['units'] === 'imperial' ? 86 : 30)) {
                return trans('weather::messages.suggestions.hot', [], $options['locale']);
            }

            // Rain codes: 51, 53, 55, 56, 57, 61, 63, 65, 66, 67, 80, 81, 82
            if (in_array($code, [51, 53, 55, 56, 57, 61, 63, 65, 66, 67, 80, 81, 82])) {
                return trans('weather::messages.suggestions.rain', [], $options['locale']);
            }

            // Thunderstorm codes: 95, 96, 99
            if (in_array($code, [95, 96, 99])) {
                return trans('weather::messages.suggestions.thunderstorm', [], $options['locale']);
            }

            // Fog codes: 45, 48
            if (in_array($code, [45, 48])) {
                return trans('weather::messages.suggestions.fog', [], $options['locale']);
            }

            if ($temp < ($options['units'] === 'imperial' ? 59 : 15)) {
                return trans('weather::messages.suggestions.cold', [], $options['locale']);
            }
        }

        return trans('weather::messages.suggestions.moderate', [], $options['locale']);
    }

    /**
     * Map Open-Meteo weathercode to readable condition.
     */
    public function mapWeatherCodeToCondition(int $code, ?string $locale = null): string
    {
        $key = match (true) {
            $code === 0 => 'clear',
            in_array($code, [1, 2, 3]) => 'partly_cloudy',
            in_array($code, [45, 48]) => 'fog',
            in_array($code, [51, 53, 55, 56, 57]) => 'drizzle',
            in_array($code, [61, 63, 65, 66, 67]) => 'rain',
            in_array($code, [71, 73, 75, 77]) => 'snow',
            in_array($code, [80, 81, 82]) => 'rain_showers',
            in_array($code, [95, 96, 99]) => 'thunderstorm',
            default => 'unknown',
        };

        return trans("weather::messages.conditions.{$key}", [], $locale);
    }

    /**
     * Map a weather code to an icon name (that your UI can map to an SVG or font-icon).
     */
    public function mapWeatherCodeToIcon(int $code): string
    {
        // keep simple icon names; consumers can map them to actual assets
        return match (true) {
            $code === 0 => 'sun',
            in_array($code, [1, 2, 3]) => 'cloud-sun',
            in_array($code, [45, 48]) => 'fog',
            in_array($code, [51, 53, 55, 56, 57]) => 'drizzle',
            in_array($code, [61, 63, 65, 66, 67]) => 'rain',
            in_array($code, [71, 73, 75, 77]) => 'snow',
            in_array($code, [80, 81, 82]) => 'cloud-showers',
            in_array($code, [95, 96, 99]) => 'thunder',
            default => 'question',
        };
    }

    protected function cacheKey(float $lat, float $lon, array $query): string
    {
        // stable key based on lat/lon and sorted query
        ksort($query);
        return 'weather:' . md5($lat . ':' . $lon . ':' . json_encode($query));
    }

    /**
     * Clear cached weather for given coordinates (optional convenience).
     */
    public function clearCache(float $lat, float $lon, array $query = []): void
    {
        $key = $this->cacheKey($lat, $lon, $query);
        Cache::forget($key);
    }
}
