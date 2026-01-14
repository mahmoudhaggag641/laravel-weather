<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use MHaggag\LaravelWeather\Facades\Weather;

Route::middleware('web')->group(function () {
    Route::get(config('weather.demo_route_prefix', 'weather-demo'), function (Request $request) {
        $lat = (float) $request->input('lat', 31.2001); // Default: Alexandria
        $lon = (float) $request->input('lon', 29.9187);

        try {
            $weather = Weather::getAsFormatted($lat, $lon);
        } catch (\Exception $e) {
            $weather = [];
            $error = $e->getMessage();
        }

        return view('weather::sample', [
            'weather' => $weather,
            'error' => $error ?? null,
            'lat' => $lat,
            'lon' => $lon,
        ]);
    });
});