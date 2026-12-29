<?php

namespace App\Models;

use App\Enums\CorrectionStatus;
use Carbon\CarbonImmutable;
use Database\Factories\AttendanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['work_date', 'clock_in_at', 'clock_out_at'])]
class Attendance extends Model
{
    /** @use HasFactory<AttendanceFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'work_date' => 'immutable_date:Y-m-d',
            'clock_in_at' => 'immutable_datetime',
            'clock_out_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(BreakTime::class)->orderBy('start_at');
    }

    public function correctionRequests(): HasMany
    {
        return $this->hasMany(CorrectionRequest::class);
    }

    public function pendingCorrection(): HasOne
    {
        return $this->hasOne(CorrectionRequest::class)->where('status', CorrectionStatus::Pending);
    }

    public function breakMinutes(): int
    {
        return (int) $this->breaks
            ->whereNotNull('end_at')
            ->sum(fn (BreakTime $break) => $break->start_at->diffInMinutes($break->end_at));
    }

    /** 休憩を除いた勤務時間。退勤していなければnull */
    public function workMinutes(): ?int
    {
        if ($this->clock_out_at === null) {
            return null;
        }

        return max(0, (int) $this->clock_in_at->diffInMinutes($this->clock_out_at) - $this->breakMinutes());
    }

    public function overtimeMinutes(): int
    {
        return max(0, ($this->workMinutes() ?? 0) - config('attendance.standard_minutes'));
    }

    public function endsNextDay(): bool
    {
        return $this->clock_out_at !== null && ! $this->clock_out_at->isSameDay($this->clock_in_at);
    }

    /** 打刻を続けられる勤務か。当日のものか、出勤から一定の時間内のもの */
    public function isOngoing(CarbonImmutable $now): bool
    {
        return $this->clock_out_at === null
            && ($this->work_date->isSameDay($now)
                || $this->clock_in_at->greaterThan($now->subHours(config('attendance.open_shift_hours'))));
    }

    /** 退勤を押し忘れた勤務 */
    public function scopeForgotten(Builder $query, CarbonImmutable $now): void
    {
        $query->whereNull('clock_out_at')
            ->whereDate('work_date', '<', $now->toDateString())
            ->where('clock_in_at', '<=', $now->subHours(config('attendance.open_shift_hours')));
    }
}
