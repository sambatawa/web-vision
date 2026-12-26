import { ref, computed } from 'vue';
import { useInspectionData } from './useInspectionData';
import { useLocale } from './useLocale';
import { buildDonutMetrics } from '../utils/donutHelpers';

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
    const { t } = useLocale();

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
            const shortMap = {
                biru: t('dashboard.biruShort'),
                segel: t('dashboard.segelShort'),
                robek: t('dashboard.sobekShort'),
                bocor: t('dashboard.bocorShort'),
            };
            const fullMap = {
                biru: t('dashboard.biru'),
                segel: t('dashboard.segel'),
                robek: t('dashboard.sobek'),
                bocor: t('dashboard.bocor'),
            };
            return {
                ...meta,
                shortLabel: shortMap[meta.key] || meta.shortLabel,
                fullName: fullMap[meta.key] || meta.fullName,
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
        const passCount = cartonStats.value.passCartons;
        let singleFailCount = 0;
        let multiFailCount = 0;

        for (const carton of failCartonLogs.value) {
            const defectLen = (carton.defects || []).length;
            if (defectLen >= 2) multiFailCount += 1;
            else singleFailCount += 1;
        }

        const rawItems = [
            {
                key: 'pass',
                label: t('chart.pass'),
                count: passCount,
                stroke: 'url(#ivRatioPassGrad)',
                dotStyle: 'linear-gradient(135deg, #34D399 0%, #059669 100%)',
            },
            {
                key: 'fail_single',
                label: t('chart.failSingle'),
                count: singleFailCount,
                stroke: '#F59E0B',
                dotStyle: 'linear-gradient(135deg, #FBBF24 0%, #D97706 100%)',
            },
            {
                key: 'fail_multi',
                label: t('chart.failMulti'),
                count: multiFailCount,
                stroke: '#DC2626',
                dotStyle: 'linear-gradient(135deg, #F87171 0%, #DC2626 100%)',
            },
        ];

        const metrics = buildDonutMetrics(rawItems, {
            radius: 44,
            strokeWidth: 10,
            gapPadding: 7,
        });

        return {
            ...metrics,
            failRate: metrics.total > 0 ? 100 - cartonStats.value.passRate : 0,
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
