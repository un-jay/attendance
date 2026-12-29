<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** URLで指定された月や日を読む。正しくない値なら今日を使う */
class DateQuery
{
    public static function month(Request $request): CarbonImmutable
    {
        return self::parse($request->query('month'), 'Y-m')->startOfMonth();
    }

    public static function date(Request $request): CarbonImmutable
    {
        return self::parse($request->query('date'), 'Y-m-d');
    }

    private static function parse(mixed $value, string $format): CarbonImmutable
    {
        $valid = is_string($value)
            && CarbonImmutable::hasFormat($value, $format)
            && CarbonImmutable::createFromFormat('!'.$format, $value)->format($format) === $value;

        return $valid ? CarbonImmutable::createFromFormat('!'.$format, $value) : CarbonImmutable::today();
    }
}
