import { ref, computed, watch } from 'vue';
import { useInspectionData } from './useInspectionData';
import { useNavigation } from './useNavigation';

export function useDashboard() {
    const {
        failCartonLogs,
        selectedId,
        activeCapture,
        cartonStats,
        filteredFailCartons,
        storageStatus,
        notifyStorageLow,
        notifyOnFail,
        dbConnected,
        dbError,
        isLoading,
        selectCapture,
        openJsonModal,
        persistSettings,
    } = useInspectionData();

    const { navigateTo } = useNavigation();

    const selectedStationNo = ref(1);
    const brokenCam1 = ref(false);
    const zoomedView = ref(null);

    function pickDefaultStation(carton) {
        if (!carton || !Array.isArray(carton.stations) || carton.stations.length === 0) {
            return 1;
        }
        const firstFail = carton.stations.find((s) => s.status === 'FAIL');
        return firstFail ? firstFail.station_no : carton.stations[0].station_no;
    }

    watch(
        () => activeCapture.value?.id,
        (nextId, prevId) => {
            if (nextId === prevId && prevId !== undefined) return;
            selectedStationNo.value = pickDefaultStation(activeCapture.value);
            brokenCam1.value = false;
        },
        { immediate: true },
    );

    watch(selectedStationNo, () => {
        brokenCam1.value = false;
    });

    function getTodayDateKey() {
        const now = new Date();
        const y = now.getFullYear();
        const m = String(now.getMonth() + 1).padStart(2, '0');
        const d = String(now.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    const todayDateLabel = computed(() => {
        const now = new Date();
        return now.toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });
    });

    const todayFailCartons = computed(() => {
        const todayKey = getTodayDateKey();
        return filteredFailCartons.value.filter(
            (carton) => String(carton.inspected_at || '').slice(0, 10) === todayKey,
        );
    });

    const latestStations = computed(() => {
        const logs = Array.isArray(failCartonLogs.value) ? failCartonLogs.value : [];
        return [1, 2, 3, 4].map((stationNo) => {
            let latestWithImage = null;
            let latestAny = null;

            for (const carton of logs) {
                const stations = Array.isArray(carton?.stations) ? carton.stations : [];
                const found = stations.find((s) => Number(s.station_no) === stationNo);
                if (!found) continue;

                const enriched = {
                    ...found,
                    carton_id: found.carton_id || carton.id,
                    inference_ms: carton.inference_ms ?? 0,
                };
                if (!latestAny) latestAny = enriched;
                if (found.cam1_image_path) {
                    latestWithImage = enriched;
                    break;
                }
            }

            if (latestWithImage) return latestWithImage;
            if (latestAny) return latestAny;
            return {
                id: `empty-st-${stationNo}`,
                carton_id: activeCapture.value?.id || '-',
                station_no: stationNo,
                station_name: `Station ${stationNo}`,
                status: 'PASS',
                cam1_image_path: null,
                captured_at: null,
                timestamp: '-',
                inference_ms: activeCapture.value?.inference_ms ?? 0,
                defects: [],
            };
        });
    });

    const activeStation = computed(() => {
        return (
            latestStations.value.find((s) => s.station_no === selectedStationNo.value) ||
            latestStations.value[0] ||
            null
        );
    });

    watch(
        () => activeStation.value?.cam1_image_path,
        () => {
            brokenCam1.value = false;
        },
    );

    const zoomedImageBroken = computed(() => {
        if (zoomedView.value === 'cam1') return brokenCam1.value;
        return false;
    });

    const zoomedImagePath = computed(() => {
        if (!activeStation.value) return '';
        if (zoomedView.value === 'cam1') return activeStation.value.cam1_image_path || '';
        return '';
    });

    function handleSelectCapture(id) {
        selectCapture(id);
        brokenCam1.value = false;
    }

    function selectStation(stationNo) {
        selectedStationNo.value = stationNo;
    }

    function openZoom(view) {
        if (view === 'cam1' && !activeStation.value?.cam1_image_path) return;
        zoomedView.value = view;
    }

    function closeZoom() {
        zoomedView.value = null;
    }

    function goToHistory() {
        navigateTo('history');
    }

    function goToSettings() {
        navigateTo('settings');
    }

    return {
        selectedId,
        activeCapture,
        latestStations,
        activeStation,
        selectedStationNo,
        cartonStats,
        filteredFailCartons,
        todayFailCartons,
        todayDateLabel,
        storageStatus,
        notifyStorageLow,
        notifyOnFail,
        dbConnected,
        dbError,
        isLoading,
        brokenCam1,
        zoomedView,
        zoomedImageBroken,
        zoomedImagePath,
        handleSelectCapture,
        selectStation,
        openZoom,
        closeZoom,
        openJsonModal,
        persistSettings,
        goToHistory,
        goToSettings,
    };
}
