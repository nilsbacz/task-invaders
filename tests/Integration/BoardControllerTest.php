<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Board\Domain\BoardRow;
use App\Board\UI\Http\BoardController;
use App\Entity\Task;
use App\Enum\TaskRiskLevel;
use App\Service\BoardDetailPageRenderer;
use App\Service\BoardPlayfieldBuilder;
use App\Service\BoardPlayfieldData;
use App\Service\BoardPlayfieldDuration;
use App\Service\BoardPlayfieldLane;
use App\Service\BoardPlayfieldRiskState;
use App\Service\BoardPlayfieldTask;
use App\Service\BoardPlayfieldTaskGroup;
use App\Service\BoardRowFormFactory;
use App\Service\TaskFormFactory;
use App\Service\TaskShootFormFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

#[CoversClass(BoardController::class)]
#[UsesClass(BoardDetailPageRenderer::class)]
#[UsesClass(BoardPlayfieldBuilder::class)]
#[UsesClass(BoardPlayfieldData::class)]
#[UsesClass(BoardPlayfieldDuration::class)]
#[UsesClass(BoardPlayfieldLane::class)]
#[UsesClass(BoardPlayfieldRiskState::class)]
#[UsesClass(BoardPlayfieldTask::class)]
#[UsesClass(BoardPlayfieldTaskGroup::class)]
#[UsesClass(BoardRowFormFactory::class)]
#[UsesClass(TaskFormFactory::class)]
#[UsesClass(TaskShootFormFactory::class)]
final class BoardControllerTest extends AbstractDatabaseWebTestCase
{
    #[Test]
    public function itShowsBoardById(): void
    {
        // Arrange
        $board = $this->createBoard('Show Board', true);
        $boardId = $board->getId();
        self::assertNotNull($boardId);

        $boardRow = new BoardRow();
        $boardRow->setTitle('Sports');
        $boardRow->setRowNumber(1);
        $board->addBoardRow($boardRow);

        $task = new Task();
        $task->setTitle('Workout');
        $task->setRiskLevel(TaskRiskLevel::GREEN);
        $spawnDate = new \DateTimeImmutable('-15 minutes');
        $task->setSpawnDate($spawnDate);
        $task->setRespawnsIn(10);
        $task->setSpawnsEvery(20);
        $task->setReachesBaseIn(48 * 60);
        $boardRow->addTask($task);

        $run = new Task();
        $run->setTitle('Running');
        $run->setRiskLevel(TaskRiskLevel::YELLOW);
        $run->setSpawnDate($spawnDate);
        $run->setReachesBaseIn(24 * 60);
        $boardRow->addTask($run);

        $this->entityManager->flush();

        // Act
        $crawler = $this->client->request('GET', sprintf('/boards/%d', $boardId));

        // Assert
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Show Board');
        self::assertSelectorExists('[data-board-playfield]');
        self::assertSelectorTextContains('main', 'Sports');
        self::assertSelectorTextContains('main', 'Workout');
        $groups = $crawler->filter('[data-playfield-position]');
        self::assertCount(2, $groups);
        self::assertStringContainsString('Workout', $groups->eq(0)->text());
        self::assertStringContainsString('Running', $groups->eq(1)->text());
        self::assertSelectorTextContains('.task-invader .task-countdown__remaining', 'left');
        self::assertSelectorTextContains('.task-invader .task-countdown__duration', 'of 2d');
        self::assertSelectorTextContains('.task-detail-summary .task-countdown__duration', 'of 2 days');
        self::assertSelectorExists(sprintf('[data-live-url="/boards/%d/live"]', $boardId));
        self::assertSelectorExists('form[name="board_row_create"]');
        self::assertSelectorExists(sprintf('form[name="task_create_%d"]', $boardRow->getId()));
        self::assertSelectorExists(sprintf('form[name="task_%d"]', $task->getId()));
        self::assertSelectorExists(sprintf('form[name="task_delete_%d"]', $task->getId()));
        self::assertSelectorExists(sprintf('form[name="task_shoot_%d"]', $task->getId()));
    }

    #[Test]
    public function itReturnsLivePositionsAndReplacesTheLayoutWhenATaskReachesTheBase(): void
    {
        $board = $this->createBoard('Live Board', true);
        $lane = (new BoardRow())->setTitle('Sports')->setRowNumber(1);
        $board->addBoardRow($lane);
        $task = (new Task())
            ->setTitle('Workout')
            ->setRiskLevel(TaskRiskLevel::RED)
            ->setSpawnDate(new \DateTimeImmutable('-30 minutes'))
            ->setReachesBaseIn(60);
        $lane->addTask($task);
        $this->entityManager->flush();
        $url = sprintf('/boards/%d', $board->getId());
        $crawler = $this->client->request('GET', $url);
        $layout = $crawler->filter('[data-playfield-content]')->attr('data-layout');
        self::assertNotNull($layout);

        $this->client->request('GET', $url . '/live', ['layout' => $layout]);
        self::assertResponseIsSuccessful();
        $response = $this->client->getResponse()->getContent();
        self::assertIsString($response);
        self::assertStringContainsString('"positions":[', $response);
        self::assertStringContainsString('minutes left', $response);
        self::assertStringNotContainsString('"html"', $response);

        $task = $this->entityManager->find(Task::class, $task->getId());
        self::assertInstanceOf(Task::class, $task);
        $task->setSpawnDate(new \DateTimeImmutable('-2 hours'));
        $this->entityManager->flush();
        $this->client->request('GET', $url . '/live', ['layout' => $layout]);

        self::assertResponseIsSuccessful();
        $response = $this->client->getResponse()->getContent();
        self::assertIsString($response);
        self::assertStringContainsString('"html"', $response);
        self::assertStringContainsString('Base breach', $response);
        self::assertStringContainsString('overdue', $response);
    }

    #[Test]
    public function itReturnsNotFoundForMissingBoard(): void
    {
        // Arrange
        $this->client->catchExceptions(false);
        $this->expectException(NotFoundHttpException::class);

        // Act
        $this->client->request('GET', '/boards/99999');
    }
}
