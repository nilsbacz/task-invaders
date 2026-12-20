<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Board\Domain\Board;
use App\Board\Domain\BoardRow;
use App\Entity\Task;
use App\Enum\TaskRiskLevel;
use App\Service\BoardPlayfieldBuilder;
use App\Service\BoardPlayfieldData;
use App\Service\BoardPlayfieldDuration;
use App\Service\BoardPlayfieldLane;
use App\Service\BoardPlayfieldRiskState;
use App\Service\BoardPlayfieldTask;
use App\Service\BoardPlayfieldTaskGroup;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(BoardPlayfieldBuilder::class)]
#[UsesClass(Board::class)]
#[UsesClass(BoardRow::class)]
#[UsesClass(BoardPlayfieldData::class)]
#[UsesClass(BoardPlayfieldDuration::class)]
#[UsesClass(BoardPlayfieldLane::class)]
#[UsesClass(BoardPlayfieldRiskState::class)]
#[UsesClass(BoardPlayfieldTask::class)]
#[UsesClass(BoardPlayfieldTaskGroup::class)]
#[UsesClass(Task::class)]
#[UsesClass(TaskRiskLevel::class)]
final class BoardPlayfieldBuilderTest extends TestCase
{
    #[Test]
    public function itMovesTheLongestTaskDownAsItsRemainingTimeDecreases(): void
    {
        // Arrange
        $board = $this->createBoardWithTask(
            $this->createTask(7, 'Workout', TaskRiskLevel::YELLOW, '2026-08-14T12:00:00+00:00', 60)
        );
        $builder = new BoardPlayfieldBuilder();

        // Act
        $initial = $this->firstTask($builder->build($board, new DateTimeImmutable('2026-08-14T12:29:59+00:00')));
        $playfield = $builder->build($board, new DateTimeImmutable('2026-08-14T12:30:00+00:00'));
        $task = $this->firstTask($playfield);

        // Assert
        self::assertSame(50, $task->progressPercent);
        self::assertSame(49.0, $task->topPercent);
        self::assertGreaterThan($initial->topPercent, $task->topPercent);
        self::assertSame('30 minutes left', $task->timeLabel());
        self::assertSame(BoardPlayfieldRiskState::YELLOW, $task->riskState);
        self::assertFalse($playfield->hasFocusedTask());
    }

    #[Test]
    public function itPositionsTasksByRemainingTimeOnTheirOwnLaneScale(): void
    {
        // Arrange
        $spawnDate = '2026-08-14T12:00:00+00:00';
        $run = $this->createTask(7, 'Running', TaskRiskLevel::GREEN, $spawnDate, 48 * 60);
        $workout = $this->createTask(8, 'Workout', TaskRiskLevel::YELLOW, $spawnDate, 24 * 60);
        $otherTask = $this->createTask(9, 'Reading', TaskRiskLevel::GREEN, $spawnDate, 24 * 60);
        $board = $this->createBoardWithTask($workout, $run);
        $otherLane = (new BoardRow())->setTitle('Reading')->setRowNumber(2)->addTask($otherTask);
        $board->addBoardRow($otherLane);
        $builder = new BoardPlayfieldBuilder();

        // Act
        $playfield = $builder->build($board, new DateTimeImmutable('2026-08-14T12:30:00+00:00'));
        $sportsGroups = $playfield->lanes()[0]->taskGroups();
        $readingGroups = $playfield->lanes()[1]->taskGroups();

        // Assert
        self::assertCount(2, $sportsGroups);
        self::assertSame('Running', $sportsGroups[0]->tasks()[0]->title);
        self::assertEqualsWithDelta(8.85417, $sportsGroups[0]->topPercent, 0.00001);
        self::assertSame('Workout', $sportsGroups[1]->tasks()[0]->title);
        self::assertEqualsWithDelta(49.85417, $sportsGroups[1]->topPercent, 0.00001);
        self::assertEqualsWithDelta(9.70833, $readingGroups[0]->topPercent, 0.00001);
    }

    #[Test]
    public function itUsesUpcomingTasksAndExcludesCompletedOneTimeTasksFromTheScale(): void
    {
        // Arrange
        $workout = $this->createTask(7, 'Workout', TaskRiskLevel::YELLOW, '2026-08-14T12:00:00+00:00', 60);
        $upcoming = $this->createTask(8, 'Running', TaskRiskLevel::GREEN, '2026-08-14T13:00:00+00:00', 120);
        $completed = $this->createTask(9, 'Finished', TaskRiskLevel::GREEN, '2026-08-14T12:00:00+00:00', 240);
        $completed->complete(new DateTimeImmutable('2026-08-14T12:15:00+00:00'));
        $board = $this->createBoardWithTask($workout, $upcoming, $completed);
        $builder = new BoardPlayfieldBuilder();

        // Act
        $playfield = $builder->build($board, new DateTimeImmutable('2026-08-14T12:30:00+00:00'));
        $groups = $playfield->lanes()[0]->taskGroups();

        // Assert
        self::assertCount(1, $groups);
        self::assertCount(1, $groups[0]->tasks());
        self::assertSame(69.5, $groups[0]->topPercent);
    }

    #[Test]
    public function itExcludesTasksThatHaveNotSpawnedYet(): void
    {
        // Arrange
        $board = $this->createBoardWithTask(
            $this->createTask(7, 'Workout', TaskRiskLevel::GREEN, '2026-08-14T13:00:00+00:00', 60)
        );
        $builder = new BoardPlayfieldBuilder();

        // Act
        $playfield = $builder->build($board, new DateTimeImmutable('2026-08-14T12:30:00+00:00'));
        $lane = $playfield->lanes()[0];

        // Assert
        self::assertSame([], $lane->taskGroups());
    }

    #[Test]
    public function itRendersGreenTasksOnTheirCurrentVirtualCycleWithoutPersistingSpawnDate(): void
    {
        // Arrange
        $task = $this->createTask(7, 'Workout', TaskRiskLevel::GREEN, '2026-08-14T12:00:00+00:00', 60);
        $task->setSpawnsEvery(60);
        $board = $this->createBoardWithTask($task);
        $builder = new BoardPlayfieldBuilder();

        // Act
        $playfield = $builder->build($board, new DateTimeImmutable('2026-08-14T13:30:00+00:00'));
        $playfieldTask = $this->firstTask($playfield);

        // Assert
        self::assertSame(50, $playfieldTask->progressPercent);
        self::assertSame(49.0, $playfieldTask->topPercent);
        self::assertSame('30 minutes left', $playfieldTask->timeLabel());
        self::assertSame('2026-08-14T12:00:00+00:00', $task->getSpawnDate()->format(DATE_ATOM));
        self::assertFalse($playfield->hasFocusedTask());
    }

    #[Test]
    public function itExcludesGreenTasksBetweenBaseReachAndNextVirtualSpawn(): void
    {
        // Arrange
        $task = $this->createTask(7, 'Workout', TaskRiskLevel::GREEN, '2026-08-14T12:00:00+00:00', 30);
        $task->setSpawnsEvery(60);
        $board = $this->createBoardWithTask($task);
        $builder = new BoardPlayfieldBuilder();

        // Act
        $playfield = $builder->build($board, new DateTimeImmutable('2026-08-14T12:45:00+00:00'));
        $lane = $playfield->lanes()[0];

        // Assert
        self::assertSame([], $lane->taskGroups());
    }

    #[Test]
    public function itEscalatesYellowTasksAfterTenPercentExtraLifetimeAtTheBase(): void
    {
        // Arrange
        $board = $this->createBoardWithTask(
            $this->createTask(7, 'Workout', TaskRiskLevel::YELLOW, '2026-08-14T12:00:00+00:00', 100)
        );
        $builder = new BoardPlayfieldBuilder();

        // Act
        $playfield = $builder->build($board, new DateTimeImmutable('2026-08-14T13:51:00+00:00'));
        $task = $this->firstTask($playfield);

        // Assert
        self::assertSame(BoardPlayfieldRiskState::RED, $task->riskState);
        self::assertSame(90.0, $task->topPercent);
        self::assertTrue($task->blocksBoard);
        self::assertSame($task, $playfield->focusedTask);
    }

    #[Test]
    public function itSelectsEarliestBlockingTaskAndNewestTaskOnExactTie(): void
    {
        // Arrange
        $oldestBase = $this->createTask(3, 'Oldest', TaskRiskLevel::RED, '2026-08-14T11:00:00+00:00', 60);
        $sameBaseOlder = $this->createTask(7, 'Same older', TaskRiskLevel::RED, '2026-08-14T12:00:00+00:00', 60);
        $sameBaseNewer = $this->createTask(11, 'Same newer', TaskRiskLevel::RED, '2026-08-14T12:00:00+00:00', 60);
        $board = $this->createBoardWithTask($sameBaseOlder, $sameBaseNewer, $oldestBase);
        $builder = new BoardPlayfieldBuilder();

        // Act
        $playfield = $builder->build($board, new DateTimeImmutable('2026-08-14T14:00:00+00:00'));

        // Assert
        self::assertSame(3, $playfield->focusedTask?->id);

        // Arrange
        $tieBoard = $this->createBoardWithTask($sameBaseOlder, $sameBaseNewer);

        // Act
        $tiePlayfield = $builder->build($tieBoard, new DateTimeImmutable('2026-08-14T14:00:00+00:00'));

        // Assert
        self::assertSame(11, $tiePlayfield->focusedTask?->id);
    }

    #[Test]
    public function itHandlesZeroLifetimeTasksWithoutDivisionErrors(): void
    {
        // Arrange
        $board = $this->createBoardWithTask(
            $this->createTask(7, 'Immediate', TaskRiskLevel::RED, '2026-08-14T12:00:00+00:00', 0)
        );
        $builder = new BoardPlayfieldBuilder();

        // Act
        $playfield = $builder->build($board, new DateTimeImmutable('2026-08-14T12:00:00+00:00'));
        $task = $this->firstTask($playfield);

        // Assert
        self::assertSame(100, $task->progressPercent);
        self::assertSame(90.0, $task->topPercent);
        self::assertTrue($task->blocksBoard);
    }

    #[Test]
    public function itSpellsOutCountdownUnitsAndShowsWhenTheTaskIsOverdue(): void
    {
        $task = $this->createTask(7, 'Workout', TaskRiskLevel::RED, '2026-08-14T12:00:00+00:00', 54843);
        $board = $this->createBoardWithTask($task);
        $builder = new BoardPlayfieldBuilder();
        $baseDate = $task->getBaseDate();

        $atSpawn = $this->firstTask($builder->build($board, $task->getSpawnDate()));
        $justBeforeBase = $this->firstTask($builder->build($board, $baseDate->modify('-1 second')));
        $atBase = $this->firstTask($builder->build($board, $baseDate));
        $overdue = $this->firstTask($builder->build($board, $baseDate->modify('+2 minutes')));

        self::assertSame('1 month 1 week 1 day 2 hours 3 minutes left', $atSpawn->timeLabel());
        self::assertSame('1mo 1w 1d 2h 3m left', $atSpawn->timeLabel(true));
        self::assertSame('1 month 1 week 1 day 2 hours 3 minutes', $atSpawn->durationLabel());
        self::assertSame('1 second left', $justBeforeBase->timeLabel());
        self::assertSame('At base', $atBase->timeLabel());
        self::assertSame('2 minutes overdue', $overdue->timeLabel());
    }

    private function createBoardWithTask(Task ...$tasks): Board
    {
        $board = new Board();
        $board->setTitle('Test Board');
        $board->setIsTurretMode(false);

        $row = new BoardRow();
        $this->setId($row, 5);
        $row->setTitle('Sports');
        $row->setRowNumber(1);
        $board->addBoardRow($row);

        foreach ($tasks as $task) {
            $row->addTask($task);
        }

        return $board;
    }

    private function createTask(
        int $id,
        string $title,
        TaskRiskLevel $riskLevel,
        string $spawnDate,
        int $reachesBaseIn,
    ): Task {
        $task = new Task();
        $this->setId($task, $id);
        $task->setTitle($title);
        $task->setRiskLevel($riskLevel);
        $task->setSpawnDate(new DateTimeImmutable($spawnDate));
        $task->setRespawnsIn(10);
        $task->setSpawnsEvery(0);
        $task->setReachesBaseIn($reachesBaseIn);
        $task->setHasShield(false);
        $task->setRespawnImmediatelyAfterDeath(false);
        $task->setSpeedFactor(0);

        return $task;
    }

    private function firstTask(BoardPlayfieldData $playfield): BoardPlayfieldTask
    {
        return $playfield->lanes()[0]->taskGroups()[0]->tasks()[0];
    }

    private function setId(object $object, int $id): void
    {
        $reflection = new \ReflectionProperty($object, 'id');
        $reflection->setValue($object, $id);
    }
}
