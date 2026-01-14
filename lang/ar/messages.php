<?php

return [
    'conditions' => [
        'clear' => 'صافي',
        'partly_cloudy' => 'غائم جزئياً',
        'fog' => 'ضباب',
        'drizzle' => 'رذاذ',
        'rain' => 'مطر',
        'snow' => 'ثلج',
        'rain_showers' => 'زخات مطر',
        'thunderstorm' => 'عاصفة رعدية',
        'unknown' => 'غير معروف',
    ],
    'suggestions' => [
        'hot' => 'السماء صافية ودرجة الحرارة مرتفعة — حافظ على رطوبة جسمك إذا خرجت.',
        'rain' => 'طقس ممطر — فكر في أخذ مظلة أو معطف واق من المطر.',
        'thunderstorm' => 'توقعات بعواصف رعدية — يفضل البقاء في الداخل وتجنب المناطق المكشوفة.',
        'fog' => 'ظروف ضبابية — قد بحذر واستخدم المصابيح الأمامية.',
        'cold' => 'طقس بارد — ارتد ملابس دافئة.',
        'moderate' => 'الطقس يبدو معتدلاً — نتمنى لك يوماً رائعاً!',
    ],
    'errors' => [
        'connect_failed' => 'فشل الاتصال بـ API الطقس: :message',
        'request_failed' => 'فشل طلب API الطقس بالحالة: :status',
        'invalid_response' => 'استجابة API الطقس غير صالحة (ليست JSON).',
        'invalid_data' => "بيانات الطقس غير صالحة: 'current_weather'/'hourly'/'daily' غير موجودة في الاستجابة.",
    ],
    'demo' => [
        'title' => 'تحقق الطقس',
        'powered_by' => 'مدعوم من محمود حجاج',
        'latitude' => 'خط الطول',
        'longitude' => 'خط الطول',
        'update_location' => 'تحديث الموقع',
        'error' => 'خطأ:',
        'wind' => 'رياح:',
        'last_updated' => 'آخر تحديث:',
    ]
];
