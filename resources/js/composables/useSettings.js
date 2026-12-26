import { ref, reactive, computed, watch } from 'vue';
import { useInspectionData } from './useInspectionData';
import { useLocale } from './useLocale';
import { showAlertModal } from './useAlertModal';

const LOGS_PER_PAGE = 15;

export function useSettings() {
    const {
        operatorName,
        operatorRole,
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

    const { t } = useLocale();
    const savedFeedback = ref('');
    const logCategoryFilter = ref('ALL');
    const logCurrentPage = ref(1);
    const logSortState = reactive({
        key: null,
        direction: null,
    });

    const hasActiveLogFilters = computed(() => logCategoryFilter.value !== 'ALL');

    const filteredSettingLogs = computed(() => {
        const list = settingLogs.value.filter((log) => {
            if (logCategoryFilter.value === 'ALL') return true;
            return log.category === logCategoryFilter.value;
        });

        const activeKey = logSortState.key || 'changedAt';
        const dir = (logSortState.direction || 'desc') === 'asc' ? 1 : -1;
        return [...list].sort((a, b) => {
            if (activeKey === 'actorName') {
                return String(a.actorName || '').localeCompare(String(b.actorName || '')) * dir;
            }
            if (activeKey === 'changes') {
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

    function toggleLogSort(key) {
        const firstDir = key === 'actorName' ? 'asc' : 'desc';
        const secondDir = firstDir === 'asc' ? 'desc' : 'asc';

        if (logSortState.key !== key) {
            logSortState.key = key;
            logSortState.direction = firstDir;
        } else if (logSortState.direction === firstDir) {
            logSortState.direction = secondDir;
        } else {
            logSortState.key = null;
            logSortState.direction = null;
        }
        logCurrentPage.value = 1;
    }

    function cycleLogCategoryFilter() {
        const order = ['ALL', 'Notifikasi Penyimpanan', 'Notifikasi Kardus', 'Notifikasi'];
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

    async function saveSettings() {
        try {
            await persistSettings();
            showAlertModal({
                variant: 'success',
                title: t('alerts.settingsSavedTitle'),
                message: t('settings.savedFeedback'),
            });
        } catch (err) {
            showAlertModal({
                variant: 'error',
                title: t('alerts.settingsErrorTitle'),
                message: err?.message || t('settings.saveChanges'),
            });
        }
    }

    return {
        operatorName,
        operatorRole,
        operatorInitials,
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
        savedFeedback,
        toggleLogSort,
        cycleLogCategoryFilter,
        resetLogFilters,
        goToLogPage,
        prevLogPage,
        nextLogPage,
        saveSettings,
    };
}
