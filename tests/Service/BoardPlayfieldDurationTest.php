<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\BoardPlayfieldDuration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(BoardPlayfieldDuration::class)]
final class BoardPlayfieldDurationTest extends TestCase
{
    #[Test]
    public function itFormatsLongDurationsInFullAndCompactForms(): void
    {
        $duration = new BoardPlayfieldDuration(54843 * 60);

        $readable = $duration->format(false);
        $compact = $duration->format(true);

        self::assertSame('1 month 1 week 1 day 2 hours 3 minutes', $readable);
        self::assertSame('1mo 1w 1d 2h 3m', $compact);
    }

    #[Test]
    public function itUsesSecondsForTheFinalMinuteAndMinutesForAZeroWindow(): void
    {
        $finalSeconds = new BoardPlayfieldDuration(2);
        $zero = new BoardPlayfieldDuration(0);

        $readable = $finalSeconds->format(false);
        $zeroWindow = $zero->format(true);

        self::assertSame('2 seconds', $readable);
        self::assertSame('0m', $zeroWindow);
    }
}
