<?php

declare(strict_types=1);

namespace App\Service;

use App\Board\Domain\Board;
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

        return new Response(
            $this->twig->render(
                'boards/show.html.twig',
                [
                 'board'           => $board,
                 'playfield'       => $this->boardPlayfieldBuilder->build($board),
                 'initialEditMode' => $this->hasErrors($errors),
                 'initialModalId'  => $this->initialModalId($errors),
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
                ]
            ),
            $statusCode
        );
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
