<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Attendance;
use App\Models\User;
use App\Services\AttendanceCorrection;
use App\Support\ShiftTimes;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** 見本のデータ。実在の人物とは関係がない。何度実行しても同じ状態に戻る */
class DatabaseSeeder extends Seeder
{
    public const PASSWORD = 'password';

    /** ログイン画面に出す見本のアカウント */
    public const ACCOUNTS = [
        'before@example.com' => ['青木 みのり', '出勤前'],
        'working@example.com' => ['水野 そうた', '勤務中'],
        'finished@example.com' => ['藤井 ことは', '退勤済み'],
    ];

    public const ADMIN_EMAIL = 'admin@example.com';

    private CarbonImmutable $now;

    public function run(): void
    {
        $this->now = CarbonImmutable::now()->startOfMinute();

        DB::transaction(function () {
            // 関連する勤怠と申請も、外部キーの設定で一緒に消える
            User::query()->delete();
            $password = Hash::make(self::PASSWORD);

            $admin = $this->user('小林 はるか', self::ADMIN_EMAIL, $password, Role::Admin);
            $staff = collect(self::ACCOUNTS)->map(fn (array $account, string $email) => $this->user($account[0], $email, $password));
            $night = $this->user('森 いつき', 'night@example.com', $password);
            $afternoon = $this->user('原田 ゆう', 'afternoon@example.com', $password);

            foreach ($staff->values() as $index => $user) {
                $this->pastShifts($user, $index, 9 * 60);
            }
            $this->pastShifts($night, 3, 22 * 60);
            $this->pastShifts($afternoon, 4, 13 * 60);

            $this->today($staff['working@example.com'], $staff['finished@example.com'], $afternoon);
            $this->corrections($staff['before@example.com'], $staff['finished@example.com'], $admin);
            $this->forgetClockOut($afternoon);
        });
    }

    private function user(string $name, string $email, string $password, Role $role = Role::Staff): User
    {
        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->forceFill(['role' => $role, 'email_verified_at' => $this->now])->save();

        return $user;
    }

    /** 先々月の1日から昨日まで、平日の勤務を作る。時刻は日付から決めるので毎回同じになる */
    private function pastShifts(User $user, int $seed, int $startMinute): void
    {
        $day = $this->now->startOfMonth()->subMonths(2);

        for (; $day->lessThan($this->now->startOfDay()); $day = $day->addDay()) {
            $vary = crc32($day->format('Ymd').$seed);

            if ($day->isWeekend() || $vary % 23 === 0) {
                continue;
            }
            $in = $day->addMinutes($startMinute - 8 + $vary % 14);
            $out = $in->addMinutes(9 * 60 + [0, 4, 12, 0, 35, 7, 95, 2][intdiv($vary, 14) % 8] + $vary % 9);

            if ($out->greaterThan($this->now)) {
                continue;
            }
            $attendance = $this->shift($user, $day, $in, $out);
            $lunch = $in->addMinutes(180 + $vary % 6);
            $attendance->breaks()->create(['start_at' => $lunch, 'end_at' => $lunch->addMinutes(60)]);

            if ($vary % 5 === 0) {
                $tea = $in->addMinutes(400 + $vary % 40);
                $attendance->breaks()->create(['start_at' => $tea, 'end_at' => $tea->addMinutes(15)]);
            }
        }
    }

    private function today(User $working, User $finished, User $afternoon): void
    {
        $today = $this->now->startOfDay();
        $notBefore = fn (CarbonImmutable $at) => $at->lessThan($today) ? $today : $at;

        $in = $notBefore($this->now->subMinutes(272));
        $attendance = $this->shift($working, $today, $in, null);

        if ($in->diffInMinutes($this->now) > 200) {
            $attendance->breaks()->create(['start_at' => $in->addMinutes(120), 'end_at' => $in->addMinutes(180)]);
        }

        $in = $notBefore($this->now->subMinutes(550));
        $out = $notBefore($this->now->subMinutes(10));
        $attendance = $this->shift($finished, $today, $in, $out);

        if ($in->diffInMinutes($out) > 240) {
            $attendance->breaks()->create(['start_at' => $in->addMinutes(180), 'end_at' => $in->addMinutes(240)]);
        }

        // 午後からの人は、13時を過ぎていれば勤務中
        if ($this->now->greaterThan($today->setTime(13, 0))) {
            $this->shift($afternoon, $today, $today->setTime(12, 57), null);
        }
    }

    private function corrections(User $waiting, User $approved, User $admin): void
    {
        $correction = app(AttendanceCorrection::class);
        $latest = fn (User $user) => $user->attendances()->with('breaks')->whereNotNull('clock_out_at')
            ->whereDate('work_date', '<', $this->now->toDateString())->latest('work_date')->first();

        $request = fn (Attendance $attendance, int $minutes, string $reason) => $correction->request($attendance, new ShiftTimes(
            $attendance->clock_in_at,
            $attendance->clock_out_at->addMinutes($minutes),
            $attendance->breaks->map(fn ($break) => ['start' => $break->start_at, 'end' => $break->end_at])->all(),
        ), $reason);

        $request($latest($waiting), 45, '退勤の打刻が早かったため');
        $correction->approve($request($latest($approved), 30, '片付けの時間を入れ忘れたため'), $admin);
    }

    private function forgetClockOut(User $user): void
    {
        $user->attendances()->whereDate('work_date', '<', $this->now->subDays(2)->toDateString())
            ->latest('work_date')->first()->update(['clock_out_at' => null]);
    }

    private function shift(User $user, CarbonImmutable $day, CarbonImmutable $in, ?CarbonImmutable $out): Attendance
    {
        return $user->attendances()->create([
            'work_date' => $day->toDateString(), 'clock_in_at' => $in, 'clock_out_at' => $out,
        ]);
    }
}
