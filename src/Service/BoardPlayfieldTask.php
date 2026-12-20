<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Task;
use App\Enum\TaskRiskLevel;

final readonly class BoardPlayfieldTask
{
    public function __construct(
        public Task $task,
        public int $id,
        public string $title,
        public TaskRiskLevel $riskLevel,
        public BoardPlayfieldRiskState $riskState,
        public bool $hasShield,
        public int $topPercent,
        public int $progressPercent,
        public string $timeLabel,
        public string $statusLabel,
        public bool $isAtBase,
        public bool $blocksBoard,
        public \DateTimeImmutable $baseReachedAt,
    ) {
    }
}
