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
        public float $topPercent,
        public int $progressPercent,
        private int $secondsToBase,
        public string $statusLabel,
        public bool $isAtBase,
        public bool $blocksBoard,
        public \DateTimeImmutable $baseReachedAt,
    ) {
    }

    public function timeLabel(bool $compact = false): string
    {
        if ($this->secondsToBase === 0) {
            return 'At base';
        }

        $duration = new BoardPlayfieldDuration(abs($this->secondsToBase));
        $suffix = $this->secondsToBase < 0 ? ' overdue' : ' left';

        return $duration->format($compact) . $suffix;
    }

    public function durationLabel(bool $compact = false): string
    {
        return (new BoardPlayfieldDuration(max(0, $this->task->getReachesBaseIn()) * 60))->format($compact);
    }
}
