<?php

namespace Tests\Feature;

use App\Enums\WorkStatus;
use App\Models\Attendance;
use App\Models\CorrectionRequest;
use App\Models\User;
use App\Services\TimeClock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('moments')]
    public function test_the_sample_data_fits_any_time_of_day(string $now): void
    {
        $this->travelTo($now);
        $this->seed();
        $first = Attendance::count();
        $this->seed();

        $this->assertSame($first, Attendance::count());
        $this->assertSame(0, Attendance::where('clock_in_at', '>', now())->orWhere('clock_out_at', '>', now())->count());
        $this->assertSame(1, CorrectionRequest::where('status', 'pending')->count());
        $this->assertSame(1, CorrectionRequest::where('status', 'approved')->count());
        $this->assertSame(1, Attendance::forgotten(now())->count());

        $status = fn (string $email) => app(TimeClock::class)->status(User::where('email', $email)->sole());
        $this->assertSame(WorkStatus::Off, $status('before@example.com'));
        $this->assertSame(WorkStatus::Finished, $status('finished@example.com'));
        $this->assertContains($status('working@example.com'), [WorkStatus::Working]);
    }

    public static function moments(): array
    {
        return [['2026-12-29 14:32'], ['2027-01-01 00:00'], ['2027-01-04 00:03'], ['2027-03-01 23:59'], ['2027-05-31 04:10']];
    }
}
