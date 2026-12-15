import { ref, reactive, computed, watch } from 'vue';
import { useInspectionData } from './useInspectionData';

const LOGS_PER_PAGE = 15;

export const shiftOptions = [
    'Shift 1 (07:00 - 15:00)',
    'Shift 2 (15:00 - 23:00)',
    'Shift 3 (23:00 - 07:00)',
];

export function useSettings() {
    const {
        operatorName,
        operatorRole,
        activeShift,
        operatorInitials,
        notifyOnFail,
        notifySound,
        notifyStorageLow,
        storageWarnThreshold,
        storageTotalGb,
        storageUsedGb,
        storageStatus,
        settingLogs,
        persistSettings,
    } = useInspectionData();

    const savedFeedback = ref('');
    const logCategoryFilter = ref('ALL');
    const logCurrentPage = ref(1);
    const logSortState = reactive({
        key: 'changedAt',
        direction: 'desc',
    });

    const hasActiveLogFilters = computed(() => logCategoryFilter.value !== 'ALL');

    const filteredSettingLogs = computed(() => {
        const list = settingLogs.value.filter((log) => {
            if (logCategoryFilter.value === 'ALL') return true;
            if (logCategoryFilter.value === 'Notifikasi') {
                return log.category === 'Notifikasi' || log.category === 'Notifikasi & Penyimpanan';
            }
            if (logCategoryFilter.value === 'Penyimpanan Raspi') {
                return (
                    log.category === 'Penyimpanan Raspi' ||
                    log.category === 'Notifikasi & Penyimpanan'
                );
            }
            return true;
        });

        const dir = logSortState.direction === 'asc' ? 1 : -1;
        return [...list].sort((a, b) => {
            if (logSortState.key === 'actorName') {
                return String(a.actorName || '').localeCompare(String(b.actorName || '')) * dir;
            }
            if (logSortState.key === 'changes') {
                return ((a.changes?.length || 0) - (b.changes?.length || 0)) * dir;
            }
            const timeA = Date.parse(a.changedAt || '') || 0;
            const timeB = Date.parse(b.changedAt || '') || 0;
            if (timeA !== timeB) return (timeA - timeB) * dir;
            return ((a.id || 0) - (b.id || 0)) * dir;
        });
    });

    const logTotalItems = computed(() => filteredSettingLogs.value.length);
    const logTotalPages = computed(() =>
        Math.max(1, Math.ceil(logTotalItems.value / LOGS_PER_PAGE)),
    );

    watch(logTotalPages, (nextTotal) => {
        if (logCurrentPage.value > nextTotal) {
            logCurrentPage.value = nextTotal;
        }
    });

    const paginatedSettingLogs = computed(() => {
        const start = (logCurrentPage.value - 1) * LOGS_PER_PAGE;
        return filteredSettingLogs.value.slice(start, start + LOGS_PER_PAGE);
    });

    const logPageStart = computed(() => {
        if (logTotalItems.value === 0) return 0;
        return (logCurrentPage.value - 1) * LOGS_PER_PAGE + 1;
    });

    const logPageEnd = computed(() => {
        if (logTotalItems.value === 0) return 0;
        return Math.min(logCurrentPage.value * LOGS_PER_PAGE, logTotalItems.value);
    });

    const logVisiblePages = computed(() => {
        const total = logTotalPages.value;
        const current = logCurrentPage.value;

        if (total <= 7) {
            return Array.from({ length: total }, (_, i) => i + 1);
        }

        const pages = [1];
        const start = Math.max(2, current - 1);
        const end = Math.min(total - 1, current + 1);

        if (start > 2) pages.push('...');
        for (let p = start; p <= end; p += 1) {
            pages.push(p);
        }
        if (end < total - 1) pages.push('...');
        pages.push(total);

        return pages;
    });

    function toggleLogSort(key) {
        if (logSortState.key === key) {
            logSortState.direction = logSortState.direction === 'asc' ? 'desc' : 'asc';
        } else {
            logSortState.key = key;
            logSortState.direction = key === 'actorName' ? 'asc' : 'desc';
        }
        logCurrentPage.value = 1;
    }

    function cycleLogCategoryFilter() {
        const order = ['ALL', 'Notifikasi', 'Penyimpanan Raspi'];
        const nextIndex = (order.indexOf(logCategoryFilter.value) + 1) % order.length;
        logCategoryFilter.value = order[nextIndex];
        logCurrentPage.value = 1;
    }

    function resetLogFilters() {
        logCategoryFilter.value = 'ALL';
        logCurrentPage.value = 1;
    }

    function goToLogPage(page) {
        if (typeof page !== 'number') return;
        logCurrentPage.value = Math.min(Math.max(1, page), logTotalPages.value);
    }

    function prevLogPage() {
        if (logCurrentPage.value > 1) {
            logCurrentPage.value -= 1;
        }
    }

    function nextLogPage() {
        if (logCurrentPage.value < logTotalPages.value) {
            logCurrentPage.value += 1;
        }
    }

    function getActorInitials(name) {
        const parts = String(name || 'OP')
            .trim()
            .split(/\s+/)
            .filter(Boolean);
        if (parts.length === 0) return 'OP';
        if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
        return `${parts[0][0]}${parts[1][0]}`.toUpperCase();
    }

    function showFeedback(message) {
        savedFeedback.value = message;
        setTimeout(() => {
            savedFeedback.value = '';
        }, 2800);
    }

    async function saveSettings() {
        try {
            await persistSettings();
            showFeedback('Perubahan profil, notifikasi & penyimpanan Raspi berhasil disimpan.');
        } catch (err) {
            showFeedback(`Gagal simpan: ${err.message}`);
        }
    }

    function applyStoragePreset(usedGb) {
        storageUsedGb.value = usedGb;
    }

    return {
        operatorName,
        operatorRole,
        activeShift,
        operatorInitials,
        shiftOptions,
        notifyOnFail,
        notifySound,
        notifyStorageLow,
        storageWarnThreshold,
        storageTotalGb,
        storageUsedGb,
        storageStatus,
        settingLogs,
        logCategoryFilter,
        logSortState,
        hasActiveLogFilters,
        filteredSettingLogs,
        paginatedSettingLogs,
        logsPerPage: LOGS_PER_PAGE,
        logCurrentPage,
        logTotalItems,
        logTotalPages,
        logPageStart,
        logPageEnd,
        logVisiblePages,
        savedFeedback,
        getActorInitials,
        toggleLogSort,
        cycleLogCategoryFilter,
        resetLogFilters,
        goToLogPage,
        prevLogPage,
        nextLogPage,
        saveSettings,
        applyStoragePreset,
    };
}
