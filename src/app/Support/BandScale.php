<?php

namespace App\Support;

use App\Models\Attendance;
use Carbon\CarbonImmutable;

/** 時間の帯の目盛り。0時からの時間数で、左端と右端を表す */
final readonly class BandScale
{
    private function __construct(public int $from, public int $to) {}

    /** 6時から24時を基本に、早い出勤や日をまたぐ退勤があれば広げる @param iterable<Attendance|null> $attendances */
    public static function covering(iterable $attendances): self
    {
        $from = 6;
        $to = 24;

        foreach ($attendances as $attendance) {
            if ($attendance === null) {
                continue;
            }
            $from = min($from, (int) floor(self::hour($attendance, $attendance->clock_in_at)));
            $to = max($to, (int) ceil(self::hour($attendance, $attendance->clock_out_at ?? $attendance->clock_in_at)));
        }

        return new self($from, $to);
    }

    /** @return array<int, float> 目盛りの時刻と、左端からの位置(%) */
    public function ticks(int $step = 6): array
    {
        $ticks = [];

        for ($hour = (int) ceil($this->from / $step) * $step; $hour <= $this->to; $hour += $step) {
            $ticks[$hour] = $this->percent($hour);
        }

        return $ticks;
    }

    /** @return array{left: float, width: float} */
    public function segment(Attendance $attendance, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $left = $this->percent(self::hour($attendance, $start));

        return ['left' => $left, 'width' => round($this->percent(self::hour($attendance, $end)) - $left, 3)];
    }

    private function percent(float $hour): float
    {
        return round(max(0, min(100, ($hour - $this->from) / ($this->to - $this->from) * 100)), 3);
    }

    private static function hour(Attendance $attendance, CarbonImmutable $at): float
    {
        return $attendance->work_date->startOfDay()->diffInMinutes($at) / 60;
    }
}
