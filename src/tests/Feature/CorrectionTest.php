<?php

namespace Tests\Feature;

use App\Enums\CorrectionStatus;
use App\Models\Attendance;
use App\Models\CorrectionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CorrectionTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private User $admin;

    private Attendance $attendance;

    protected function setUp(): void
    {
        parent::setUp();
        $this->staff = User::factory()->create();
        $this->admin = User::factory()->admin()->create();
        $this->attendance = Attendance::factory()->for($this->staff)->on('2026-12-01', '09:00', '18:00')
            ->withBreaks(['2026-12-01 12:00', '2026-12-01 13:00'])->create();
    }

    private function input(array $changes = []): array
    {
        return array_merge([
            'clock_in' => '09:30',
            'clock_out' => '19:00',
            'breaks' => [['start' => '12:15', 'end' => '13:15'], ['start' => '', 'end' => '']],
            'reason' => '電車の遅れのため',
        ], $changes);
    }

    private function submit(User $user, array $changes = [], ?Attendance $attendance = null)
    {
        return $this->actingAs($user)->patch(route('attendance.correct', $attendance ?? $this->attendance), $this->input($changes));
    }

    private function approve(User $user, CorrectionRequest $request)
    {
        return $this->actingAs($user)->patch(route('correction.approve', $request));
    }

    public function test_a_request_waits_for_approval_and_leaves_the_record_as_it_is(): void
    {
        $this->submit($this->staff)->assertSessionHasNoErrors();

        $request = CorrectionRequest::with('breaks')->sole();
        $this->assertTrue($request->isPending());
        $this->assertCount(1, $request->breaks);
        $this->assertSame('09:00', $this->attendance->fresh()->clock_in_at->format('H:i'));
    }

    public function test_approval_replaces_the_breaks_instead_of_adding_to_them(): void
    {
        $this->submit($this->staff);
        $this->approve($this->admin, CorrectionRequest::sole())->assertSessionHasNoErrors();

        $attendance = Attendance::with('breaks')->sole();
        $this->assertSame('09:30', $attendance->clock_in_at->format('H:i'));
        $this->assertSame('19:00', $attendance->clock_out_at->format('H:i'));
        $this->assertSame(['12:15'], $attendance->breaks->map(fn ($b) => $b->start_at->format('H:i'))->all());
        $this->assertSame(60, $attendance->breakMinutes());

        $request = CorrectionRequest::sole();
        $this->assertSame(CorrectionStatus::Approved, $request->status);
        $this->assertSame($this->admin->id, $request->approved_by);
    }

    public function test_the_admin_sees_each_break_beside_its_own_record(): void
    {
        $this->submit($this->staff, ['breaks' => [['start' => '12:00', 'end' => '13:00'], ['start' => '15:00', 'end' => '15:10']]]);
        $this->actingAs($this->admin)->get(route('corrections.show', CorrectionRequest::sole()))
            ->assertSeeInOrder(['休憩1', '12:00 〜 13:00', '今の記録: 12:00 〜 13:00', '休憩2', '15:00 〜 15:10', '今の記録: なし', '備考']);
        $this->approve($this->admin, CorrectionRequest::sole());

        $this->submit($this->staff, ['breaks' => [['start' => '12:00', 'end' => '13:00']]]);
        $this->actingAs($this->admin)->get(route('corrections.show', CorrectionRequest::latest('id')->first()))
            ->assertSeeInOrder(['休憩2', 'なし', '今の記録: 15:00 〜 15:10', '備考']);
    }

    public function test_a_second_request_is_refused_while_one_is_waiting(): void
    {
        $this->submit($this->staff);
        $this->submit($this->staff)->assertSessionHasErrors(['reason' => '承認待ちのため修正はできません。']);

        $this->assertSame(1, CorrectionRequest::count());
    }

    public function test_the_same_day_can_be_corrected_again_after_approval(): void
    {
        $this->submit($this->staff);
        $this->approve($this->admin, CorrectionRequest::sole());
        $this->submit($this->staff, ['clock_out' => '20:00'])->assertSessionHasNoErrors();

        $this->assertSame(2, CorrectionRequest::count());
    }

    public function test_a_request_cannot_be_approved_twice(): void
    {
        $this->submit($this->staff);
        $request = CorrectionRequest::sole();
        $this->approve($this->admin, $request);
        $this->submit($this->admin, ['clock_out' => '21:00']);
        $this->approve($this->admin, $request)->assertSessionHasErrors('status');

        $this->assertSame('21:00', $this->attendance->fresh()->clock_out_at->format('H:i'));
    }

    public function test_an_admin_changes_only_the_chosen_record(): void
    {
        // 勤怠の番号と申請の番号がずれている状態で確かめる
        $other = Attendance::factory()->for($this->staff)->on('2026-12-02', '09:00', '18:00')->create();
        $this->submit($this->staff, [], $other);
        $this->submit($this->admin)->assertSessionHasNoErrors();

        $this->assertSame('09:30', $this->attendance->fresh()->clock_in_at->format('H:i'));
        $this->assertSame('09:00', $other->fresh()->clock_in_at->format('H:i'));
        $this->assertTrue($other->pendingCorrection()->exists());
    }

    public function test_other_people_cannot_correct_or_approve(): void
    {
        $this->submit(User::factory()->create())->assertForbidden();
        $this->submit($this->staff);
        $this->approve($this->staff, CorrectionRequest::sole())->assertForbidden();

        $this->assertTrue(CorrectionRequest::sole()->isPending());
        $this->assertFalse(User::factory()->create()->can('view', $this->attendance));
        $this->assertTrue($this->staff->can('view', $this->attendance));
        $this->assertTrue($this->admin->can('view', $this->attendance));
    }

    #[DataProvider('invalidInputs')]
    public function test_wrong_times_are_explained(array $changes, string $field, string $message): void
    {
        $this->submit($this->staff, $changes)->assertSessionHasErrors([$field => $message]);
        $this->submit($this->admin, $changes)->assertSessionHasErrors([$field => $message]);
        $this->assertSame(0, CorrectionRequest::count());
    }

    public static function invalidInputs(): array
    {
        $clock = '出勤時間もしくは退勤時間が不適切な値です';
        $break = '休憩時間が勤務時間外です';

        return [
            '出勤が退勤より後' => [['clock_in' => '19:30'], 'clock_in', $clock],
            '出勤と退勤が同じ' => [['clock_in' => '19:00'], 'clock_in', $clock],
            '時刻でない値' => [['clock_out' => 'abc'], 'clock_out', $clock],
            '翌日でも24時間を超える' => [['clock_in' => '09:00', 'clock_out' => '10:00', 'ends_next_day' => '1'], 'clock_in', $clock],
            '休憩の開始が出勤より前' => [['breaks' => [['start' => '09:00', 'end' => '10:00']]], 'breaks.0.start', $break],
            '休憩の終了が退勤より後' => [['breaks' => [['start' => '18:30', 'end' => '19:30']]], 'breaks.0.start', $break],
            '休憩の片方だけ入力' => [['breaks' => [['start' => '12:00', 'end' => '']]], 'breaks.0.end', '休憩の開始と終了を入力してください'],
            '休憩どうしが重なる' => [['breaks' => [['start' => '12:00', 'end' => '13:00'], ['start' => '12:30', 'end' => '13:30']]], 'breaks.1.start', 'ほかの休憩と時間が重なっています'],
            '備考が空' => [['reason' => ''], 'reason', '備考を記入してください'],
        ];
    }

    public function test_a_shift_over_midnight_can_be_entered_with_the_next_day_choice(): void
    {
        $this->submit($this->admin, [
            'clock_in' => '22:00', 'clock_out' => '06:00', 'ends_next_day' => '1',
            'breaks' => [['start' => '23:50', 'end' => '00:20'], ['start' => '03:00', 'end' => '03:30']],
        ])->assertSessionHasNoErrors();

        $attendance = Attendance::with('breaks')->sole();
        $this->assertSame('2026-12-02 06:00', $attendance->clock_out_at->format('Y-m-d H:i'));
        $this->assertSame(60, $attendance->breakMinutes());
        $this->assertSame(420, $attendance->workMinutes());
    }
}
