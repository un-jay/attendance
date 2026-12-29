<?php

namespace Tests\Feature;

use App\Enums\WorkStatus;
use App\Models\Attendance;
use App\Models\User;
use App\Services\TimeClock;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PunchTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function punchAt(string $time, string $action, array $input = [])
    {
        $this->travelTo($time);

        return $this->from('/attendance')->post(route("punch.$action"), $input);
    }

    private function workStatus(): WorkStatus
    {
        return app(TimeClock::class)->status($this->user);
    }

    public function test_a_day_moves_through_every_status(): void
    {
        $this->travelTo('2026-12-01 08:59:00');
        $this->assertSame(WorkStatus::Off, $this->workStatus());

        $this->punchAt('2026-12-01 09:00:41', 'clock-in')->assertRedirect('/attendance');
        $this->assertSame(WorkStatus::Working, $this->workStatus());

        $this->punchAt('2026-12-01 12:00:00', 'break-start');
        $this->assertSame(WorkStatus::OnBreak, $this->workStatus());

        $this->punchAt('2026-12-01 13:00:00', 'break-end');
        $this->assertSame(WorkStatus::Working, $this->workStatus());

        $this->punchAt('2026-12-01 17:31:10', 'clock-out')->assertSessionHas('success', 'お疲れ様でした。');
        $this->assertSame(WorkStatus::Finished, $this->workStatus());

        $attendance = Attendance::with('breaks')->sole();
        $this->assertSame('2026-12-01 09:00:00', $attendance->clock_in_at->toDateTimeString());
        $this->assertSame(60, $attendance->breakMinutes());
        $this->assertSame(451, $attendance->workMinutes());
    }

    public function test_breaks_can_be_taken_many_times(): void
    {
        $this->punchAt('2026-12-01 09:00', 'clock-in');
        foreach (['10:00', '12:00', '15:00'] as $start) {
            $this->punchAt("2026-12-01 $start", 'break-start');
            $this->travel(10)->minutes();
            $this->post(route('punch.break-end'));
        }

        $this->assertSame(3, Attendance::sole()->breaks()->count());
        $this->assertSame(30, Attendance::with('breaks')->sole()->breakMinutes());
    }

    public function test_the_time_comes_from_the_server_and_not_from_the_form(): void
    {
        $this->punchAt('2026-12-01 09:30', 'clock-in', ['pushed_at' => '2026-12-01 08:00', 'status' => '勤務外']);

        $this->assertSame('09:30', Attendance::sole()->clock_in_at->format('H:i'));
    }

    public function test_clocking_in_twice_a_day_is_refused(): void
    {
        $this->punchAt('2026-12-01 09:00', 'clock-in');
        $this->punchAt('2026-12-01 09:01', 'clock-in')->assertSessionHas('error');
        $this->punchAt('2026-12-01 18:00', 'clock-out');
        $this->punchAt('2026-12-01 18:01', 'clock-in')->assertSessionHas('error');

        $this->assertSame(1, Attendance::count());
    }

    public function test_the_database_keeps_one_record_per_person_and_day(): void
    {
        Attendance::factory()->for($this->user)->on('2026-12-01', '09:00', '18:00')->create();

        $this->expectException(QueryException::class);
        Attendance::factory()->for($this->user)->on('2026-12-01', '10:00', '19:00')->create();
    }

    public function test_actions_that_do_not_fit_the_status_are_refused(): void
    {
        foreach (['break-start', 'break-end', 'clock-out'] as $action) {
            $this->punchAt('2026-12-01 09:00', $action)->assertSessionHas('error');
        }
        $this->punchAt('2026-12-01 09:00', 'clock-in');
        $this->punchAt('2026-12-01 12:00', 'break-start');
        $this->punchAt('2026-12-01 12:01', 'clock-out')->assertSessionHas('error');

        $this->assertNull(Attendance::sole()->clock_out_at);
    }

    public function test_a_shift_over_midnight_is_one_record_of_the_day_it_started(): void
    {
        $this->punchAt('2026-12-10 22:00', 'clock-in');
        $this->punchAt('2026-12-11 01:00', 'break-start');
        $this->punchAt('2026-12-11 01:30', 'break-end');
        $this->punchAt('2026-12-11 06:15', 'clock-out');

        $attendance = Attendance::with('breaks')->sole();
        $this->assertSame('2026-12-10', $attendance->work_date->toDateString());
        $this->assertTrue($attendance->endsNextDay());
        $this->assertSame(465, $attendance->workMinutes());

        // 同じ日の夜に、次の勤務を始められる
        $this->assertSame(WorkStatus::Off, $this->workStatus());
        $this->punchAt('2026-12-11 22:00', 'clock-in');
        $this->assertSame(2, Attendance::count());
    }

    public function test_a_forgotten_clock_out_does_not_block_the_next_day(): void
    {
        $this->punchAt('2026-12-01 09:00', 'clock-in');
        $this->travelTo('2026-12-02 08:55');
        $this->assertSame(WorkStatus::Off, $this->workStatus());
        $this->assertSame(1, Attendance::forgotten(now())->count());

        $this->punchAt('2026-12-02 08:56', 'clock-in')->assertSessionMissing('error');
        $this->assertSame(2, Attendance::count());
    }

    public function test_admins_and_guests_cannot_punch(): void
    {
        $this->actingAs(User::factory()->admin()->create())->post(route('punch.clock-in'))->assertForbidden();
        auth()->logout();
        $this->post(route('punch.clock-in'))->assertRedirect();
        $this->assertSame(0, Attendance::count());
    }
}
