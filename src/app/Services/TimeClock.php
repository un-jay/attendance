<?php

namespace App\Services;

use App\Enums\WorkStatus;
use App\Exceptions\InvalidPunchException;
use App\Models\Attendance;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;

/** 打刻。時刻と状態はサーバー側で決め、画面から送られた値は使わない */
class TimeClock
{
    public function status(User $user): WorkStatus
    {
        $current = $this->current($user);

        return match (true) {
            $current === null => WorkStatus::Off,
            $current->clock_out_at !== null => WorkStatus::Finished,
            $current->breaks->contains(fn ($break) => $break->end_at === null) => WorkStatus::OnBreak,
            default => WorkStatus::Working,
        };
    }

    /** 続いている勤務があればそれを、なければ今日の勤務を返す */
    public function current(User $user): ?Attendance
    {
        $now = $this->now();
        $open = $user->attendances()->whereNull('clock_out_at')->latest('clock_in_at')->first();

        if ($open?->isOngoing($now)) {
            return $open;
        }

        return $user->attendances()->whereDate('work_date', $now->toDateString())->first();
    }

    public function clockIn(User $user): Attendance
    {
        return $this->punch($user, WorkStatus::Off, fn (?Attendance $current, CarbonImmutable $now) => $user
            ->attendances()
            ->create(['work_date' => $now->toDateString(), 'clock_in_at' => $now]));
    }

    public function startBreak(User $user): Attendance
    {
        return $this->punch($user, WorkStatus::Working, function (Attendance $current, CarbonImmutable $now) {
            $current->breaks()->create(['start_at' => $now]);

            return $current;
        });
    }

    public function endBreak(User $user): Attendance
    {
        return $this->punch($user, WorkStatus::OnBreak, function (Attendance $current, CarbonImmutable $now) {
            $current->breaks()->whereNull('end_at')->update(['end_at' => $now]);

            return $current;
        });
    }

    public function clockOut(User $user): Attendance
    {
        return $this->punch($user, WorkStatus::Working, function (Attendance $current, CarbonImmutable $now) {
            $current->update(['clock_out_at' => $now]);

            return $current;
        });
    }

    /** 同時に押されても二重に記録しないよう、利用者の行をロックしてから状態を確かめる */
    private function punch(User $user, WorkStatus $required, Closure $record): Attendance
    {
        return DB::transaction(function () use ($user, $required, $record) {
            User::whereKey($user->id)->lockForUpdate()->first();

            if ($this->status($user) !== $required) {
                throw new InvalidPunchException('今の状態ではこの操作はできません');
            }

            return $record($this->current($user), $this->now())->refresh();
        });
    }

    private function now(): CarbonImmutable
    {
        return CarbonImmutable::now()->startOfMinute();
    }
}
