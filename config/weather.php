<?php

return [
    'open-meteo' => [
        'url' => env('OPEN_METEO_URL', 'https://api.open-meteo.com/v1'),
    ],

    'cache_ttl' => env('WEATHER_CACHE_TTL', 300),
    'default_units' => env('WEATHER_UNITS', 'metric'), // metric | imperial
    'default_timezone' => env('WEATHER_TIMEZONE', 'auto'),

    // defaults requested fields
    'default_hourly' => ['temperature_2m', 'relativehumidity_2m', 'precipitation'],
    'default_daily' => ['temperature_2m_max', 'temperature_2m_min', 'precipitation_sum'],

    // http settings timeout in seconds
    'http_timeout' => env('WEATHER_HTTP_TIMEOUT', 8),

    // suggestion rules: array of rules evaluated in order
    'suggestions' => [
        // Example rule:
        // [
        //   'condition' => 'Clear',
        //   'min_temp' => 30,
        //   'message' => 'It is very hot and sunny — drink water and avoid prolonged sun exposure.'
        // ],
    ],

    // Demo Route Configuration
    'enable_demo_route' => env('WEATHER_ENABLE_DEMO', false),
    'demo_route_prefix' => 'weather-demo',
];
