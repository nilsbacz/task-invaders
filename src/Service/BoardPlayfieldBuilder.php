<?php

declare(strict_types=1);

namespace App\Service;

use App\Board\Domain\Board;
use App\Board\Domain\BoardRow;
use App\Entity\Task;
use App\Enum\TaskRiskLevel;

final readonly class BoardPlayfieldBuilder
{
    private const int BASELINE_TOP_PERCENT = 8;
    private const int BASELINE_BOTTOM_PERCENT = 90;
    private const int GROUP_DISTANCE_PERCENT = 8;
    private const int STACK_LIMIT = 3;

    public function build(Board $board, ?\DateTimeImmutable $now = null): BoardPlayfieldData
    {
        $now ??= new \DateTimeImmutable();

        $lanes = [];
        $blockingTasks = [];

        foreach ($board->getBoardRows() as $row) {
            $laneTasks = $this->buildLaneTasks($row, $now);
            foreach ($laneTasks as $task) {
                if ($task->blocksBoard) {
                    $blockingTasks[] = $task;
                }
            }

            $rowId = $row->getId();
            $lanes[] = new BoardPlayfieldLane(
                $row,
                $rowId ?? 0,
                $row->getTitle(),
                $row->getRowNumber(),
                $this->groupTasks($laneTasks),
            );
        }

        return new BoardPlayfieldData($board, $lanes, $this->selectFocusedTask($blockingTasks));
    }

    /**
     * @return list<BoardPlayfieldTask>
     */
    private function buildLaneTasks(BoardRow $row, \DateTimeImmutable $now): array
    {
        $activeTasks = $row->getActiveTasks();
        $laneLifetimeMinutes = 0;
        foreach ($activeTasks as $task) {
            $laneLifetimeMinutes = max($laneLifetimeMinutes, $task->getReachesBaseIn());
        }

        $laneLifetimeSeconds = $this->minutesToSeconds($laneLifetimeMinutes);
        $tasks = [];
        foreach ($activeTasks as $task) {
            $playfieldTask = $this->buildTask($task, $now, $laneLifetimeSeconds);
            if ($playfieldTask === null) {
                continue;
            }

            $tasks[] = $playfieldTask;
        }

        usort(
            $tasks,
            static function (BoardPlayfieldTask $left, BoardPlayfieldTask $right): int {
                return $left->topPercent <=> $right->topPercent;
            }
        );

        return $tasks;
    }

    private function buildTask(
        Task $task,
        \DateTimeImmutable $now,
        int $laneLifetimeSeconds,
    ): ?BoardPlayfieldTask {
        if ($now < $task->getSpawnDate()) {
            return null;
        }

        $taskId = $task->getId();
        if ($taskId === null) {
            return null;
        }

        $lifetimeSeconds = $this->minutesToSeconds($task->getReachesBaseIn());
        if ($task->getRiskLevel() === TaskRiskLevel::GREEN) {
            return $this->buildGreenTask($task, $taskId, $now, $lifetimeSeconds, $laneLifetimeSeconds);
        }

        return $this->buildPressureTask($task, $taskId, $now, $lifetimeSeconds, $laneLifetimeSeconds);
    }

    private function buildGreenTask(
        Task $task,
        int $taskId,
        \DateTimeImmutable $now,
        int $lifetimeSeconds,
        int $laneLifetimeSeconds,
    ): ?BoardPlayfieldTask {
        $spawnDate = $task->getSpawnDate();
        $elapsedSeconds = $this->secondsBetween($spawnDate, $now);
        $cycleSeconds = max($this->minutesToSeconds($task->getSpawnsEvery()), $lifetimeSeconds);
        if ($cycleSeconds > 0 && $lifetimeSeconds > 0 && $elapsedSeconds >= $lifetimeSeconds) {
            $cycleElapsedSeconds = $elapsedSeconds % $cycleSeconds;
            if ($cycleElapsedSeconds >= $lifetimeSeconds) {
                return null;
            }

            $spawnDate = $this->addSeconds($spawnDate, $elapsedSeconds - $cycleElapsedSeconds);
            $elapsedSeconds = $cycleElapsedSeconds;
        }

        $progressPercent = $this->progressPercent($elapsedSeconds, $lifetimeSeconds);
        $baseReachedAt = $this->addSeconds($spawnDate, max(0, $lifetimeSeconds));

        return new BoardPlayfieldTask(
            $task,
            $taskId,
            $task->getTitle(),
            $task->getRiskLevel(),
            BoardPlayfieldRiskState::GREEN,
            $task->hasShield(),
            $this->topPercent($this->secondsBetween($now, $baseReachedAt), $laneLifetimeSeconds),
            $progressPercent,
            $this->timeLabel($now, $baseReachedAt, false),
            $progressPercent >= 100 ? 'Cycle complete' : 'Moving',
            $progressPercent >= 100,
            false,
            $baseReachedAt,
        );
    }

    private function buildPressureTask(
        Task $task,
        int $taskId,
        \DateTimeImmutable $now,
        int $lifetimeSeconds,
        int $laneLifetimeSeconds,
    ): BoardPlayfieldTask {
        $spawnDate = $task->getSpawnDate();
        $elapsedSeconds = $this->secondsBetween($spawnDate, $now);
        $progressPercent = $this->progressPercent($elapsedSeconds, $lifetimeSeconds);
        $baseReachedAt = $this->addSeconds($spawnDate, max(0, $lifetimeSeconds));
        $isAtBase = $progressPercent >= 100;
        $isRedRisk = $task->getRiskLevel() === TaskRiskLevel::RED;
        $riskState = $isRedRisk ? BoardPlayfieldRiskState::RED : BoardPlayfieldRiskState::YELLOW;

        if (
            $task->getRiskLevel() === TaskRiskLevel::YELLOW
            && $this->yellowHasEscalated($elapsedSeconds, $lifetimeSeconds)
        ) {
            $riskState = BoardPlayfieldRiskState::RED;
        }

        $blocksBoard = $isAtBase && $riskState === BoardPlayfieldRiskState::RED;

        return new BoardPlayfieldTask(
            $task,
            $taskId,
            $task->getTitle(),
            $task->getRiskLevel(),
            $riskState,
            $task->hasShield(),
            $this->topPercent($this->secondsBetween($now, $baseReachedAt), $laneLifetimeSeconds),
            $progressPercent,
            $this->timeLabel($now, $baseReachedAt, $isAtBase),
            $this->statusLabel($riskState, $isAtBase, $blocksBoard),
            $isAtBase,
            $blocksBoard,
            $baseReachedAt,
        );
    }

    /**
     * @param list<BoardPlayfieldTask> $tasks
     *
     * @return list<BoardPlayfieldTaskGroup>
     */
    private function groupTasks(array $tasks): array
    {
        $groups = [];
        $currentTasks = [];
        $currentTop = null;

        foreach ($tasks as $task) {
            if (
                $currentTop !== null
                && abs($task->topPercent - $currentTop) > self::GROUP_DISTANCE_PERCENT
            ) {
                $groups[] = $this->createGroup($currentTasks);
                $currentTasks = [];
                $currentTop = null;
            }

            $currentTasks[] = $task;
            $currentTop ??= $task->topPercent;
        }

        if ($currentTasks !== []) {
            $groups[] = $this->createGroup($currentTasks);
        }

        return $groups;
    }

    /**
     * @param list<BoardPlayfieldTask> $tasks
     */
    private function createGroup(array $tasks): BoardPlayfieldTaskGroup
    {
        $topPercentTotal = 0;
        foreach ($tasks as $task) {
            $topPercentTotal += $task->topPercent;
        }

        return new BoardPlayfieldTaskGroup(
            $tasks,
            (int) round($topPercentTotal / max(1, count($tasks))),
            count($tasks) > self::STACK_LIMIT,
        );
    }

    /**
     * @param list<BoardPlayfieldTask> $tasks
     */
    private function selectFocusedTask(array $tasks): ?BoardPlayfieldTask
    {
        if ($tasks === []) {
            return null;
        }

        usort(
            $tasks,
            static function (BoardPlayfieldTask $left, BoardPlayfieldTask $right): int {
                $timeComparison = $left->baseReachedAt <=> $right->baseReachedAt;
                if ($timeComparison !== 0) {
                    return $timeComparison;
                }

                return $right->id <=> $left->id;
            }
        );

        return $tasks[0];
    }

    private function progressPercent(int $elapsedSeconds, int $lifetimeSeconds): int
    {
        if ($lifetimeSeconds <= 0) {
            return 100;
        }

        return max(0, min(100, (int) floor(($elapsedSeconds / $lifetimeSeconds) * 100)));
    }

    private function topPercent(int $remainingSeconds, int $laneLifetimeSeconds): int
    {
        if ($laneLifetimeSeconds === 0) {
            return self::BASELINE_BOTTOM_PERCENT;
        }

        $availableRange = self::BASELINE_BOTTOM_PERCENT - self::BASELINE_TOP_PERCENT;
        $remainingFraction = min(1.0, $remainingSeconds / $laneLifetimeSeconds);

        return self::BASELINE_TOP_PERCENT + (int) round($availableRange * (1 - $remainingFraction));
    }

    private function yellowHasEscalated(int $elapsedSeconds, int $lifetimeSeconds): bool
    {
        if ($lifetimeSeconds <= 0) {
            return true;
        }

        return $elapsedSeconds >= $lifetimeSeconds + (int) ceil($lifetimeSeconds * 0.1);
    }

    private function statusLabel(
        BoardPlayfieldRiskState $riskState,
        bool $isAtBase,
        bool $blocksBoard,
    ): string {
        if ($blocksBoard) {
            return 'Blocking';
        }

        if ($isAtBase) {
            return $riskState === BoardPlayfieldRiskState::YELLOW ? 'At base' : 'Cycle complete';
        }

        return 'Moving';
    }

    private function timeLabel(
        \DateTimeImmutable $now,
        \DateTimeImmutable $baseReachedAt,
        bool $isAtBase,
    ): string {
        if ($isAtBase) {
            return $this->formatDuration($this->secondsBetween($baseReachedAt, $now)) . ' overdue';
        }

        return $this->formatDuration($this->secondsBetween($now, $baseReachedAt)) . ' left';
    }

    private function formatDuration(int $seconds): string
    {
        $minutes = max(0, (int) ceil($seconds / 60));
        if ($minutes < 60) {
            return sprintf('%dm', $minutes);
        }

        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;
        if ($remainingMinutes === 0) {
            return sprintf('%dh', $hours);
        }

        return sprintf('%dh %dm', $hours, $remainingMinutes);
    }

    private function secondsBetween(\DateTimeImmutable $start, \DateTimeImmutable $end): int
    {
        return max(0, $end->getTimestamp() - $start->getTimestamp());
    }

    private function minutesToSeconds(int $minutes): int
    {
        return max(0, $minutes) * 60;
    }

    private function addSeconds(\DateTimeImmutable $dateTime, int $seconds): \DateTimeImmutable
    {
        return $dateTime->add(new \DateInterval(sprintf('PT%dS', max(0, $seconds))));
    }
}
