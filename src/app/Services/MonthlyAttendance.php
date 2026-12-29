<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** 1人の1か月分の勤怠と合計 */
final readonly class MonthlyAttendance
{
    /** @param Collection<string, Attendance> $byDate */
    private function __construct(public CarbonImmutable $month, private Collection $byDate) {}

    public static function for(User $user, CarbonImmutable $month): self
    {
        $month = $month->startOfMonth();

        return new self($month, $user->attendances()
            ->with('breaks')
            ->whereDate('work_date', '>=', $month->toDateString())
            ->whereDate('work_date', '<=', $month->endOfMonth()->toDateString())
            ->get()
            ->keyBy(fn (Attendance $attendance) => $attendance->work_date->toDateString()));
    }

    /** @return Collection<int, array{date: CarbonImmutable, attendance: ?Attendance}> 記録のない日も含む */
    public function days(): Collection
    {
        return collect(range(0, $this->month->daysInMonth - 1))->map(function (int $offset) {
            $date = $this->month->addDays($offset);

            return ['date' => $date, 'attendance' => $this->byDate->get($date->toDateString())];
        });
    }

    public function workDays(): int
    {
        return $this->byDate->whereNotNull('clock_out_at')->count();
    }

    public function workMinutes(): int
    {
        return (int) $this->byDate->sum(fn (Attendance $attendance) => $attendance->workMinutes() ?? 0);
    }

    public function overtimeMinutes(): int
    {
        return (int) $this->byDate->sum(fn (Attendance $attendance) => $attendance->overtimeMinutes());
    }
}
