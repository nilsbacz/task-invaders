import { startPlayfieldUpdates } from './live-updates.js';
import { createPlayfieldModals } from './playfield-modals.js';
import { playfieldGroupAt, updateTaskMotion } from './task-motion.js';

export function initBoardPlayfield(buttonHover) {
    const playfield = document.querySelector('[data-board-playfield]');
    if (!(playfield instanceof HTMLElement)) {
        return;
    }

    const content = playfield.querySelector('[data-playfield-content]');
    const liveUrl = playfield.dataset.liveUrl;
    if (!(content instanceof HTMLElement) || liveUrl === undefined) {
        return;
    }

    const editToggles = document.querySelectorAll('button[data-board-edit-toggle]');
    const modals = createPlayfieldModals(content, renderLatestSnapshot);
    modals.mount();
    let isEditing = false;
    let hoveredGroup = null;
    let latestSnapshot = null;

    function replaceContent(html, layout) {
        const activeElement = document.activeElement;
        const activeTarget = content.contains(activeElement) ? activeElement.getAttribute('data-bs-target') : null;

        for (const container of [content, ...modals.elements]) {
            buttonHover.unobserve(container);
        }

        modals.unmount();
        content.innerHTML = html;
        content.dataset.layout = layout;
        modals.mount();

        for (const container of [content, ...modals.elements]) {
            buttonHover.observe(container);
        }

        if (activeTarget !== null) {
            const replacement = Array.from(content.querySelectorAll('button[data-bs-target]'))
                .find((button) => button.dataset.bsTarget === activeTarget);
            replacement?.focus({ preventScroll: true });
        }
    }

    function renderLatestSnapshot() {
        const pauseAll = isEditing || modals.isOpen;
        if (latestSnapshot?.html !== undefined && !pauseAll && hoveredGroup === null) {
            if (latestSnapshot.layout !== content.dataset.layout) {
                replaceContent(latestSnapshot.html, latestSnapshot.layout);
            }
            delete latestSnapshot.html;
        }

        const positions = latestSnapshot?.layout === content.dataset.layout ? latestSnapshot.positions : undefined;
        updateTaskMotion(content, positions, pauseAll, hoveredGroup);
    }

    function receiveSnapshot(snapshot) {
        if (snapshot.html === undefined && snapshot.layout === latestSnapshot?.layout) {
            snapshot.html = latestSnapshot.html;
        }

        latestSnapshot = snapshot;
        renderLatestSnapshot();

        for (const container of [content, ...modals.elements]) {
            for (const label of container.querySelectorAll('[data-playfield-time]')) {
                const time = snapshot.times[label.dataset.playfieldTime]?.[label.dataset.timeFormat];
                if (time !== undefined && time !== label.textContent) {
                    label.textContent = time;
                }
            }
        }
    }

    function setEditMode(enabled) {
        isEditing = enabled;
        playfield.classList.toggle('is-editing', enabled);
        document.documentElement.classList.toggle('is-board-editing', enabled);

        for (const toggle of editToggles) {
            toggle.setAttribute('aria-pressed', String(enabled));
        }

        renderLatestSnapshot();
    }

    function setHoveredGroup(target) {
        const nextGroup = playfieldGroupAt(target, content);
        if (nextGroup !== hoveredGroup) {
            hoveredGroup = nextGroup;
            renderLatestSnapshot();
        }
    }

    content.addEventListener('pointerover', (event) => {
        if (event.pointerType !== 'touch') {
            setHoveredGroup(event.target);
        }
    });
    content.addEventListener('pointerout', (event) => {
        if (event.pointerType !== 'touch') {
            setHoveredGroup(event.relatedTarget);
        }
    });
    content.addEventListener('pointercancel', () => setHoveredGroup(null));

    for (const toggle of editToggles) {
        toggle.addEventListener('click', () => setEditMode(!isEditing));
    }

    setEditMode(playfield.dataset.editModeInitial === '1');
    modals.show(playfield.dataset.openModal);
    startPlayfieldUpdates(liveUrl, () => latestSnapshot?.layout ?? content.dataset.layout, receiveSnapshot);
}
