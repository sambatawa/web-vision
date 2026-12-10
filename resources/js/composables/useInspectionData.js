import { ref, computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import {
    fetchInspectionState,
    submitCartonInspection,
    saveInspectionSettings,
} from '../services/inspectionApi';

// Shared reactive state — seluruh data dimuat langsung dari Laravel + MySQL
const passCartonCount = ref(0);
const dailyPassStats = ref([]);
const failCartonLogs = ref([]);
const selectedId = ref(null);
const searchQuery = ref('');
const lastScanNotice = ref('');

// Connection & loading state
const isLoading = ref(false);
const dbConnected = ref(false);
const dbError = ref('');

// Pengaturan Umum (Profil Operator, Notifikasi & Storage Lokal Raspi)
const operatorName = ref('Inas Samara');
const operatorRole = ref('Carton Vision Line');
const activeShift = ref('Shift 1 (07:00 - 15:00)');
const notifyOnFail = ref(true);
const notifySound = ref(true);
const notifyStorageLow = ref(true);
const storageWarnThreshold = ref(85);
const storageTotalGb = ref(32);
const storageUsedGb = ref(28.4);

// Shared JSON payload modal state
const showJsonModal = ref(false);
const jsonModalRecord = ref(null);

let initialized = false;
let noticeTimer = null;

function setScanNotice(message) {
    lastScanNotice.value = message;
    if (noticeTimer) clearTimeout(noticeTimer);
    noticeTimer = setTimeout(() => {
        lastScanNotice.value = '';
    }, 3500);
}

function applyStatePayload(data) {
    if (!data) return;

    passCartonCount.value = Number(data.passCartonCount ?? 0);
    dailyPassStats.value = Array.isArray(data.dailyPassStats) ? data.dailyPassStats : [];
    failCartonLogs.value = Array.isArray(data.failCartons) ? data.failCartons : [];

    if (
        !selectedId.value ||
        !failCartonLogs.value.some((item) => item.id === selectedId.value)
    ) {
        selectedId.value = failCartonLogs.value[0]?.id || null;
    }

    if (data.settings) {
        operatorName.value = data.settings.operatorName ?? operatorName.value;
        operatorRole.value = data.settings.operatorRole ?? operatorRole.value;
        activeShift.value = data.settings.activeShift ?? activeShift.value;
        notifyOnFail.value = Boolean(data.settings.notifyOnFail);
        notifySound.value = Boolean(data.settings.notifySound);
        notifyStorageLow.value = Boolean(data.settings.notifyStorageLow);
        storageWarnThreshold.value = Number(
            data.settings.storageWarnThreshold ?? storageWarnThreshold.value,
        );
        storageTotalGb.value = Number(data.settings.storageTotalGb ?? storageTotalGb.value);
        storageUsedGb.value = Number(data.settings.storageUsedGb ?? storageUsedGb.value);
    }

    dbConnected.value = true;
    dbError.value = '';
}

async function loadFromDatabase() {
    isLoading.value = true;
    dbError.value = '';
    try {
        const data = await fetchInspectionState();
        applyStatePayload(data);
    } catch (err) {
        dbConnected.value = false;
        dbError.value = err.message || 'Gagal memuat data dari server';
    } finally {
        isLoading.value = false;
    }
}

export function hydrateInspectionState(initialData) {
    if (initialData) {
        initialized = true;
        applyStatePayload(initialData);
    }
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
        applyStatePayload(pageInitial);
    } else if (!initialized) {
        initialized = true;
        loadFromDatabase();
    }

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
                    detail: `${carton.product} • ${carton.defects.length} temuan (${carton.timestamp})`,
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
        const q = searchQuery.value.trim().toLowerCase();
        if (!q) return failCartonLogs.value;
        return failCartonLogs.value.filter(
            (item) =>
                item.id.toLowerCase().includes(q) ||
                item.product.toLowerCase().includes(q) ||
                (item.stations || []).some(
                    (st) =>
                        st.station_name.toLowerCase().includes(q) ||
                        (st.cam1_image_path && st.cam1_image_path.toLowerCase().includes(q)) ||
                        (st.cam2_image_path && st.cam2_image_path.toLowerCase().includes(q)),
                ) ||
                item.defects.some((d) => d.defect_class.toLowerCase().includes(q)),
        );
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
        try {
            const result = await submitCartonInspection();
            dbConnected.value = true;
            dbError.value = '';

            if (result.status === 'PASS') {
                passCartonCount.value = Number(result.passCartonCount);
                if (Array.isArray(result.dailyPassStats)) {
                    dailyPassStats.value = result.dailyPassStats;
                }
                setScanNotice(
                    `Kardus PASS (${result.product}) — total ${passCartonCount.value} kardus PASS`,
                );
                return result;
            }

            if (result.carton) {
                failCartonLogs.value.unshift(result.carton);
                selectCapture(result.carton.id);
                setScanNotice(
                    `Kardus FAIL ${result.carton.id} ditambahkan (${result.carton.defects.length} temuan FAIL)`,
                );
            }
            return result;
        } catch (err) {
            dbConnected.value = false;
            dbError.value = err.message || 'Gagal menyimpan data';
            setScanNotice(`Error: ${dbError.value}`);
            throw err;
        }
    }

    async function persistSettings() {
        await saveInspectionSettings({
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
    }

    return {
        passCartonCount,
        dailyPassStats,
        failCartonLogs,
        selectedId,
        searchQuery,
        lastScanNotice,
        isLoading,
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
