<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** 1日分の出勤・退勤・休憩。画面の「時:分」を日付つきの日時にそろえる */
final readonly class ShiftTimes
{
    /** @param list<array{start: CarbonImmutable, end: CarbonImmutable}> $breaks */
    public function __construct(
        public CarbonImmutable $clockIn,
        public CarbonImmutable $clockOut,
        public array $breaks = [],
    ) {}

    /**
     * 「翌日に退勤」を選んだ勤務では、出勤より前の時刻を翌日の時刻とみなす。
     *
     * @param  list<array{start: string, end: string}>  $breaks
     */
    public static function fromInput(
        CarbonImmutable $workDate,
        string $clockIn,
        string $clockOut,
        bool $endsNextDay,
        array $breaks = [],
    ): self {
        $start = $workDate->setTimeFromTimeString($clockIn);
        $onShift = function (string $time) use ($workDate, $start, $endsNextDay): CarbonImmutable {
            $at = $workDate->setTimeFromTimeString($time);

            return $endsNextDay && $at->lessThan($start) ? $at->addDay() : $at;
        };

        return new self(
            $start,
            $workDate->setTimeFromTimeString($clockOut)->addDays($endsNextDay ? 1 : 0),
            array_map(fn (array $break) => [
                'start' => $onShift($break['start']),
                'end' => $onShift($break['end']),
            ], $breaks),
        );
    }

    public function hasValidClock(): bool
    {
        return $this->clockIn->lessThan($this->clockOut)
            && $this->clockIn->diffInMinutes($this->clockOut) <= 24 * 60;
    }

    public function breakIsInsideShift(int $index): bool
    {
        ['start' => $start, 'end' => $end] = $this->breaks[$index];

        return $start->greaterThanOrEqualTo($this->clockIn)
            && $end->lessThanOrEqualTo($this->clockOut)
            && $start->lessThan($end);
    }

    /** 前の休憩と重なっている休憩の番号 */
    public function overlappingBreakIndexes(): array
    {
        $order = array_keys($this->breaks);
        usort($order, fn ($a, $b) => $this->breaks[$a]['start'] <=> $this->breaks[$b]['start']);
        $overlapping = [];
        $lastEnd = null;

        foreach ($order as $index) {
            if ($lastEnd !== null && $this->breaks[$index]['start']->lessThan($lastEnd)) {
                $overlapping[] = $index;
            }
            $end = $this->breaks[$index]['end'];
            $lastEnd = $lastEnd === null || $end->greaterThan($lastEnd) ? $end : $lastEnd;
        }

        return $overlapping;
    }
}
