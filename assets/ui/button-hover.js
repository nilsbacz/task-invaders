const BUTTON_SELECTOR = '.btn, .btn-close, button';
const MAX_GROWTH_RATIO = 0.04;
const MAX_GROWTH_PIXELS = 8;

export function createButtonHoverObserver() {
    const observer = typeof ResizeObserver === 'undefined' ? null : new ResizeObserver((entries) => {
        for (const { target, borderBoxSize: [size] } of entries) {
            const longestSide = Math.max(size.inlineSize, size.blockSize);
            const growthRatio = longestSide > 0 ? Math.min(MAX_GROWTH_RATIO, MAX_GROWTH_PIXELS / longestSide) : 0;
            target.style.setProperty('--app-button-hover-scale', String(1 + growthRatio));
        }
    });

    return {
        observe(container) {
            for (const button of container.querySelectorAll(BUTTON_SELECTOR)) {
                observer?.observe(button, { box: 'border-box' });
            }
        },
        unobserve(container) {
            for (const button of container.querySelectorAll(BUTTON_SELECTOR)) {
                observer?.unobserve(button);
            }
        },
    };
}
