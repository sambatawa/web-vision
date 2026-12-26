import { ref, nextTick } from 'vue';
import { router } from '@inertiajs/vue3';

const isPageLoading = ref(false);
const pageLoadProgress = ref(0);

let initialized = false;
let rafId = null;
let finishTimer = null;
let hideTimer = null;
let startTime = 0;
let pendingDataPromises = [];
let visitInProgress = false;
let didNavigateInVisit = false;
let skipNextVisit = false;
let completing = false;
let transitionVersion = 0;

function clearTimers() {
    if (rafId) cancelAnimationFrame(rafId);
    if (finishTimer) clearTimeout(finishTimer);
    if (hideTimer) clearTimeout(hideTimer);
    rafId = null;
    finishTimer = null;
    hideTimer = null;
}

function waitForDomPaint() {
    if (typeof window === 'undefined' || typeof requestAnimationFrame !== 'function') {
        return nextTick();
    }
    return nextTick().then(
        () =>
            new Promise((resolve) => {
                requestAnimationFrame(() => {
                    requestAnimationFrame(resolve);
                });
            }),
    );
}

function waitMs(ms) {
    return new Promise((resolve) => setTimeout(resolve, ms));
}

function tickProgress(now) {
    if (!isPageLoading.value) return;
    const elapsed = Math.max(0, now - startTime);
    // Smooth, unhurried curve that keeps advancing up to 92% while data loads
    const eased = 1 - Math.exp(-elapsed / 1400);
    const nextVal = Math.min(92, 8 + eased * 84);
    if (nextVal > pageLoadProgress.value) {
        pageLoadProgress.value = Number(nextVal.toFixed(1));
    }
    if (pageLoadProgress.value < 92) {
        rafId = requestAnimationFrame(tickProgress);
    } else {
        rafId = null;
    }
}

async function completeTransition(version) {
    if (completing) return;
    completing = true;

    try {
        // Give newly mounted page <script setup> and onMounted hooks a moment
        // to register their async data promises in this SAME loading session.
        await nextTick();
        await waitMs(50);
        if (version !== transitionVersion || !isPageLoading.value || visitInProgress) {
            completing = false;
            return;
        }

        while (pendingDataPromises.length > 0) {
            const snapshot = [...pendingDataPromises];
            pendingDataPromises = [];
            await Promise.allSettled(snapshot);
            if (version !== transitionVersion || !isPageLoading.value || visitInProgress) {
                completing = false;
                return;
            }
            await nextTick();
        }

        await waitForDomPaint();
        if (version !== transitionVersion || !isPageLoading.value || visitInProgress) {
            completing = false;
            return;
        }

        if (pendingDataPromises.length > 0) {
            completing = false;
            completeTransition(version);
            return;
        }

        if (rafId) {
            cancelAnimationFrame(rafId);
            rafId = null;
        }

        const elapsed = performance.now() - startTime;
        const waitBeforeComplete = Math.max(0, 320 - elapsed);

        finishTimer = setTimeout(() => {
            if (version !== transitionVersion || visitInProgress) {
                completing = false;
                return;
            }
            if (pendingDataPromises.length > 0) {
                completing = false;
                completeTransition(version);
                return;
            }
            pageLoadProgress.value = 100;
            hideTimer = setTimeout(() => {
                if (version !== transitionVersion || visitInProgress) {
                    completing = false;
                    return;
                }
                if (pendingDataPromises.length > 0) {
                    pageLoadProgress.value = 90;
                    completing = false;
                    completeTransition(version);
                    return;
                }
                isPageLoading.value = false;
                pageLoadProgress.value = 0;
                completing = false;
            }, 340);
        }, waitBeforeComplete);
    } catch {
        completing = false;
    }
}

export function skipNextPageLoading() {
    skipNextVisit = true;
}

export function startPageLoading({ resetPending = true } = {}) {
    transitionVersion += 1;
    completing = false;

    const alreadyLoading = isPageLoading.value;
    clearTimers();

    if (resetPending) {
        pendingDataPromises = [];
    }

    isPageLoading.value = true;
    if (alreadyLoading) {
        // Stay seamlessly in the same loading bar without jumping backward
        pageLoadProgress.value = Math.min(88, Math.max(pageLoadProgress.value, 12));
    } else {
        pageLoadProgress.value = 8;
        startTime = performance.now();
    }

    if (typeof requestAnimationFrame === 'function') {
        rafId = requestAnimationFrame(tickProgress);
    }
}

export function registerPendingData(promise) {
    if (!promise || typeof promise.then !== 'function') return;
    pendingDataPromises.push(promise);

    if (skipNextVisit) {
        return;
    }

    if (!isPageLoading.value) {
        startPageLoading({ resetPending: false });
        if (!visitInProgress) {
            completeTransition(transitionVersion);
        }
        return;
    }

    if (finishTimer || hideTimer) {
        clearTimeout(finishTimer);
        clearTimeout(hideTimer);
        finishTimer = null;
        hideTimer = null;
        completing = false;
        if (pageLoadProgress.value >= 96) {
            pageLoadProgress.value = 88;
        }
        if (!visitInProgress) {
            completeTransition(transitionVersion);
        }
    }
}

export function initPageTransition() {
    if (initialized || typeof window === 'undefined') return;
    initialized = true;

    router.on('start', (event) => {
        const targetUrl = String(event?.detail?.visit?.url || '');
        if (targetUrl.includes('/login') || targetUrl.includes('/password') || targetUrl.includes('/logout')) {
            return;
        }
        if (skipNextVisit) {
            return;
        }
        visitInProgress = true;
        didNavigateInVisit = false;
        startPageLoading({ resetPending: true });
    });

    router.on('progress', (event) => {
        const pct = event?.detail?.progress?.percentage;
        if (typeof pct === 'number' && isPageLoading.value) {
            pageLoadProgress.value = Math.max(pageLoadProgress.value, Math.min(90, pct));
        }
    });

    router.on('navigate', () => {
        if (skipNextVisit) {
            pendingDataPromises = [];
            return;
        }
        didNavigateInVisit = true;
        visitInProgress = false;
        if (!isPageLoading.value) return;
        completeTransition(transitionVersion);
    });

    router.on('finish', () => {
        if (skipNextVisit) {
            nextTick(() => {
                skipNextVisit = false;
                pendingDataPromises = [];
            });
            return;
        }
        visitInProgress = false;
        if (!isPageLoading.value) return;
        if (!didNavigateInVisit) {
            completeTransition(transitionVersion);
        }
    });
}

export function usePageTransition() {
    initPageTransition();
    return {
        isPageLoading,
        pageLoadProgress,
        registerPendingData,
    };
}
