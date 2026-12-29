<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Attendance> */
class AttendanceFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), ...$this->shift(CarbonImmutable::today()->toDateString(), '09:00', '18:00')];
    }

    /** 退勤に「翌01:10」のように書くと翌日の時刻になる */
    public function on(string $date, string $in, ?string $out): static
    {
        return $this->state($this->shift($date, $in, $out));
    }

    /** @param array{0: string, 1: ?string} ...$breaks 日時の文字列 */
    public function withBreaks(array ...$breaks): static
    {
        return $this->afterCreating(function (Attendance $attendance) use ($breaks) {
            foreach ($breaks as [$start, $end]) {
                $attendance->breaks()->create(['start_at' => $start, 'end_at' => $end]);
            }
        });
    }

    private function shift(string $date, string $in, ?string $out): array
    {
        $day = CarbonImmutable::parse($date);
        $nextDay = $out !== null && str_starts_with($out, '翌');

        return [
            'work_date' => $date,
            'clock_in_at' => $day->setTimeFromTimeString($in),
            'clock_out_at' => $out === null ? null : $day->addDays($nextDay ? 1 : 0)->setTimeFromTimeString(str_replace('翌', '', $out)),
        ];
    }
}
