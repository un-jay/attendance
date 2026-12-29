<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use App\Services\MonthlyAttendance;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonthlyAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_totals_cover_only_that_person_and_month(): void
    {
        $user = User::factory()->create();
        $records = [['2026-11-30', '09:00', '18:00'], ['2026-12-01', '09:00', '18:31'], ['2026-12-31', '22:00', '翌05:00'], ['2027-01-01', '09:00', '18:00'], ['2026-12-28', '09:00', null]];
        foreach ($records as [$date, $in, $out]) {
            Attendance::factory()->for($user)->on($date, $in, $out)->create();
        }
        Attendance::factory()->on('2026-12-01', '09:00', '23:00')->create();
        Attendance::whereDate('work_date', '2026-12-01')->where('user_id', $user->id)->sole()
            ->breaks()->create(['start_at' => '2026-12-01 12:00', 'end_at' => '2026-12-01 13:00']);

        $month = MonthlyAttendance::for($user, CarbonImmutable::parse('2026-12-15'));

        $this->assertCount(31, $month->days());
        $this->assertSame(2, $month->workDays());
        $this->assertSame(511 + 420, $month->workMinutes());
        $this->assertSame(31, $month->overtimeMinutes());
        $this->assertNull($month->days()[1]['attendance']);
    }
}
