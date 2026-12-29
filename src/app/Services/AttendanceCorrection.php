<?php

namespace App\Services;

use App\Enums\CorrectionStatus;
use App\Models\Attendance;
use App\Models\CorrectionRequest;
use App\Models\User;
use App\Support\ShiftTimes;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** 勤怠の修正。申請、承認、管理者の直接修正 */
class AttendanceCorrection
{
    public function request(Attendance $attendance, ShiftTimes $times, string $reason): CorrectionRequest
    {
        return DB::transaction(function () use ($attendance, $times, $reason) {
            $attendance = Attendance::whereKey($attendance->id)->lockForUpdate()->firstOrFail();
            $this->ensureNoPendingRequest($attendance);

            return $this->record($attendance, $times, $reason);
        });
    }

    public function approve(CorrectionRequest $request, User $admin): void
    {
        DB::transaction(function () use ($request, $admin) {
            $request = CorrectionRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if (! $request->isPending()) {
                throw ValidationException::withMessages(['status' => 'この申請は承認済みです']);
            }

            $this->apply($request->attendance, new ShiftTimes(
                $request->clock_in_at,
                $request->clock_out_at,
                $request->breaks->map(fn ($break) => ['start' => $break->start_at, 'end' => $break->end_at])->all(),
            ));
            $this->markApproved($request, $admin);
        });
    }

    /** 管理者が直接直した内容も、理由と一緒に承認済みの記録として残す */
    public function updateByAdmin(Attendance $attendance, ShiftTimes $times, string $reason, User $admin): void
    {
        DB::transaction(function () use ($attendance, $times, $reason, $admin) {
            $attendance = Attendance::whereKey($attendance->id)->lockForUpdate()->firstOrFail();
            $this->ensureNoPendingRequest($attendance);
            $this->apply($attendance, $times);
            $this->markApproved($this->record($attendance, $times, $reason), $admin);
        });
    }

    private function ensureNoPendingRequest(Attendance $attendance): void
    {
        if ($attendance->pendingCorrection()->exists()) {
            throw ValidationException::withMessages(['reason' => '承認待ちのため修正はできません。']);
        }
    }

    private function record(Attendance $attendance, ShiftTimes $times, string $reason): CorrectionRequest
    {
        $request = $attendance->correctionRequests()->create([
            'clock_in_at' => $times->clockIn,
            'clock_out_at' => $times->clockOut,
            'reason' => $reason,
        ]);
        $request->breaks()->createMany($this->breakRows($times));

        return $request;
    }

    /** 休憩は差分を取らず、申請の内容でまとめて置き換える */
    private function apply(Attendance $attendance, ShiftTimes $times): void
    {
        $attendance->update(['work_date' => $times->clockIn->toDateString(), 'clock_in_at' => $times->clockIn, 'clock_out_at' => $times->clockOut]);
        $attendance->breaks()->delete();
        $attendance->breaks()->createMany($this->breakRows($times));
    }

    private function markApproved(CorrectionRequest $request, User $admin): void
    {
        $request->forceFill([
            'status' => CorrectionStatus::Approved,
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ])->save();
    }

    private function breakRows(ShiftTimes $times): array
    {
        return array_map(fn (array $break) => ['start_at' => $break['start'], 'end_at' => $break['end']], $times->breaks);
    }
}
