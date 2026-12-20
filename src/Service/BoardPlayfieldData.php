<?php

declare(strict_types=1);

namespace App\Service;

use App\Board\Domain\Board;

final readonly class BoardPlayfieldData
{
    /**
     * @param list<BoardPlayfieldLane> $lanes
     */
    public function __construct(
        public Board $board,
        private array $lanes,
        public ?BoardPlayfieldTask $focusedTask,
    ) {
    }

    /**
     * @return list<BoardPlayfieldLane>
     */
    public function lanes(): array
    {
        return $this->lanes;
    }

    public function hasFocusedTask(): bool
    {
        return $this->focusedTask !== null;
    }
}
