import 'bootstrap/dist/css/bootstrap.min.css';
import * as bootstrap from 'bootstrap';
import './styles/app.css';

const STARFIELD_ID = 'starfield';

function initStarfield() {
    const canvas = document.getElementById(STARFIELD_ID);
    if (!(canvas instanceof HTMLCanvasElement)) {
        return;
    }

    const context = canvas.getContext('2d');
    if (context === null) {
        return;
    }

    const randomBuffer = new Uint32Array(1);
    const stars = [];
    const starLayers = [
        { density: 0.000045, minSize: 0.45, maxSize: 1.15, minSpeed: 0.04, maxSpeed: 0.16, minAlpha: 0.28, maxAlpha: 0.6 },
        { density: 0.000018, minSize: 1.1, maxSize: 2.05, minSpeed: 0.18, maxSpeed: 0.42, minAlpha: 0.45, maxAlpha: 0.78 },
        { density: 0.000007, minSize: 2.1, maxSize: 3.4, minSpeed: 0.48, maxSpeed: 0.86, minAlpha: 0.7, maxAlpha: 0.98 },
    ];
    let viewportWidth = 0;
    let viewportHeight = 0;
    let devicePixelRatioValue = 1;
    let animationFrameId = null;
    let driftOffset = 0;
    let lastRenderedAt = null;
    const shouldDrift = document.body.classList.contains('board-page-body');

    function randomUnit() {
        crypto.getRandomValues(randomBuffer);

        return randomBuffer[0] / 4294967295;
    }

    function interpolate(start, end, progress) {
        return start + (end - start) * progress;
    }

    function wrap(value, max) {
        return ((value % max) + max) % max;
    }

    function rebuildStars() {
        stars.length = 0;

        for (const layer of starLayers) {
            const count = Math.max(12, Math.round(viewportWidth * viewportHeight * layer.density));

            for (let index = 0; index < count; index += 1) {
                const sizeBias = randomUnit() ** 1.6;
                const size = interpolate(layer.minSize, layer.maxSize, sizeBias);
                const speedProgress = (size - layer.minSize) / (layer.maxSize - layer.minSize || 1);

                stars.push({
                    x: randomUnit() * viewportWidth,
                    y: randomUnit() * viewportHeight,
                    size,
                    speed: interpolate(layer.minSpeed, layer.maxSpeed, speedProgress),
                    alpha: interpolate(layer.minAlpha, layer.maxAlpha, randomUnit()),
                });
            }
        }
    }

    function resizeCanvas() {
        devicePixelRatioValue = window.devicePixelRatio || 1;
        viewportWidth = document.documentElement.clientWidth;
        viewportHeight = document.documentElement.clientHeight;

        canvas.width = Math.max(1, Math.floor(viewportWidth * devicePixelRatioValue));
        canvas.height = Math.max(1, Math.floor(viewportHeight * devicePixelRatioValue));
        canvas.style.width = `${viewportWidth}px`;
        canvas.style.height = `${viewportHeight}px`;

        context.setTransform(devicePixelRatioValue, 0, 0, devicePixelRatioValue, 0, 0);

        if (animationFrameId !== null) {
            window.cancelAnimationFrame(animationFrameId);
            animationFrameId = null;
        }

        rebuildStars();
        render();
    }

    function render(renderedAt = performance.now()) {
        context.clearRect(0, 0, viewportWidth, viewportHeight);

        if (shouldDrift && lastRenderedAt !== null) {
            driftOffset = wrap(driftOffset + (renderedAt - lastRenderedAt) * 0.012, viewportHeight);
        }

        lastRenderedAt = renderedAt;

        const scrollOffset = window.scrollY;

        for (const star of stars) {
            const y = wrap(star.y - scrollOffset * star.speed - driftOffset * star.speed, viewportHeight);

            context.beginPath();
            context.fillStyle = `rgba(255, 255, 255, ${star.alpha})`;
            context.arc(star.x, y, star.size, 0, Math.PI * 2);
            context.fill();
        }

        animationFrameId = null;
        if (shouldDrift) {
            animationFrameId = window.requestAnimationFrame(render);
        }
    }

    function requestRender() {
        if (animationFrameId !== null) {
            return;
        }

        animationFrameId = window.requestAnimationFrame(render);
    }

    window.addEventListener('resize', resizeCanvas);
    window.addEventListener('scroll', requestRender, { passive: true });

    resizeCanvas();
}

initStarfield();

function initButtonHoverScale() {
    if (typeof ResizeObserver === 'undefined') {
        return;
    }

    const maxGrowthRatio = 0.04;
    const maxGrowthPixels = 8;
    const observer = new ResizeObserver((entries) => {
        for (const { target, borderBoxSize: [size] } of entries) {
            const longestSide = Math.max(size.inlineSize, size.blockSize);
            const growthRatio = longestSide > 0 ? Math.min(maxGrowthRatio, maxGrowthPixels / longestSide) : 0;
            target.style.setProperty('--app-button-hover-scale', String(1 + growthRatio));
        }
    });

    for (const button of document.querySelectorAll('.btn, .btn-close, button')) {
        observer.observe(button, { box: 'border-box' });
    }
}

initButtonHoverScale();

function initBoardPlayfield() {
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

initBoardPlayfield();
