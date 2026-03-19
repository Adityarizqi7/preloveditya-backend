<?php

use Carbon\Carbon;

if (!function_exists('tz')) {
    function tz($date, $format = 'Y-m-d H:i:s', $timezone = null)
    {
        if (!$date) return null;

        // Ambil timezone user kalau login
        if (!$timezone && auth()->guard()->check()) {
            $timezone = auth()->guard()->user()->timezone;
        }

        // fallback
        $timezone = $timezone ?? 'Asia/Jakarta';

        return Carbon::parse($date)
            ->timezone($timezone)
            ->format($format);
    }
}