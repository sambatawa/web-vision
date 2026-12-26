import { ref, reactive, computed, watch } from 'vue';
import { useInspectionData } from './useInspectionData';
import { useLocale } from './useLocale';
import { showAlertModal } from './useAlertModal';

const ITEMS_PER_PAGE = 16;

export function useHistory() {
    const {
        dailyPassStats,
        failCartonLogs,
        selectedId,
        searchQuery,
        cartonStats,
        filteredFailCartons,
    } = useInspectionData();

    const { t, monthNames } = useLocale();
    const detailCartonId = ref(null);
    const currentPage = ref(1);

    const todayIso = new Date().toISOString().slice(0, 10);
    const exportPeriod = ref('all');
    const exportDate = ref(todayIso);
    const exportMonth = ref(todayIso.slice(0, 7));
    const exportingFormat = ref(null);

    const columnFilters = reactive({
        station_1: 'ALL',
        station_2: 'ALL',
        station_3: 'ALL',
        station_4: 'ALL',
    });

    const sortState = reactive({
        key: null,
        direction: null,
    });

    function formatSelectedPeriodLabel() {
        if (exportPeriod.value === 'daily') {
            return `${t('history.daily')} · ${exportDate.value}`;
        }
        if (exportPeriod.value === 'monthly') {
            const [year, monthStr] = String(exportMonth.value || '').split('-');
            const monthIdx = Math.max(0, Math.min(11, Number(monthStr) - 1));
            const monthLabel = monthNames.value[monthIdx] || exportMonth.value;
            return `${t('history.monthly')} · ${monthLabel} ${year || ''}`.trim();
        }
        return t('history.allPeriod');
    }

    function notifyNoExportData() {
        showAlertModal({
            variant: 'warning',
            title: t('alerts.exportNoDataTitle'),
            message: t('history.exportNoData'),
            details: [
                {
                    label: t('alerts.exportPeriodLabel'),
                    value: formatSelectedPeriodLabel(),
                },
            ],
        });
    }

    watch(
        () => failCartonLogs.value[0]?.inspected_at,
        (latestIso) => {
            if (!latestIso) return;
            const datePart = String(latestIso).slice(0, 10);
            if (/^\d{4}-\d{2}-\d{2}$/.test(datePart) && exportDate.value === todayIso) {
                exportDate.value = datePart;
                exportMonth.value = datePart.slice(0, 7);
            }
        },
        { immediate: true },
    );

    function matchesSelectedPeriod(dateLike) {
        if (exportPeriod.value === 'all') return true;
        const iso = String(dateLike || '');
        if (exportPeriod.value === 'monthly') {
            return iso.slice(0, 7) === exportMonth.value;
        }
        return iso.slice(0, 10) === exportDate.value;
    }

    const hasTableSubFilters = computed(() => {
        if (searchQuery.value.trim() !== '') return true;
        return [1, 2, 3, 4].some((n) => columnFilters[`station_${n}`] !== 'ALL');
    });

    const stationFilteredHistory = computed(() => {
        return filteredFailCartons.value.filter((carton) => {
            for (const stNo of [1, 2, 3, 4]) {
                const stKey = `station_${stNo}`;
                if (columnFilters[stKey] !== 'ALL' && carton[stKey] !== columnFilters[stKey]) {
                    return false;
                }
            }
            return true;
        });
    });

    const filteredHistory = computed(() => {
        const list = stationFilteredHistory.value.filter((carton) =>
            matchesSelectedPeriod(carton?.inspected_at),
        );

        const activeSortKey = sortState.key || 'inspected_at';
        const dir = (sortState.direction || 'desc') === 'asc' ? 1 : -1;
        return [...list].sort((a, b) => {
            if (activeSortKey === 'id') {
                return String(a.id || '').localeCompare(String(b.id || '')) * dir;
            }
            if (activeSortKey === 'defects') {
                return ((a.defects?.length || 0) - (b.defects?.length || 0)) * dir;
            }
            if (activeSortKey === 'inference_ms') {
                return (Number(a.inference_ms ?? 0) - Number(b.inference_ms ?? 0)) * dir;
            }
            const timeA = Date.parse(a.inspected_at || '') || 0;
            const timeB = Date.parse(b.inspected_at || '') || 0;
            return (timeA - timeB) * dir;
        });
    });

    const exportPeriodSummary = computed(() => {
        const failCount = filteredHistory.value.length;

        let passCount = 0;
        if (!hasTableSubFilters.value) {
            for (const row of dailyPassStats.value || []) {
                if (matchesSelectedPeriod(row?.date)) {
                    passCount += Number(row?.passCartons ?? 0);
                }
            }
        }

        const totalCount = failCount + passCount;
        return {
            failCount,
            passCount,
            totalCount,
            hasData: hasTableSubFilters.value ? failCount > 0 : totalCount > 0,
        };
    });

    function buildExportUrl(format) {
        const params = new URLSearchParams({ period: exportPeriod.value });
        if (exportPeriod.value === 'monthly') {
            params.set('month', exportMonth.value);
        } else if (exportPeriod.value === 'daily') {
            params.set('date', exportDate.value);
        }
        const trimmedSearch = searchQuery.value.trim();
        if (trimmedSearch) {
            params.set('search', trimmedSearch);
        }
        for (const stNo of [1, 2, 3, 4]) {
            const stKey = `station_${stNo}`;
            if (columnFilters[stKey] === 'FAIL' || columnFilters[stKey] === 'PASS') {
                params.set(stKey, columnFilters[stKey]);
            }
        }
        if (sortState.key && sortState.direction) {
            params.set('sort_key', sortState.key);
            params.set('sort_dir', sortState.direction);
        }
        return `/riwayat/export/${format}?${params.toString()}`;
    }

    function extractFilename(disposition, fallbackName) {
        if (!disposition) return fallbackName;
        const utf8Match = disposition.match(/filename\*=UTF-8''([^;]+)/i);
        if (utf8Match?.[1]) {
            try {
                return decodeURIComponent(utf8Match[1].trim());
            } catch {
                return utf8Match[1].trim();
            }
        }
        const basicMatch = disposition.match(/filename="?([^";]+)"?/i);
        return basicMatch?.[1]?.trim() || fallbackName;
    }

    async function downloadExport(format) {
        if (typeof window === 'undefined') return;
        if (exportingFormat.value) return;
        if (!exportPeriodSummary.value.hasData) {
            notifyNoExportData();
            return;
        }

        exportingFormat.value = format;

        try {
            const response = await fetch(buildExportUrl(format), {
                method: 'GET',
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const blob = await response.blob();
            const ext = format === 'pdf' ? 'pdf' : 'xlsx';
            const fallbackName = `laporan_inspeksi_${exportPeriod.value}.${ext}`;
            const filename = extractFilename(response.headers.get('Content-Disposition'), fallbackName);

            const blobUrl = window.URL.createObjectURL(blob);
            const anchor = document.createElement('a');
            anchor.href = blobUrl;
            anchor.download = filename;
            document.body.appendChild(anchor);
            anchor.click();
            anchor.remove();
            window.setTimeout(() => window.URL.revokeObjectURL(blobUrl), 1000);
        } catch {
            showAlertModal({
                variant: 'error',
                title: t('alerts.exportErrorTitle'),
                message: t('history.exportError'),
                details: [
                    {
                        label: t('alerts.exportPeriodLabel'),
                        value: formatSelectedPeriodLabel(),
                    },
                ],
            });
        } finally {
            exportingFormat.value = null;
        }
    }

    const detailCarton = computed(() => {
        if (!detailCartonId.value) return null;
        return failCartonLogs.value.find((c) => c.id === detailCartonId.value) || null;
    });

    const sparklineSeries = computed(() => {
        const dayMap = new Map();

        for (const row of dailyPassStats.value || []) {
            if (!row?.date) continue;
            const prev = dayMap.get(row.date) || { pass: 0, fail: 0 };
            prev.pass += Number(row.passCartons ?? 0);
            dayMap.set(row.date, prev);
        }

        for (const carton of failCartonLogs.value || []) {
            const key = String(carton.inspected_at || '').slice(0, 10);
            if (!key) continue;
            const prev = dayMap.get(key) || { pass: 0, fail: 0 };
            prev.fail += 1;
            dayMap.set(key, prev);
        }

        const keys = Array.from(dayMap.keys()).sort().slice(-9);
        const total = keys.map((k) => {
            const item = dayMap.get(k);
            return item.pass + item.fail;
        });
        const pass = keys.map((k) => dayMap.get(k).pass);
        const fail = keys.map((k) => dayMap.get(k).fail);

        const lastTotal = total.length >= 1 ? total[total.length - 1] : 0;
        const prevTotal = total.length >= 2 ? total[total.length - 2] : 0;
        let totalDeltaPct = 0;
        if (prevTotal > 0) {
            totalDeltaPct = Math.round(((lastTotal - prevTotal) / prevTotal) * 100);
        } else if (lastTotal > 0) {
            totalDeltaPct = 100;
        }

        const totalDeltaLabel =
            totalDeltaPct >= 0 ? `+${totalDeltaPct}%` : `${totalDeltaPct}%`;
        const totalDeltaTone = totalDeltaPct >= 0 ? 'green' : 'red';

        const failRate =
            cartonStats.value.totalCartons > 0
                ? 100 - cartonStats.value.passRate
                : 0;

        return {
            total,
            pass,
            fail,
            totalDeltaLabel,
            totalDeltaTone,
            passDeltaLabel: `+${cartonStats.value.passRate}%`,
            failDeltaLabel: `-${failRate}%`,
        };
    });

    const totalItems = computed(() => filteredHistory.value.length);
    const totalPages = computed(() => Math.max(1, Math.ceil(totalItems.value / ITEMS_PER_PAGE)));

    watch(totalPages, (nextTotal) => {
        if (currentPage.value > nextTotal) {
            currentPage.value = nextTotal;
        }
    });

    watch([searchQuery, exportPeriod, exportDate, exportMonth], () => {
        currentPage.value = 1;
    });

    const paginatedHistory = computed(() => {
        const start = (currentPage.value - 1) * ITEMS_PER_PAGE;
        return filteredHistory.value.slice(start, start + ITEMS_PER_PAGE);
    });

    const pageStart = computed(() => {
        if (totalItems.value === 0) return 0;
        return (currentPage.value - 1) * ITEMS_PER_PAGE + 1;
    });

    const pageEnd = computed(() => {
        if (totalItems.value === 0) return 0;
        return Math.min(currentPage.value * ITEMS_PER_PAGE, totalItems.value);
    });

    function goToPage(page) {
        if (typeof page !== 'number') return;
        currentPage.value = Math.min(Math.max(1, page), totalPages.value);
    }

    function prevPage() {
        if (currentPage.value > 1) {
            currentPage.value -= 1;
        }
    }

    function nextPage() {
        if (currentPage.value < totalPages.value) {
            currentPage.value += 1;
        }
    }

    function toggleSort(key) {
        const firstDir = key === 'id' ? 'asc' : 'desc';
        const secondDir = firstDir === 'asc' ? 'desc' : 'asc';

        if (sortState.key !== key) {
            sortState.key = key;
            sortState.direction = firstDir;
        } else if (sortState.direction === firstDir) {
            sortState.direction = secondDir;
        } else {
            sortState.key = null;
            sortState.direction = null;
        }
        currentPage.value = 1;
    }

    function cycleStationFilter(stNo) {
        const key = `station_${stNo}`;
        const order = ['ALL', 'FAIL', 'PASS'];
        const nextIdx = (order.indexOf(columnFilters[key]) + 1) % order.length;
        columnFilters[key] = order[nextIdx];
        currentPage.value = 1;
    }

    function openCartonDetail(carton) {
        detailCartonId.value = carton?.id || null;
    }

    function closeCartonDetail() {
        detailCartonId.value = null;
    }

    return {
        selectedId,
        searchQuery,
        detailCarton,
        exportPeriod,
        exportDate,
        exportMonth,
        exportingFormat,
        exportPeriodSummary,
        columnFilters,
        sortState,
        stationFilteredHistory,
        failCartonLogs,
        filteredHistory,
        paginatedHistory,
        itemsPerPage: ITEMS_PER_PAGE,
        currentPage,
        totalItems,
        totalPages,
        pageStart,
        pageEnd,
        dailyPassStats,
        sparklineSeries,
        summaryStats: cartonStats,
        goToPage,
        prevPage,
        nextPage,
        toggleSort,
        cycleStationFilter,
        openCartonDetail,
        closeCartonDetail,
        downloadExport,
    };
}
