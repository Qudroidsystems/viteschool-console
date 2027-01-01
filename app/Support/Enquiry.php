<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** For the website's enquiries, which stay on the website. */
class Enquiry
{
    public static function when(?string $time): string
    {
        try {
            return $time ? Carbon::parse($time)->timezone(config('app.timezone'))->format('j M Y, g:i a') : '';
        } catch (\Throwable) {
            return '';
        }
    }
}
