const GROUP_SELECTOR = '[data-playfield-position]';
const PAUSE_ATTRIBUTE = 'data-motion-paused';

export function playfieldGroupAt(target, content) {
    const group = target instanceof Element ? target.closest(GROUP_SELECTOR) : null;

    return group !== null && content.contains(group) ? group : null;
}

export function updateTaskMotion(content, positions, pauseAll, hoveredGroup) {
    const freezingGroups = [];
    const resumingGroups = [];

    content.querySelectorAll(GROUP_SELECTOR).forEach((group, index) => {
        const wasPaused = group.hasAttribute(PAUSE_ATTRIBUTE);
        if (pauseAll || group === hoveredGroup) {
            if (!wasPaused) {
                freezingGroups.push({ group, top: getComputedStyle(group).top });
            }
            return;
        }

        const position = positions?.[index];
        if (position === undefined) {
            return;
        }

        group.style.setProperty('--task-y', `${position}%`);
        if (wasPaused) {
            resumingGroups.push(group);
        }
    });

    for (const { group, top } of freezingGroups) {
        group.setAttribute(PAUSE_ATTRIBUTE, '');
        group.style.setProperty('--task-y', top);
    }

    if (resumingGroups.length > 0) {
        // Commit the jump with transitions disabled before allowing motion again.
        resumingGroups[0].getBoundingClientRect();
        for (const group of resumingGroups) {
            group.removeAttribute(PAUSE_ATTRIBUTE);
        }
    }
}
