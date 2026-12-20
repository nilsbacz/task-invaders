<?php

declare(strict_types=1);

namespace App\Service;

use App\Board\Domain\BoardRow;

final readonly class BoardPlayfieldLane
{
    /**
     * @param list<BoardPlayfieldTaskGroup> $taskGroups
     */
    public function __construct(
        public BoardRow $row,
        public int $id,
        public string $title,
        public int $rowNumber,
        private array $taskGroups,
    ) {
    }

    /**
     * @return list<BoardPlayfieldTaskGroup>
     */
    public function taskGroups(): array
    {
        return $this->taskGroups;
    }
}
