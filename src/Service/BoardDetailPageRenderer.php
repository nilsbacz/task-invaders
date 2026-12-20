<?php

declare(strict_types=1);

namespace App\Service;

use App\Board\Domain\Board;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

final readonly class BoardDetailPageRenderer
{
    public function __construct(
        private Environment $twig,
        private BoardPlayfieldBuilder $boardPlayfieldBuilder,
        private BoardRowFormFactory $boardRowFormFactory,
        private TaskFormFactory $taskFormFactory,
        private TaskShootFormFactory $taskShootFormFactory,
    ) {
    }

    public function render(
        Board $board,
        ?BoardDetailFormErrors $errors = null,
        int $statusCode = Response::HTTP_OK
    ): Response {
        $errors ??= BoardDetailFormErrors::none();
        $playfield = $this->boardPlayfieldBuilder->build($board);
        $liveState = $this->liveState($playfield);

        $parameters = [
                       'initialEditMode' => $this->hasErrors($errors),
                       'initialModalId'  => $this->initialModalId($errors),
                       'liveLayout'      => $liveState['layout'],
                       ...$this->templateData($playfield, $errors),
                      ];

        return new Response($this->twig->render('boards/show.html.twig', $parameters), $statusCode);
    }

    public function renderLive(Board $board, string $previousLayout): JsonResponse
    {
        $playfield = $this->boardPlayfieldBuilder->build($board);
        $liveState = $this->liveState($playfield);
        if ($liveState['layout'] !== $previousLayout) {
            $liveState['html'] = $this->twig->render(
                'boards/_playfield.html.twig',
                $this->templateData($playfield, BoardDetailFormErrors::none())
            );
        }

        return new JsonResponse($liveState, headers: ['Cache-Control' => 'private, no-store']);
    }

    /**
     * @return array{
     *     layout: string,
     *     positions: list<float>,
     *     times: array<int, array{compact: string, readable: string}>,
     *     html?: string
     * }
     */
    private function liveState(BoardPlayfieldData $playfield): array
    {
        $layout = [$playfield->focusedTask?->id];
        $positions = [];
        $times = [];

        foreach ($playfield->lanes() as $lane) {
            $groups = [];
            foreach ($lane->taskGroups() as $group) {
                if (!$playfield->hasFocusedTask()) {
                    $positions[] = $group->topPercent;
                }

                $tiles = [];
                foreach ($group->tasks() as $tile) {
                    $times[$tile->id] = [
                                         'compact'  => $tile->timeLabel(true),
                                         'readable' => $tile->timeLabel(),
                                        ];
                    $tiles[] = [
                                $tile->id,
                                $tile->title,
                                $tile->riskState->value,
                                $tile->hasShield,
                                $tile->isAtBase,
                                $tile->task->getReachesBaseIn(),
                                $tile->baseReachedAt->getTimestamp(),
                               ];
                }

                $groups[] = $tiles;
            }

            $layout[] = [
                         $lane->id,
                         $lane->title,
                         $lane->rowNumber,
                         $groups,
                        ];
        }

        return [
                'layout'    => hash('sha256', serialize($layout)),
                'positions' => $positions,
                'times'     => $times,
               ];
    }

    /**
     * @return array<string, mixed>
     */
    private function templateData(BoardPlayfieldData $playfield, BoardDetailFormErrors $errors): array
    {
        $board = $playfield->board;

        return [
                'board'           => $board,
                'playfield'       => $playfield,
                'rowCreateForm'   => ($errors->rowCreateForm ?? $this->boardRowFormFactory->buildCreateForm($board))
                    ->createView(),
                'rowDeleteForms'  => $this->boardRowFormFactory->buildDeleteFormViews($board),
                'rowUpdateForms'  => $this->boardRowFormFactory->buildUpdateFormViews(
                    $board,
                    $errors->rowUpdateId,
                    $errors->rowUpdateForm
                ),
                'shootForms'      => $this->taskShootFormFactory->buildShootFormViews(
                    $board,
                    $errors->taskShootId,
                    $errors->taskShootForm
                ),
                'taskCreateForms' => $this->taskFormFactory->buildCreateFormViews(
                    $board,
                    $errors->taskCreateRowId,
                    $errors->taskCreateForm
                ),
                'taskDeleteForms' => $this->taskFormFactory->buildDeleteFormViews($board),
                'taskUpdateForms' => $this->taskFormFactory->buildUpdateFormViews(
                    $board,
                    $errors->taskUpdateId,
                    $errors->taskUpdateForm
                ),
               ];
    }

    private function hasErrors(BoardDetailFormErrors $errors): bool
    {
        return $errors->rowCreateForm !== null
            || $errors->rowUpdateForm !== null
            || $errors->taskCreateForm !== null
            || $errors->taskUpdateForm !== null
            || $errors->taskShootForm !== null;
    }

    private function initialModalId(BoardDetailFormErrors $errors): ?string
    {
        if ($errors->rowCreateForm !== null) {
            return 'lane-create-modal';
        }

        if ($errors->rowUpdateId !== null) {
            return 'lane-edit-' . $errors->rowUpdateId;
        }

        if ($errors->taskCreateRowId !== null) {
            return 'task-create-' . $errors->taskCreateRowId;
        }

        if ($errors->taskUpdateId !== null) {
            return 'task-detail-' . $errors->taskUpdateId;
        }

        if ($errors->taskShootId !== null) {
            return 'task-detail-' . $errors->taskShootId;
        }

        return null;
    }
}
