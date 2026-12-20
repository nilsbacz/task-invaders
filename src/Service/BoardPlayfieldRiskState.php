<?php

declare(strict_types=1);

namespace App\Service;

enum BoardPlayfieldRiskState: string
{
    case GREEN = 'green';
    case YELLOW = 'yellow';
    case RED = 'red';

    public function label(): string
    {
        return match ($this) {
            self::GREEN => 'Green',
            self::YELLOW => 'Yellow',
            self::RED => 'Red',
        };
    }
}
