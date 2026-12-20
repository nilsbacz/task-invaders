<?php

declare(strict_types=1);

namespace App\Service;

final readonly class BoardPlayfieldTaskGroup
{
    /**
     * @param list<BoardPlayfieldTask> $tasks
     */
    public function __construct(
        private array $tasks,
        public float $topPercent,
        public bool $isStack,
    ) {
    }

    /**
     * @return list<BoardPlayfieldTask>
     */
    public function tasks(): array
    {
        return $this->tasks;
    }
}
