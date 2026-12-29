<?php

namespace Tests\Unit;

use App\Models\Attendance;
use App\Support\BandScale;
use Tests\TestCase;

class BandScaleTest extends TestCase
{
    private function shift(string $in, ?string $out): Attendance
    {
        return new Attendance(['work_date' => '2026-12-10', 'clock_in_at' => $in, 'clock_out_at' => $out]);
    }

    public function test_the_usual_scale_is_6_to_24(): void
    {
        $shift = $this->shift('2026-12-10 09:00', '2026-12-10 18:00');
        $scale = BandScale::covering([$shift, null]);

        $this->assertSame([6, 24], [$scale->from, $scale->to]);
        $this->assertSame(['left' => 16.667, 'width' => 50.0], $scale->segment($shift, $shift->clock_in_at, $shift->clock_out_at));
        $this->assertSame([6 => 0.0, 12 => 33.333, 18 => 66.667, 24 => 100.0], $scale->ticks());
    }

    public function test_it_widens_for_early_and_overnight_shifts(): void
    {
        $scale = BandScale::covering([$this->shift('2026-12-10 04:30', null), $this->shift('2026-12-10 22:00', '2026-12-11 06:15')]);

        $this->assertSame([4, 31], [$scale->from, $scale->to]);
    }
}
