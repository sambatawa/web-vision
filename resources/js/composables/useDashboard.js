import { ref, computed, watch } from 'vue';
import { useInspectionData } from './useInspectionData';
import { useNavigation } from './useNavigation';

export function useDashboard() {
    const {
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
        reloadJsonData,
        persistSettings,
    } = useInspectionData();

    const { navigateTo } = useNavigation();

    const selectedStationNo = ref(1);
    const brokenCam1 = ref(false);
    const brokenCam2 = ref(false);
    const zoomedView = ref(null); // 'cam1' | 'cam2' | null

    function pickDefaultStation(carton) {
        if (!carton || !Array.isArray(carton.stations) || carton.stations.length === 0) {
            return 1;
        }
        const firstFail = carton.stations.find((s) => s.status === 'FAIL');
        return firstFail ? firstFail.station_no : carton.stations[0].station_no;
    }

    watch(
        activeCapture,
        (carton) => {
            selectedStationNo.value = pickDefaultStation(carton);
            brokenCam1.value = false;
            brokenCam2.value = false;
        },
        { immediate: true },
    );

    watch(selectedStationNo, () => {
        brokenCam1.value = false;
        brokenCam2.value = false;
    });

    const activeStation = computed(() => {
        if (!activeCapture.value || !Array.isArray(activeCapture.value.stations)) return null;
        return (
            activeCapture.value.stations.find((s) => s.station_no === selectedStationNo.value) ||
            activeCapture.value.stations[0] ||
            null
        );
    });

    const zoomedImageBroken = computed(() => {
        if (zoomedView.value === 'cam1') return brokenCam1.value;
        if (zoomedView.value === 'cam2') return brokenCam2.value;
        return false;
    });

    const zoomedImagePath = computed(() => {
        if (!activeStation.value) return '';
        if (zoomedView.value === 'cam1') return activeStation.value.cam1_image_path || '';
        if (zoomedView.value === 'cam2') return activeStation.value.cam2_image_path || '';
        return '';
    });

    function handleSelectCapture(id) {
        selectCapture(id);
        brokenCam1.value = false;
        brokenCam2.value = false;
    }

    function selectStation(stationNo) {
        selectedStationNo.value = stationNo;
    }

    function openZoom(view) {
        if (view === 'cam1' && !activeStation.value?.cam1_image_path) return;
        if (view === 'cam2' && !activeStation.value?.cam2_image_path) return;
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
        activeStation,
        selectedStationNo,
        cartonStats,
        filteredFailCartons,
        storageStatus,
        notifyStorageLow,
        notifyOnFail,
        dbConnected,
        dbError,
        isLoading,
        brokenCam1,
        brokenCam2,
        zoomedView,
        zoomedImageBroken,
        zoomedImagePath,
        handleSelectCapture,
        selectStation,
        openZoom,
        closeZoom,
        openJsonModal,
        reloadJsonData,
        persistSettings,
        goToHistory,
        goToSettings,
    };
}
