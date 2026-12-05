<?php

declare(strict_types=1);

namespace CurtainCall\Tests\Unit\Support;

use CurtainCall\Support\Str;
use CurtainCall\Tests\Unit\TestCase;

final class StrTest extends TestCase
{
    public function testAlphabetHasTwentySixUppercaseLetters(): void
    {
        $alphabet = Str::alphabet();

        $this->assertCount(26, $alphabet);
        $this->assertSame('A', $alphabet[0]);
        $this->assertSame('Z', $alphabet[25]);
    }

    public function testFirstLetterSupportsCasing(): void
    {
        $this->assertSame('h', Str::firstLetter('hamlet'));
        $this->assertSame('H', Str::firstLetter('hamlet', 'upper'));
        $this->assertSame('h', Str::firstLetter('Hamlet', 'lower'));
    }

    public function testStripExtraSpacesCollapsesWhitespace(): void
    {
        $this->assertSame('A Midsummer Night', Str::stripExtraSpaces("A   Midsummer\t\tNight"));
    }

    public function testStripHttpRemovesScheme(): void
    {
        $this->assertSame('example.com/tickets', Str::stripHttp('https://example.com/tickets'));
        $this->assertSame('example.com/tickets', Str::stripHttp('http://example.com/tickets'));
        $this->assertSame('example.com/tickets', Str::stripHttp('example.com/tickets'));
    }

    public function testTitleCapitalizesWords(): void
    {
        $this->assertSame('Little Shop Of Horrors', Str::title('little shop of horrors'));
    }
}
