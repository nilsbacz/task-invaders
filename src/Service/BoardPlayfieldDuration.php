<?php

declare(strict_types=1);

namespace App\Service;

final readonly class BoardPlayfieldDuration
{
    // The playfield uses fixed-duration months of 30 days.
    /** @var array<int, array{string, string}> */
    private const array UNITS = [
                                 2592000 => [
                                             'month',
                                             'mo',
                                            ],
                                 604800  => [
                                             'week',
                                             'w',
                                            ],
                                 86400   => [
                                             'day',
                                             'd',
                                            ],
                                 3600    => [
                                             'hour',
                                             'h',
                                            ],
                                 60      => [
                                             'minute',
                                             'm',
                                            ],
                                ];

    public function __construct(private int $seconds)
    {
    }

    public function format(bool $compact): string
    {
        if ($this->seconds === 0) {
            return $this->formatUnit(0, 'minute', 'm', $compact);
        }

        if ($this->seconds < 60) {
            return $this->formatUnit($this->seconds, 'second', 's', $compact);
        }

        $remaining = $this->seconds;
        $parts = [];
        foreach (self::UNITS as $unitSeconds => [$name, $abbreviation]) {
            $amount = intdiv($remaining, $unitSeconds);
            if ($amount > 0) {
                $parts[] = $this->formatUnit($amount, $name, $abbreviation, $compact);
                $remaining %= $unitSeconds;
            }
        }

        return implode(' ', $parts);
    }

    private function formatUnit(int $amount, string $unit, string $abbreviation, bool $compact): string
    {
        if ($compact) {
            return $amount . $abbreviation;
        }

        return sprintf('%d %s%s', $amount, $unit, $amount === 1 ? '' : 's');
    }
}
