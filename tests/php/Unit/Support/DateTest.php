<?php

declare(strict_types=1);

namespace CurtainCall\Tests\Unit\Support;

use CurtainCall\Support\Date;
use CurtainCall\Tests\Unit\TestCase;

final class DateTest extends TestCase
{
    public function testReformatConvertsValidDates(): void
    {
        $this->assertSame('2026-05-14', Date::reformat('05/14/2026', 'Y-m-d'));
        $this->assertSame('May 14, 2026', Date::reformat('2026-05-14', 'F j, Y'));
    }

    public function testReformatReturnsDefaultForEmptyOrInvalidDates(): void
    {
        $this->assertNull(Date::reformat(null));
        $this->assertNull(Date::reformat(''));
        $this->assertSame('TBD', Date::reformat('not-a-date', 'Y-m-d', 'TBD'));
    }

    public function testToCarbonParsesValidDateString(): void
    {
        $carbon = Date::toCarbon('2026-10-31');

        $this->assertNotNull($carbon);
        $this->assertSame('2026-10-31', $carbon->toDateString());
    }
}
