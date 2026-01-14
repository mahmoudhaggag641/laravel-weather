<?php

return [
    'conditions' => [
        'clear' => 'Clear',
        'partly_cloudy' => 'Partly Cloudy',
        'fog' => 'Fog',
        'drizzle' => 'Drizzle',
        'rain' => 'Rain',
        'snow' => 'Snow',
        'rain_showers' => 'Rain Showers',
        'thunderstorm' => 'Thunderstorm',
        'unknown' => 'Unknown',
    ],
    'suggestions' => [
        'hot' => 'Clear skies and high temperature — stay hydrated if heading out.',
        'rain' => 'Rainy weather — consider taking an umbrella or waterproof jacket.',
        'thunderstorm' => 'Thunderstorms expected — better stay indoors and avoid exposed areas.',
        'fog' => 'Foggy conditions — drive carefully and use headlights.',
        'cold' => 'Cold weather — wear warm clothes.',
        'moderate' => 'Weather looks moderate — have a great day!',
    ],
    'errors' => [
        'connect_failed' => 'Failed to connect to weather API: :message',
        'request_failed' => 'Weather API request failed with status: :status',
        'invalid_response' => 'Invalid weather API response (not JSON).',
        'invalid_data' => "Invalid weather data: 'current_weather'/'hourly'/'daily' not found in API response.",
    ],
    'demo' => [
        'title' => 'Weather Check',
        'powered_by' => 'Powered by MHaggag',
        'latitude' => 'Latitude',
        'longitude' => 'Longitude',
        'update_location' => 'Update Location',
        'error' => 'Error:',
        'wind' => 'Wind:',
        'last_updated' => 'Last updated:',
    ],
];
