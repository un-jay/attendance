<?php

namespace App\Support;

class Duration
{
    /** 分を「7:31」の形にする */
    public static function format(int $minutes): string
    {
        return sprintf('%d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
