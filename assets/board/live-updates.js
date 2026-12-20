const UPDATE_INTERVAL_MS = 1000;

export function startPlayfieldUpdates(liveUrl, getLayout, onSnapshot) {
    const url = new URL(liveUrl, window.location.href);

    async function update() {
        const startedAt = performance.now();

        let snapshot;

        try {
            if (!document.hidden) {
                url.searchParams.set('layout', getLayout());
                const response = await fetch(url);
                if (response.ok) {
                    snapshot = await response.json();
                }
            }
        } catch {
            // Keep the current board visible and retry after a transient request failure.
        }

        try {
            if (snapshot !== undefined) {
                onSnapshot(snapshot);
            }
        } finally {
            const elapsed = performance.now() - startedAt;
            window.setTimeout(update, Math.max(100, UPDATE_INTERVAL_MS - elapsed));
        }
    }

    window.setTimeout(update, UPDATE_INTERVAL_MS);
}
