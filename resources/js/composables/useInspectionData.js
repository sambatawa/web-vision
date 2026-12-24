import { ref, computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import {
    fetchInspectionState,
    saveInspectionSettings,
} from '../services/inspectionApi';

const REALTIME_POLL_MS = 2000;

const passCartonCount = ref(0);
const dailyPassStats = ref([]);
const failCartonLogs = ref([]);
const settingLogs = ref([]);
const selectedId = ref(null);
const searchQuery = ref('');
const lastScanNotice = ref('');

const isLoading = ref(false);
const isRefreshing = ref(false);
const dbConnected = ref(false);
const dbError = ref('');

const operatorName = ref('Inas Samara');
const operatorRole = ref('Carton Vision Line');
const activeShift = ref('Shift 1 (07:00 - 15:00)');
const notifyOnFail = ref(true);
const notifySound = ref(true);
const notifyStorageLow = ref(true);
const storageWarnThreshold = ref(85);
const storageTotalGb = ref(32);
const storageUsedGb = ref(28.4);

const showJsonModal = ref(false);
const jsonModalRecord = ref(null);

let initialized = false;
let noticeTimer = null;
let realtimeStarted = false;
let pollTimer = null;
let fetchInFlight = false;

function setScanNotice(message) {
    lastScanNotice.value = message;
    if (noticeTimer) clearTimeout(noticeTimer);
    noticeTimer = setTimeout(() => {
        lastScanNotice.value = '';
    }, 3000);
}

function mergeFailCartons(currentList, incomingList) {
    if (!Array.isArray(incomingList)) return currentList;
    if (currentList.length === 0 && incomingList.length === 0) return currentList;

    const existingMap = new Map();
    for (const item of currentList) {
        if (item?.id) {
            existingMap.set(item.id, { ref: item, raw: JSON.stringify(item) });
        }
    }

    let changed = currentList.length !== incomingList.length;
    const nextList = incomingList.map((incoming, idx) => {
        const incomingRaw = JSON.stringify(incoming);
        const prev = existingMap.get(incoming?.id);
        if (prev && prev.raw === incomingRaw) {
            if (currentList[idx]?.id !== incoming.id) {
                changed = true;
            }
            return prev.ref;
        }
        changed = true;
        return incoming;
    });

    return changed ? nextList : currentList;
}

function applyStatePayload(data, options = {}) {
    if (!data) return;

    const { syncSettings = true, followLatest = false } = options;

    const nextPassCount = Number(data.passCartonCount ?? 0);
    const prevPassCount = passCartonCount.value;
    if (passCartonCount.value !== nextPassCount) {
        passCartonCount.value = nextPassCount;
    }

    const incomingDaily = Array.isArray(data.dailyPassStats) ? data.dailyPassStats : [];
    if (JSON.stringify(dailyPassStats.value) !== JSON.stringify(incomingDaily)) {
        dailyPassStats.value = incomingDaily;
    }

    if (Array.isArray(data.settingLogs)) {
        if (JSON.stringify(settingLogs.value) !== JSON.stringify(data.settingLogs)) {
            settingLogs.value = data.settingLogs;
        }
    }

    const prevFirstId = failCartonLogs.value[0]?.id || null;
    const hadItemsBefore = failCartonLogs.value.length > 0 || prevPassCount > 0;
    const incomingCartons = Array.isArray(data.failCartons) ? data.failCartons : [];
    const mergedCartons = mergeFailCartons(failCartonLogs.value, incomingCartons);

    if (mergedCartons !== failCartonLogs.value) {
        failCartonLogs.value = mergedCartons;
    }

    const nextFirstId = failCartonLogs.value[0]?.id || null;
    const hasNewTopCarton =
        followLatest && hadItemsBefore && nextFirstId && nextFirstId !== prevFirstId;

    if (
        !selectedId.value ||
        !failCartonLogs.value.some((item) => item.id === selectedId.value)
    ) {
        selectedId.value = nextFirstId;
    } else if (hasNewTopCarton && selectedId.value === prevFirstId) {
        selectedId.value = nextFirstId;
    }

    if (hasNewTopCarton) {
        setScanNotice(`Kardus FAIL baru: ${nextFirstId}`);
    }

    if (jsonModalRecord.value?.id) {
        const updatedModalRecord = failCartonLogs.value.find(
            (item) => item.id === jsonModalRecord.value.id,
        );
        if (updatedModalRecord && updatedModalRecord !== jsonModalRecord.value) {
            jsonModalRecord.value = updatedModalRecord;
        }
    }

    if (syncSettings && data.settings) {
        const s = data.settings;
        if (s.operatorName !== undefined && operatorName.value !== s.operatorName) {
            operatorName.value = s.operatorName;
        }
        if (s.operatorRole !== undefined && operatorRole.value !== s.operatorRole) {
            operatorRole.value = s.operatorRole;
        }
        if (s.activeShift !== undefined && activeShift.value !== s.activeShift) {
            activeShift.value = s.activeShift;
        }
        if (notifyOnFail.value !== Boolean(s.notifyOnFail)) {
            notifyOnFail.value = Boolean(s.notifyOnFail);
        }
        if (notifySound.value !== Boolean(s.notifySound)) {
            notifySound.value = Boolean(s.notifySound);
        }
        if (notifyStorageLow.value !== Boolean(s.notifyStorageLow)) {
            notifyStorageLow.value = Boolean(s.notifyStorageLow);
        }
        const nextWarn = Number(s.storageWarnThreshold ?? storageWarnThreshold.value);
        if (storageWarnThreshold.value !== nextWarn) {
            storageWarnThreshold.value = nextWarn;
        }
        const nextTotal = Number(s.storageTotalGb ?? storageTotalGb.value);
        if (storageTotalGb.value !== nextTotal) {
            storageTotalGb.value = nextTotal;
        }
        const nextUsed = Number(s.storageUsedGb ?? storageUsedGb.value);
        if (storageUsedGb.value !== nextUsed) {
            storageUsedGb.value = nextUsed;
        }
    }

    dbConnected.value = true;
    dbError.value = '';
}

async function loadFromDatabase(options = {}) {
    const {
        silent = false,
        manual = false,
        syncSettings = !silent,
        followLatest = silent || manual,
    } = options;

    if (fetchInFlight) return null;
    fetchInFlight = true;

    const showInitialLoader = !silent && failCartonLogs.value.length === 0 && !dbConnected.value;
    if (showInitialLoader) {
        isLoading.value = true;
    }
    if (manual) {
        isRefreshing.value = true;
    }

    const startedAt = Date.now();

    try {
        const data = await fetchInspectionState();
        applyStatePayload(data, { syncSettings, followLatest });
        if (manual) {
            setScanNotice('Data terbaru berhasil disinkronkan');
        }
        return data;
    } catch (err) {
        dbConnected.value = false;
        dbError.value = err.message || 'Gagal memuat data dari server';
        if (manual) {
            setScanNotice(`Gagal memuat: ${dbError.value}`);
        }
        return null;
    } finally {
        fetchInFlight = false;
        if (showInitialLoader) {
            isLoading.value = false;
        }
        if (manual) {
            const elapsed = Date.now() - startedAt;
            const remaining = Math.max(0, 240 - elapsed);
            setTimeout(() => {
                isRefreshing.value = false;
            }, remaining);
        }
    }
}

function scheduleNextPoll() {
    if (typeof window === 'undefined') return;
    if (pollTimer) clearTimeout(pollTimer);
    pollTimer = setTimeout(async () => {
        if (typeof document === 'undefined' || !document.hidden) {
            await loadFromDatabase({
                silent: true,
                manual: false,
                syncSettings: false,
                followLatest: true,
            });
        }
        scheduleNextPoll();
    }, REALTIME_POLL_MS);
}

function startRealtimeSync() {
    if (realtimeStarted || typeof window === 'undefined') return;
    realtimeStarted = true;

    scheduleNextPoll();

    const handleVisibilityOrFocus = () => {
        if (typeof document !== 'undefined' && document.hidden) return;
        loadFromDatabase({
            silent: true,
            manual: false,
            syncSettings: false,
            followLatest: true,
        });
        scheduleNextPoll();
    };

    document.addEventListener('visibilitychange', handleVisibilityOrFocus);
    window.addEventListener('focus', handleVisibilityOrFocus);
}

export function hydrateInspectionState(initialData = null) {
    if (initialData) {
        const firstHydrate = !initialized;
        initialized = true;
        applyStatePayload(initialData, {
            syncSettings: firstHydrate,
            followLatest: false,
        });
    } else if (!initialized) {
        initialized = true;
        loadFromDatabase({ silent: false, syncSettings: true, followLatest: false });
    }
    startRealtimeSync();
}

export function useInspectionData(initialData = null) {
    let pageInitial = initialData;
    if (!pageInitial) {
        try {
            pageInitial = usePage()?.props?.initialInspection ?? null;
        } catch {
            pageInitial = null;
        }
    }

    if (pageInitial && !initialized) {
        initialized = true;
        applyStatePayload(pageInitial, { syncSettings: true, followLatest: false });
    } else if (!initialized) {
        initialized = true;
        loadFromDatabase({ silent: false, syncSettings: true, followLatest: false });
    }

    startRealtimeSync();

    const activeCapture = computed(() => {
        return (
            failCartonLogs.value.find((item) => item.id === selectedId.value) ||
            failCartonLogs.value[0] ||
            null
        );
    });

    const operatorFirstName = computed(() => {
        const trimmed = (operatorName.value || 'Operator').trim();
        return trimmed.split(/\s+/)[0] || 'Operator';
    });

    const operatorInitials = computed(() => {
        const parts = (operatorName.value || 'OP').trim().split(/\s+/).filter(Boolean);
        if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
        return `${parts[0][0]}${parts[1][0]}`.toUpperCase();
    });

    const storageStatus = computed(() => {
        const total = Math.max(1, Number(storageTotalGb.value || 32));
        const used = Math.min(total, Math.max(0, Number(storageUsedGb.value || 0)));
        const free = Math.max(0, Number((total - used).toFixed(1)));
        const percent = Math.round((used / total) * 100);
        const threshold = Number(storageWarnThreshold.value || 85);
        const isLow = percent >= threshold;
        const isCritical = percent >= 95;

        return {
            totalGb: Number(total.toFixed(1)),
            usedGb: Number(used.toFixed(1)),
            freeGb: free,
            percent,
            threshold,
            isLow,
            isCritical,
        };
    });

    const notifications = computed(() => {
        const items = [];

        if (notifyStorageLow.value && storageStatus.value.isLow) {
            items.push({
                id: 'raspi-storage-low',
                type: 'storage',
                severity: storageStatus.value.isCritical ? 'critical' : 'warning',
                title: storageStatus.value.isCritical
                    ? 'Penyimpanan Lokal Raspi Kritis!'
                    : 'Penyimpanan Lokal Raspi Hampir Habis',
                detail: `Terpakai ${storageStatus.value.usedGb} GB / ${storageStatus.value.totalGb} GB (${storageStatus.value.percent}%) • Sisa ${storageStatus.value.freeGb} GB`,
                targetNav: 'settings',
            });
        }

        if (notifyOnFail.value) {
            for (const carton of failCartonLogs.value.slice(0, 3)) {
                items.push({
                    id: `fail-${carton.id}`,
                    type: 'fail',
                    severity: 'warning',
                    title: `Kardus FAIL: ${carton.id}`,
                    detail: `${carton.defects.length} temuan (${carton.timestamp})`,
                    cartonId: carton.id,
                    targetNav: 'home',
                });
            }
        }

        return items;
    });

    const cartonStats = computed(() => {
        const passCount = passCartonCount.value;
        const failCount = failCartonLogs.value.length;
        const totalCount = passCount + failCount;
        const passRate = totalCount > 0 ? Math.round((passCount / totalCount) * 100) : 0;

        return {
            totalCartons: totalCount,
            passCartons: passCount,
            failCartons: failCount,
            passRate,
        };
    });

    const filteredFailCartons = computed(() => {
        const raw = searchQuery.value.trim().toLowerCase();
        if (!raw) return failCartonLogs.value;

        const tokens = raw.split(/\s+/).filter(Boolean);

        return failCartonLogs.value.filter((item) => {
            const failStationLabels = [1, 2, 3, 4]
                .filter((stNo) => item[`station_${stNo}`] === 'FAIL')
                .map((stNo) => `st${stNo} st ${stNo} station ${stNo} stasiun ${stNo}`)
                .join(' ');

            const defectText = (item.defects || [])
                .map((d) => `${d.defect_class || ''} ${d.camera || ''} st${d.station_no} station ${d.station_no}`)
                .join(' ');

            const imagePaths = (item.stations || [])
                .map((st) => st.cam1_image_path || '')
                .join(' ');

            const searchable = [
                item.id || '',
                item.date_label || '',
                item.timestamp || '',
                item.inspected_at || '',
                `${item.inference_ms ?? ''} ms`,
                `${item.inference_ms ?? ''}ms`,
                `${(item.defects || []).length} fail`,
                failStationLabels,
                defectText,
                imagePaths,
            ]
                .join(' ')
                .toLowerCase();

            return tokens.every((token) => searchable.includes(token));
        });
    });

    function selectCapture(id) {
        selectedId.value = id;
    }

    function openJsonModal(record = null) {
        jsonModalRecord.value = record || activeCapture.value;
        showJsonModal.value = true;
    }

    function closeJsonModal() {
        showJsonModal.value = false;
    }

    async function reloadJsonData() {
        return loadFromDatabase({
            silent: true,
            manual: true,
            syncSettings: false,
            followLatest: true,
        });
    }

    async function persistSettings() {
        const response = await saveInspectionSettings({
            operatorName: operatorName.value,
            operatorRole: operatorRole.value,
            activeShift: activeShift.value,
            notifyOnFail: notifyOnFail.value,
            notifySound: notifySound.value,
            notifyStorageLow: notifyStorageLow.value,
            storageWarnThreshold: storageWarnThreshold.value,
            storageTotalGb: storageTotalGb.value,
            storageUsedGb: storageUsedGb.value,
        });

        if (Array.isArray(response?.settingLogs)) {
            settingLogs.value = response.settingLogs;
        }

        return response;
    }

    return {
        passCartonCount,
        dailyPassStats,
        failCartonLogs,
        settingLogs,
        selectedId,
        searchQuery,
        lastScanNotice,
        isLoading,
        isRefreshing,
        dbConnected,
        dbError,
        activeCapture,
        cartonStats,
        filteredFailCartons,
        operatorName,
        operatorRole,
        activeShift,
        operatorFirstName,
        operatorInitials,
        notifyOnFail,
        notifySound,
        notifyStorageLow,
        storageWarnThreshold,
        storageTotalGb,
        storageUsedGb,
        storageStatus,
        notifications,
        showJsonModal,
        jsonModalRecord,
        loadFromDatabase,
        selectCapture,
        openJsonModal,
        closeJsonModal,
        reloadJsonData,
        persistSettings,
    };
}
