<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\CorrectionRequest;
use App\Models\User;
use App\Services\AttendanceCorrection;
use App\Support\ShiftTimes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-29 14:32:00');
        $this->staff = User::factory()->create(['name' => '青木 みのり']);
        $this->admin = User::factory()->admin()->create();
    }

    private function shift(string $date, string $in, ?string $out, array ...$breaks): Attendance
    {
        return Attendance::factory()->for($this->staff)->on($date, $in, $out)->withBreaks(...$breaks)->create();
    }

    private function correct(Attendance $attendance, string $reason): CorrectionRequest
    {
        $day = $attendance->work_date;

        return app(AttendanceCorrection::class)->request($attendance, new ShiftTimes($day->setTime(9, 5), $day->setTime(19, 5)), $reason);
    }

    public function test_the_punch_page_shows_the_time_and_the_buttons_for_the_status(): void
    {
        $this->actingAs($this->staff);
        $this->get('/attendance')->assertSee('2026年12月29日(火)')->assertSee('14:32')->assertSee('勤務外')
            ->assertSee(route('punch.clock-in'))->assertDontSee(route('punch.clock-out'));

        $attendance = $this->shift('2026-12-29', '08:58', null, ['2026-12-29 12:01', '2026-12-29 13:01']);
        $this->get('/attendance')->assertSee('出勤中')->assertSee('4:34')
            ->assertSee(route('punch.clock-out'))->assertSee(route('punch.break-start'))->assertDontSee(route('punch.clock-in'));

        $attendance->breaks()->create(['start_at' => '2026-12-29 14:02']);
        $this->get('/attendance')->assertSee('休憩中')->assertSee('4:04')
            ->assertSee(route('punch.break-end'))->assertDontSee(route('punch.clock-out'));

        $attendance->breaks()->whereNull('end_at')->update(['end_at' => '2026-12-29 14:12']);
        $attendance->update(['clock_out_at' => '2026-12-29 14:30']);
        $this->get('/attendance')->assertSee('退勤済')->assertSee('お疲れ様でした。')->assertDontSee('<button class="button', false);
    }

    public function test_the_monthly_list_shows_every_record_and_moves_between_months(): void
    {
        $record = $this->shift('2026-12-01', '09:00', '18:31', ['2026-12-01 12:00', '2026-12-01 13:00']);
        $this->shift('2026-12-10', '14:00', '翌01:10');
        $this->shift('2026-11-02', '08:07', '17:07');

        $this->actingAs($this->staff)->get('/attendance/list')->assertOk()->assertSee('2026年12月')
            ->assertSeeInOrder(['09:00', '18:31', '1:00', '8:31', '14:00', '翌01:10', '11:10'])
            ->assertSee(route('attendance.show', $record))->assertSee('month=2026-11')->assertSee('month=2027-01')
            ->assertDontSee('08:07');
        $this->get('/attendance/list?month=2026-11')->assertSee('2026年11月')->assertSee('08:07');

        foreach (['month=2026-13', 'month=abc', 'month[]=1', 'month='] as $query) {
            $this->get("/attendance/list?$query")->assertOk()->assertSee('2026年12月');
        }
    }

    public function test_the_detail_page_has_one_extra_row_for_a_break(): void
    {
        $record = $this->shift('2026-12-01', '09:00', '18:00', ['2026-12-01 12:00', '2026-12-01 13:00'], ['2026-12-01 15:00', '2026-12-01 15:10']);

        $this->actingAs($this->staff)->get(route('attendance.show', $record))->assertOk()
            ->assertSeeInOrder(['青木 みのり', '2026年12月1日(火)', 'value="09:00"', 'value="18:00"', 'value="12:00"', 'value="13:00"', 'value="15:00"', 'value="15:10"'], false)
            ->assertSee('休憩3')->assertDontSee('休憩4')->assertDontSee('name="work_date"', false);
    }

    public function test_what_was_typed_and_the_errors_stay_on_the_page(): void
    {
        $record = $this->shift('2026-12-01', '09:00', '18:00');
        $url = route('attendance.show', $record);

        $this->actingAs($this->staff)->followingRedirects()->from($url)->patch($url, [
            'clock_in' => '09:00', 'clock_out' => '18:00', 'reason' => '',
            'breaks' => [['start' => '', 'end' => ''], ['start' => '18:10', 'end' => '18:20']],
        ])->assertSee('value="18:10"', false)->assertSee('休憩時間が勤務時間外です')->assertSee('備考を記入してください');
    }

    public function test_other_peoples_records_are_closed(): void
    {
        $record = $this->shift('2026-12-01', '09:00', '18:00');
        $this->actingAs(User::factory()->create())->get(route('attendance.show', $record))->assertForbidden();

        foreach (['/admin/attendance/list', '/admin/attendance/forgotten', '/admin/staff/list', "/admin/attendance/staff/{$this->staff->id}", "/admin/attendance/staff/{$this->staff->id}/csv", '/stamp_correction_request/approve/'.$this->correct($record, '遅れ')->id] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->actingAs($this->admin)->get('/attendance')->assertForbidden();
    }

    public function test_requests_move_from_waiting_to_approved(): void
    {
        $record = $this->shift('2026-12-01', '09:00', '18:00');
        $request = $this->correct($record, '電車の遅れのため');
        $foreign = Attendance::factory()->on('2026-12-02', '09:00', '18:00')->create();
        $this->correct($foreign, 'ほかの人の申請');

        $this->actingAs($this->staff)->get('/stamp_correction_request/list')
            ->assertSee('電車の遅れのため')->assertSee('2026/12/01')->assertSee(route('attendance.show', $record))->assertDontSee('ほかの人の申請');
        $this->get(route('attendance.show', $record))->assertSee('承認待ちのため修正はできません。')->assertSee('19:05')->assertDontSee('name="reason"', false);

        $this->actingAs($this->admin)->get('/stamp_correction_request/list')->assertSee('電車の遅れのため')->assertSee('ほかの人の申請');
        $this->get(route('corrections.show', $request))->assertSeeInOrder(['青木 みのり', '09:05 〜 19:05', '今の記録: 09:00 〜 18:00', '電車の遅れのため', '承認']);
        $this->followingRedirects()->from(route('corrections.show', $request))->patch(route('correction.approve', $request))->assertSee('承認済み');

        $this->get('/stamp_correction_request/list')->assertDontSee('電車の遅れのため');
        $this->get('/stamp_correction_request/list?status=approved')->assertSee('電車の遅れのため');
        $this->actingAs($this->staff)->get('/stamp_correction_request/list?status=approved')->assertSee('電車の遅れのため');
        $this->get('/attendance/list')->assertSee('19:05');
    }

    public function test_admins_see_one_day_of_everyone(): void
    {
        $this->shift('2026-12-29', '08:58', null);
        $this->shift('2026-12-28', '09:11', '18:00');
        Attendance::factory()->for(User::factory()->create(['name' => '水野 そうた']))->on('2026-12-29', '10:07', '14:20')->create();

        $this->actingAs($this->admin)->get('/admin/attendance/list')->assertSee('2026年12月29日(火)')
            ->assertSeeInOrder(['青木 みのり', '08:58', '水野 そうた', '10:07', '14:20'])->assertDontSee('09:11');
        $this->get('/admin/attendance/list?date=2026-12-28')->assertSee('09:11')->assertSee('date=2026-12-27')->assertSee('date=2026-12-29');
        $this->get('/admin/attendance/list?date=2026-02-30')->assertSee('2026年12月29日(火)');
        $this->get('/admin/attendance/list?date=2020-01-01')->assertSee('この日の勤怠はありません');
    }

    public function test_admins_see_the_staff_and_their_months(): void
    {
        $this->shift('2026-12-01', '09:00', '18:00');
        $this->actingAs($this->admin)->get('/admin/staff/list')->assertSee('青木 みのり')->assertSee($this->staff->email)->assertDontSee($this->admin->email);
        $this->get(route('admin.staff.show', $this->staff))->assertSee('青木 みのりさんの勤怠')->assertSee('09:00')->assertSee('CSV出力');
        $this->get(route('admin.staff.show', $this->admin))->assertNotFound();
    }

    public function test_the_csv_opens_in_excel_and_holds_the_chosen_month(): void
    {
        $this->shift('2026-11-10', '14:00', '翌01:10', ['2026-11-10 18:00', '2026-11-10 19:00']);
        $this->shift('2026-12-01', '09:00', '18:00');

        $response = $this->actingAs($this->admin)->get(route('admin.staff.csv', [$this->staff, 'month' => '2026-11']))->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF日付,曜日,出勤,退勤,休憩,合計,残業\r\n", $csv);
        $this->assertStringContainsString("2026/11/10,火,14:00,翌01:10,1:00,10:10,2:10\r\n", $csv);
        $this->assertStringContainsString("2026/11/11,水,,,,,\r\n", $csv);
        $this->assertStringContainsString("合計,,,,,10:10,2:10\r\n", $csv);
        $this->assertStringNotContainsString('2026/12', $csv);
        $this->assertStringContainsString(rawurlencode('勤怠_青木みのり_202611.csv'), $response->headers->get('Content-Disposition'));
    }

    public function test_a_name_with_symbols_does_not_break_the_csv(): void
    {
        $user = User::factory()->create(['name' => 'A/B\\C%"D']);
        $this->actingAs($this->admin)->get(route('admin.staff.csv', $user))->assertOk();
    }

    public function test_forgotten_clock_outs_are_shown_to_both(): void
    {
        $record = $this->shift('2026-12-25', '09:00', null);
        $this->shift('2026-12-29', '09:00', null);

        $this->actingAs($this->admin)->get('/admin/attendance/list')->assertSee('退勤の押し忘れが1件');
        $this->get('/admin/attendance/forgotten')->assertSee('2026/12/25')->assertDontSee('2026/12/29');
        $this->actingAs($this->staff)->get('/attendance')->assertSee('12月25日(金)')->assertSee(route('attendance.show', $record));
        $this->get(route('attendance.show', $record))->assertOk();
    }

    public function test_admins_can_move_a_record_to_another_day(): void
    {
        $record = $this->shift('2026-12-01', '09:00', '18:00');
        $this->shift('2026-12-02', '09:00', '18:00');
        $input = ['clock_in' => '09:00', 'clock_out' => '18:00', 'reason' => '日付の誤り'];
        $url = route('attendance.correct', $record);

        $this->actingAs($this->staff)->patch($url, [...$input, 'work_date' => '2026-12-03'])->assertSessionHasErrors('work_date');
        $this->actingAs($this->admin)->patch($url, [...$input, 'work_date' => '2026-12-02'])->assertSessionHasErrors(['work_date' => 'この日付の勤怠はすでにあります']);
        $this->patch($url, [...$input, 'work_date' => '2027-01-02'])->assertSessionHasErrors('work_date');
        $this->patch($url, [...$input, 'work_date' => '2026-12-01'])->assertSessionHasNoErrors();
        $this->patch($url, [...$input, 'work_date' => '2026-12-03'])->assertSessionHasNoErrors();

        $record->refresh();
        $this->assertSame('2026-12-03', $record->work_date->toDateString());
        $this->assertSame('2026-12-03 09:00', $record->clock_in_at->format('Y-m-d H:i'));
    }

    public function test_text_from_users_is_escaped(): void
    {
        $this->staff->update(['name' => '<script>alert(1)</script>']);
        $this->correct($this->shift('2026-12-01', '09:00', '18:00'), '<img src=x onerror=alert(2)>');

        $this->actingAs($this->admin)->get('/stamp_correction_request/list')->assertDontSee('<script>alert(1)', false)->assertDontSee('<img src=x', false);
    }
}
