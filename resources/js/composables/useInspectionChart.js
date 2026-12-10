import { ref, computed } from 'vue';
import { useInspectionData } from './useInspectionData';

const DEFECT_BAR_META = [
    {
        key: 'biru',
        defectClass: 'Kemasan Biru_FAIL',
        shortLabel: 'Biru',
        fullName: 'Kemasan Biru',
        stationNo: 1,
        stationHint: 'ST 1',
        barClass: 'bg-blue-600 group-hover:bg-blue-700',
        activeBarClass:
            'bg-gradient-to-t from-blue-700 to-blue-500 shadow-[0_6px_14px_rgba(37,99,235,0.32)]',
    },
    {
        key: 'segel',
        defectClass: 'Segel Cacat_FAIL',
        shortLabel: 'Segel',
        fullName: 'Segel Cacat',
        stationNo: 2,
        stationHint: 'ST 2',
        barClass: 'bg-amber-500 group-hover:bg-amber-600',
        activeBarClass:
            'bg-gradient-to-t from-amber-600 to-amber-400 shadow-[0_6px_14px_rgba(245,158,11,0.32)]',
    },
    {
        key: 'robek',
        defectClass: 'Kemasan Robek_FAIL',
        shortLabel: 'Robek',
        fullName: 'Kemasan Robek',
        stationNo: 3,
        stationHint: 'ST 3',
        barClass: 'bg-rose-600 group-hover:bg-rose-700',
        activeBarClass:
            'bg-gradient-to-t from-rose-700 to-rose-500 shadow-[0_6px_14px_rgba(225,29,72,0.32)]',
    },
    {
        key: 'bocor',
        defectClass: 'Kemasan Bocor_FAIL',
        shortLabel: 'Bocor',
        fullName: 'Kemasan Bocor',
        stationNo: 4,
        stationHint: 'ST 4',
        barClass: 'bg-[#FF5A1F] group-hover:bg-[#EA4D14]',
        activeBarClass:
            'bg-gradient-to-t from-[#E04914] to-[#FF7847] shadow-[0_6px_14px_rgba(255,90,31,0.35)]',
    },
];

export function useInspectionChart() {
    const { failCartonLogs, cartonStats } = useInspectionData();

    const chartMode = ref('defect'); // 'defect' | 'ratio'

    const defectChartData = computed(() => {
        const counts = { biru: 0, segel: 0, bocor: 0, robek: 0 };

        for (const carton of failCartonLogs.value) {
            for (const defect of carton.defects || []) {
                const cls = (defect.defect_class || '').toLowerCase();
                if (cls.includes('biru') || Number(defect.station_no) === 1) counts.biru += 1;
                else if (cls.includes('segel') || Number(defect.station_no) === 2) counts.segel += 1;
                else if (cls.includes('robek') || Number(defect.station_no) === 3) counts.robek += 1;
                else if (cls.includes('bocor') || Number(defect.station_no) === 4) counts.bocor += 1;
            }
        }

        const maxCount = Math.max(1, ...Object.values(counts));

        return DEFECT_BAR_META.map((meta) => {
            const count = counts[meta.key];
            return {
                ...meta,
                count,
                heightPct: count > 0 ? Math.max(18, Math.round((count / maxCount) * 100)) : 8,
                isPeak: count > 0 && count === maxCount,
            };
        });
    });

    const peakDefectLabel = computed(() => {
        const sorted = [...defectChartData.value].sort((a, b) => b.count - a.count);
        if (!sorted.length || sorted[0].count === 0) return '-';
        return `${sorted[0].fullName} (${sorted[0].count})`;
    });

    const donutMetrics = computed(() => {
        const radius = 44;
        const circumference = 2 * Math.PI * radius;
        const total = Math.max(1, cartonStats.value.totalCartons);
        const passRatio = cartonStats.value.passCartons / total;
        const failRatio = cartonStats.value.failCartons / total;

        const passDash = passRatio * circumference;
        const failDash = failRatio * circumference;

        return {
            radius,
            circumference,
            passDash,
            failDash,
            passOffset: 0,
            failOffset: -passDash,
            failRate: 100 - cartonStats.value.passRate,
        };
    });

    function setChartMode(mode) {
        chartMode.value = mode;
    }

    return {
        chartMode,
        cartonStats,
        defectChartData,
        peakDefectLabel,
        donutMetrics,
        setChartMode,
    };
}
