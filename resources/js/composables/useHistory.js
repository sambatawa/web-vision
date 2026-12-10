import { ref, computed } from 'vue';
import { useInspectionData } from './useInspectionData';
import { useNavigation } from './useNavigation';

export function useHistory() {
    const {
        dailyPassStats,
        failCartonLogs,
        selectedId,
        cartonStats,
        filteredFailCartons,
        selectCapture,
        openJsonModal,
        reloadJsonData,
    } = useInspectionData();

    const { navigateTo } = useNavigation();

    const defectFilter = ref('ALL');
    const detailCarton = ref(null);

    const availableDefectClasses = computed(() => {
        const classes = new Set();
        for (const carton of failCartonLogs.value) {
            for (const defect of carton.defects) {
                classes.add(defect.defect_class);
            }
        }
        return ['ALL', ...Array.from(classes)];
    });

    const filterCounts = computed(() => {
        const map = { ALL: filteredFailCartons.value.length };
        for (const cls of availableDefectClasses.value) {
            if (cls === 'ALL') continue;
            map[cls] = filteredFailCartons.value.filter((carton) =>
                carton.defects.some((d) => d.defect_class === cls),
            ).length;
        }
        return map;
    });

    const filteredHistory = computed(() => {
        if (defectFilter.value === 'ALL') return filteredFailCartons.value;
        return filteredFailCartons.value.filter((carton) =>
            carton.defects.some((d) => d.defect_class === defectFilter.value),
        );
    });

    function setDefectFilter(defectClass) {
        defectFilter.value = defectClass;
    }

    function openCartonDetail(carton) {
        detailCarton.value = carton;
    }

    function closeCartonDetail() {
        detailCarton.value = null;
    }

    function inspectInDashboard(cartonId) {
        detailCarton.value = null;
        selectCapture(cartonId);
        navigateTo('home');
    }

    function viewRecordJson(carton) {
        openJsonModal(carton);
    }

    return {
        selectedId,
        defectFilter,
        detailCarton,
        availableDefectClasses,
        filterCounts,
        filteredHistory,
        dailyPassStats,
        summaryStats: cartonStats,
        setDefectFilter,
        openCartonDetail,
        closeCartonDetail,
        inspectInDashboard,
        viewRecordJson,
        reloadJsonData,
    };
}
