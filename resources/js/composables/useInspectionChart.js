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

    const chartMode = ref('defect');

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

        const totalDefects = Object.values(counts).reduce((sum, n) => sum + n, 0);
        const maxCount = Math.max(1, ...Object.values(counts));

        return DEFECT_BAR_META.map((meta) => {
            const count = counts[meta.key];
            const sharePct = totalDefects > 0 ? Math.round((count / totalDefects) * 100) : 0;
            return {
                ...meta,
                count,
                sharePct,
                heightPct: count > 0 ? Math.max(28, Math.round((count / maxCount) * 100)) : 22,
                isPeak: count > 0 && count === maxCount,
            };
        });
    });

    const totalDefectCount = computed(() =>
        defectChartData.value.reduce((sum, bar) => sum + bar.count, 0),
    );

    const peakDefectLabel = computed(() => {
        const sorted = [...defectChartData.value].sort((a, b) => b.count - a.count);
        if (!sorted.length || sorted[0].count === 0) return '-';
        return `${sorted[0].fullName} (${sorted[0].count})`;
    });

    const donutMetrics = computed(() => {
        const radius = 44;
        const strokeWidth = 10;
        const circumference = 2 * Math.PI * radius;

        const passCount = cartonStats.value.passCartons;
        let singleFailCount = 0;
        let multiFailCount = 0;

        for (const carton of failCartonLogs.value) {
            const defectLen = (carton.defects || []).length;
            if (defectLen >= 2) multiFailCount += 1;
            else singleFailCount += 1;
        }

        const total = passCount + singleFailCount + multiFailCount;

        const rawItems = [
            {
                key: 'pass',
                label: 'PASS',
                count: passCount,
                stroke: 'url(#ivRatioPassGrad)',
                dotStyle: 'linear-gradient(135deg, #34D399 0%, #059669 100%)',
            },
            {
                key: 'fail_single',
                label: 'FAIL (1 Temuan)',
                count: singleFailCount,
                stroke: '#F59E0B',
                dotStyle: 'linear-gradient(135deg, #FBBF24 0%, #D97706 100%)',
            },
            {
                key: 'fail_multi',
                label: 'FAIL (≥2 Temuan)',
                count: multiFailCount,
                stroke: '#DC2626',
                dotStyle: 'linear-gradient(135deg, #F87171 0%, #DC2626 100%)',
            },
        ];

        const active = rawItems.filter((item) => item.count > 0);
        const segments = [];

        if (active.length === 1 && total > 0) {
            segments.push({
                ...active[0],
                dash: circumference,
                offset: 0,
            });
        } else if (active.length > 1 && total > 0) {
            const gapArc = strokeWidth + 7;
            const totalGap = active.length * gapArc;
            const usableArc = Math.max(20, circumference - totalGap);

            const lengths = active.map((item) =>
                Math.max(4, (item.count / total) * usableArc),
            );
            const sumLen = lengths.reduce((a, b) => a + b, 0);
            const scale = usableArc / sumLen;

            let cursor = gapArc / 2;
            active.forEach((item, idx) => {
                const segLen = Math.max(2, lengths[idx] * scale);
                segments.push({
                    ...item,
                    dash: segLen,
                    offset: -cursor,
                });
                cursor += segLen + gapArc;
            });
        }

        return {
            radius,
            strokeWidth,
            circumference,
            items: rawItems,
            segments,
            failRate: total > 0 ? 100 - cartonStats.value.passRate : 0,
        };
    });

    function setChartMode(mode) {
        chartMode.value = mode;
    }

    return {
        chartMode,
        cartonStats,
        defectChartData,
        totalDefectCount,
        peakDefectLabel,
        donutMetrics,
        setChartMode,
    };
}
