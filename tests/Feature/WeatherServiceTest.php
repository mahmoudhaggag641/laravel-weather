<?php

namespace MHaggag\LaravelWeather\Tests\Feature;

use Illuminate\Support\Facades\Http;
use MHaggag\LaravelWeather\Services\WeatherService;
use MHaggag\LaravelWeather\WeatherServiceProvider;
use Orchestra\Testbench\TestCase;

class WeatherServiceTest extends TestCase
{
    protected WeatherService $weatherService;

    protected function setUp(): void
    {
        parent::setUp();
        // Resolve the service from the container
        $this->weatherService = $this->app->make(WeatherService::class);
    }

    protected function getPackageProviders($app): array
    {
        return [WeatherServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app): void
    {
        // Setup default config values
        $app['config']->set('cache.default', 'array');
        $app['config']->set('weather.open-meteo.url', 'https://api.open-meteo.com/v1');
        $app['config']->set('weather.cache_ttl', 300);
        $app['config']->set('weather.default_units', 'metric');
        $app['config']->set('weather.suggestions', [
            [
                'condition' => 'Rain', // This will be matched against the translated condition
                'message' => 'Custom rain message.',
            ],
        ]);

        // Setup fake translations for testing purposes
        $app['translator']->addLines([
            'weather::messages.suggestions.hot' => 'It is hot, stay hydrated.',
            'weather::messages.suggestions.rain' => 'It might rain, take an umbrella.',
            'weather::messages.suggestions.cold' => 'It is cold, wear warm clothes.',
            'weather::messages.suggestions.moderate' => 'The weather is moderate.',
            'weather::messages.conditions.clear' => 'Clear',
            'weather::messages.conditions.rain' => 'Rain',
            'weather::messages.conditions.unknown' => 'Unknown',
        ], 'en');
    }

    private function getFakeApiResponse(array $overrides = []): array
    {
        $base = [
            'latitude' => 30.05,
            'longitude' => 31.23,
            'current_weather' => [
                'temperature' => 25.0,
                'windspeed' => 15.0,
                'weathercode' => 0, // Clear
            ],
            'daily' => [],
        ];

        return array_replace_recursive($base, $overrides);
    }

    public function test_it_fetches_and_caches_weather_data(): void
    {
        Http::fake([
            'api.open-meteo.com/*' => Http::sequence()
                ->push($this->getFakeApiResponse(), 200)
                ->push(['error' => 'should not be called'], 500),
        ]);

        // First call should hit the API
        $data = $this->weatherService->get(30.05, 31.23);
        $this->assertEquals(25.0, $data['current_weather']['temperature']);

        // Second call should hit the cache
        $this->weatherService->get(30.05, 31.23);
        Http::assertSentCount(1);
    }

    public function test_it_formats_current_weather(): void
    {
        $rawData = $this->getFakeApiResponse();
        $formatted = $this->weatherService->format($rawData);

        $this->assertEquals('25 °C', $formatted['current']['temperature']);
        $this->assertEquals('15 km/h', $formatted['current']['windspeed']);
        $this->assertEquals('Clear', $formatted['current']['condition']);
        $this->assertEquals('sun', $formatted['current']['icon']);
    }

    public function test_it_can_get_current_weather_directly(): void
    {
        Http::fake([
            'api.open-meteo.com/*' => Http::response($this->getFakeApiResponse(), 200),
        ]);

        $current = $this->weatherService->current(30.05, 31.23);

        $this->assertIsArray($current);
        $this->assertEquals('25 °C', $current['temperature']);
        $this->assertArrayNotHasKey('daily', $current);
    }

    public function test_it_provides_suggestions_based_on_heuristics_and_config(): void
    {
        // Test hot suggestion
        $hotData = $this->getFakeApiResponse(['current_weather' => ['temperature' => 35, 'weathercode' => 0]]);
        $this->assertEquals('It is hot, stay hydrated.', $this->weatherService->getSuggestion($hotData));

        // Test custom rain suggestion from config
        $rainData = $this->getFakeApiResponse(['current_weather' => ['weathercode' => 61]]); // Rain code
        $this->assertEquals('Custom rain message.', $this->weatherService->getSuggestion($rainData));

        // Test cold suggestion
        $coldData = $this->getFakeApiResponse(['current_weather' => ['temperature' => 10]]);
        $this->assertEquals('It is cold, wear warm clothes.', $this->weatherService->getSuggestion($coldData));
    }

    public function test_it_maps_weather_codes_to_conditions_and_icons(): void
    {
        $this->assertEquals('Clear', $this->weatherService->mapWeatherCodeToCondition(0));
        $this->assertEquals('sun', $this->weatherService->mapWeatherCodeToIcon(0));

        $this->assertEquals('Rain', $this->weatherService->mapWeatherCodeToCondition(61));
        $this->assertEquals('rain', $this->weatherService->mapWeatherCodeToIcon(61));
    }
}
