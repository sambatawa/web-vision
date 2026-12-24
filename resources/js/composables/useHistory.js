import { ref, reactive, computed, watch } from 'vue';
import { useInspectionData } from './useInspectionData';
import { useNavigation } from './useNavigation';

const ITEMS_PER_PAGE = 15;

export function useHistory() {
    const {
        dailyPassStats,
        failCartonLogs,
        selectedId,
        searchQuery,
        cartonStats,
        filteredFailCartons,
        selectCapture,
    } = useInspectionData();

    const { navigateTo } = useNavigation();

    const detailCartonId = ref(null);
    const currentPage = ref(1);

    const todayIso = new Date().toISOString().slice(0, 10);
    const exportPeriod = ref('daily');
    const exportDate = ref(todayIso);
    const exportMonth = ref(todayIso.slice(0, 7));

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

    function buildExportUrl(format) {
        const params = new URLSearchParams({ period: exportPeriod.value });
        if (exportPeriod.value === 'monthly') {
            params.set('month', exportMonth.value);
        } else {
            params.set('date', exportDate.value);
        }
        return `/riwayat/export/${format}?${params.toString()}`;
    }

    function downloadExport(format) {
        if (typeof window === 'undefined') return;
        window.location.href = buildExportUrl(format);
    }

    const columnFilters = reactive({
        station_1: 'ALL',
        station_2: 'ALL',
        station_3: 'ALL',
        station_4: 'ALL',
    });

    const sortState = reactive({
        key: 'inspected_at',
        direction: 'desc',
    });

    const detailCarton = computed(() => {
        if (!detailCartonId.value) return null;
        return failCartonLogs.value.find((c) => c.id === detailCartonId.value) || null;
    });

    const activeFilterCount = computed(() => {
        let count = 0;
        if (columnFilters.station_1 !== 'ALL') count += 1;
        if (columnFilters.station_2 !== 'ALL') count += 1;
        if (columnFilters.station_3 !== 'ALL') count += 1;
        if (columnFilters.station_4 !== 'ALL') count += 1;
        return count;
    });

    const hasActiveFilters = computed(() => activeFilterCount.value > 0);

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

    const filteredHistory = computed(() => {
        const list = filteredFailCartons.value.filter((carton) => {
            for (const stNo of [1, 2, 3, 4]) {
                const stKey = `station_${stNo}`;
                if (columnFilters[stKey] !== 'ALL' && carton[stKey] !== columnFilters[stKey]) {
                    return false;
                }
            }
            return true;
        });

        const dir = sortState.direction === 'asc' ? 1 : -1;
        return [...list].sort((a, b) => {
            if (sortState.key === 'id') {
                return String(a.id || '').localeCompare(String(b.id || '')) * dir;
            }
            if (sortState.key === 'defects') {
                return ((a.defects?.length || 0) - (b.defects?.length || 0)) * dir;
            }
            if (sortState.key === 'inference_ms') {
                return (Number(a.inference_ms ?? 0) - Number(b.inference_ms ?? 0)) * dir;
            }
            const timeA = Date.parse(a.inspected_at || '') || 0;
            const timeB = Date.parse(b.inspected_at || '') || 0;
            return (timeA - timeB) * dir;
        });
    });

    const totalItems = computed(() => filteredHistory.value.length);
    const totalPages = computed(() => Math.max(1, Math.ceil(totalItems.value / ITEMS_PER_PAGE)));

    watch(totalPages, (nextTotal) => {
        if (currentPage.value > nextTotal) {
            currentPage.value = nextTotal;
        }
    });

    watch(searchQuery, () => {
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

    const visiblePages = computed(() => {
        const total = totalPages.value;
        const current = currentPage.value;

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
        if (sortState.key === key) {
            sortState.direction = sortState.direction === 'asc' ? 'desc' : 'asc';
        } else {
            sortState.key = key;
            sortState.direction = key === 'id' ? 'asc' : 'desc';
        }
        currentPage.value = 1;
    }

    function cycleStationFilter(stNo) {
        const key = `station_${stNo}`;
        columnFilters[key] = columnFilters[key] === 'FAIL' ? 'ALL' : 'FAIL';
        currentPage.value = 1;
    }

    function resetColumnFilters() {
        columnFilters.station_1 = 'ALL';
        columnFilters.station_2 = 'ALL';
        columnFilters.station_3 = 'ALL';
        columnFilters.station_4 = 'ALL';
        currentPage.value = 1;
    }

    function openCartonDetail(carton) {
        detailCartonId.value = carton?.id || null;
    }

    function closeCartonDetail() {
        detailCartonId.value = null;
    }

    function inspectInDashboard(cartonId) {
        detailCartonId.value = null;
        selectCapture(cartonId);
        navigateTo('home');
    }

    return {
        selectedId,
        detailCarton,
        exportPeriod,
        exportDate,
        exportMonth,
        columnFilters,
        sortState,
        activeFilterCount,
        hasActiveFilters,
        filteredHistory,
        paginatedHistory,
        itemsPerPage: ITEMS_PER_PAGE,
        currentPage,
        totalItems,
        totalPages,
        pageStart,
        pageEnd,
        visiblePages,
        dailyPassStats,
        sparklineSeries,
        summaryStats: cartonStats,
        goToPage,
        prevPage,
        nextPage,
        toggleSort,
        cycleStationFilter,
        resetColumnFilters,
        openCartonDetail,
        closeCartonDetail,
        inspectInDashboard,
        downloadExport,
    };
}
