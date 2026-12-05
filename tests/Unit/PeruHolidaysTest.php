<?php

namespace Tests\Unit;

use App\Support\PeruHolidays;
use Tests\TestCase;

class PeruHolidaysTest extends TestCase
{
    public function test_easter_sunday_is_computed_correctly(): void
    {
        $this->assertSame('2025-04-20', PeruHolidays::easterSunday(2025)->toDateString());
        $this->assertSame('2026-04-05', PeruHolidays::easterSunday(2026)->toDateString());
        $this->assertSame('2027-03-28', PeruHolidays::easterSunday(2027)->toDateString());
    }

    public function test_holy_week_and_fixed_holidays_are_included(): void
    {
        $holidays = PeruHolidays::forYear(2026);

        $this->assertSame('Jueves Santo', $holidays['2026-04-02']);
        $this->assertSame('Viernes Santo', $holidays['2026-04-03']);
        $this->assertSame('Fiestas Patrias', $holidays['2026-07-28']);
        $this->assertSame('Navidad', $holidays['2026-12-25']);
        $this->assertSame(array_keys($holidays), collect(array_keys($holidays))->sort()->values()->all());
    }
}
