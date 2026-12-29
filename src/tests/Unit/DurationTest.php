<?php

namespace Tests\Unit;

use App\Support\Duration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DurationTest extends TestCase
{
    #[DataProvider('durations')]
    public function test_minutes_are_never_rounded_up_to_the_next_hour(int $minutes, string $expected): void
    {
        $this->assertSame($expected, Duration::format($minutes));
    }

    public static function durations(): array
    {
        return [[0, '0:00'], [30, '0:30'], [31, '0:31'], [59, '0:59'], [60, '1:00'], [451, '7:31'], [6000, '100:00']];
    }
}
