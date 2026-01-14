<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr'}}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laravel Weather Demo</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-md overflow-hidden">
        <div class="bg-blue-600 p-4 text-white">
            <h1 class="text-2xl font-bold">{{ __('weather::messages.demo.title') }}</h1>
            <p class="text-blue-100 text-sm">{{ __('weather::messages.demo.powered_by') }}</p>
        </div>
        
        <div class="p-6">
            <form method="GET" class="mb-6 space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('weather::messages.demo.latitude') }}</label>
                        <input type="number" step="any" name="lat" value="{{ $lat }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border p-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('weather::messages.demo.longitude') }}</label>
                        <input type="number" step="any" name="lon" value="{{ $lon }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border p-2">
                    </div>
                </div>
                <button type="submit" class="w-full bg-blue-600 text-white py-2 px-4 rounded hover:bg-blue-700 transition font-medium">{{ __('weather::messages.demo.update_location') }}</button>
            </form>

            @if(isset($error))
                <div class="bg-red-50 text-red-700 p-4 rounded mb-4 border border-red-200">
                    <strong>{{ __('weather::messages.demo.error') }}</strong> {{ $error }}
                </div>
            @elseif(!empty($weather['current']))
                <div class="text-center mb-6">
                    <div class="text-5xl font-bold text-gray-800 mb-2">{{ $weather['current']['temperature'] }}</div>
                    <div class="text-xl text-gray-600 flex items-center justify-center gap-2 font-medium">
                        <span>{{ $weather['current']['condition'] }}</span>
                    </div>
                    <div class="text-sm text-gray-500 mt-1">{{ __('weather::messages.demo.wind') }} {{ $weather['current']['windspeed'] }}</div>
                </div>

                @if(!empty($weather['suggestion']))
                    <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-4">
                        <p class="text-blue-700 text-sm">{{ $weather['suggestion'] }}</p>
                    </div>
                @endif
                
                <div class="border-t pt-4">
                    <div class="text-xs text-gray-400 text-center">{{ __('weather::messages.demo.last_updated') }} {{ $weather['current']['time'] ?? 'N/A' }}</div>
                </div>
            @endif
        </div>
    </div>
</body>
</html>