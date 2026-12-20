import * as bootstrap from 'bootstrap';

export function initBoardPlayfield() {
    const playfield = document.querySelector('[data-board-playfield]');
    if (!(playfield instanceof HTMLElement)) {
        return;
    }

    const editToggles = document.querySelectorAll('[data-board-edit-toggle]');
    const initialEditMode = playfield.dataset.editModeInitial === '1';

    function setEditMode(isEditing) {
        playfield.classList.toggle('is-editing', isEditing);
        document.documentElement.classList.toggle('is-board-editing', isEditing);

        for (const editToggle of editToggles) {
            if (!(editToggle instanceof HTMLButtonElement)) {
                continue;
            }

            editToggle.setAttribute('aria-pressed', isEditing ? 'true' : 'false');
        }
    }

    for (const editToggle of editToggles) {
        if (!(editToggle instanceof HTMLButtonElement)) {
            continue;
        }

        editToggle.addEventListener('click', () => {
            setEditMode(!playfield.classList.contains('is-editing'));
        });
    }

    setEditMode(initialEditMode);

    for (const stackItem of playfield.querySelectorAll('.task-stack-item[data-bs-target]')) {
        if (!(stackItem instanceof HTMLButtonElement)) {
            continue;
        }

        stackItem.addEventListener('click', (event) => {
            event.preventDefault();

            const stackModalElement = stackItem.closest('.modal');
            const targetSelector = stackItem.dataset.bsTarget;
            if (!(stackModalElement instanceof HTMLElement) || targetSelector === undefined) {
                return;
            }

            const targetModalElement = document.querySelector(targetSelector);
            if (!(targetModalElement instanceof HTMLElement)) {
                return;
            }

            const stackModal = bootstrap.Modal.getOrCreateInstance(stackModalElement);
            const targetModal = bootstrap.Modal.getOrCreateInstance(targetModalElement);
            stackModalElement.addEventListener('hidden.bs.modal', () => targetModal.show(), { once: true });
            stackModal.hide();
        });
    }

    for (const modalElement of playfield.querySelectorAll(':scope > .modal')) {
        document.body.append(modalElement);
    }

    const initialModalId = playfield.dataset.openModal;
    if (initialModalId === undefined || initialModalId === '') {
        return;
    }

    const initialModalElement = document.getElementById(initialModalId);
    if (initialModalElement instanceof HTMLElement) {
        bootstrap.Modal.getOrCreateInstance(initialModalElement).show();
    }
}
