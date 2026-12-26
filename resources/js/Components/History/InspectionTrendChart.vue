<script setup>
import { computed } from 'vue';
import { useInspectionTrend } from '@/composables/useInspectionTrend';
import { useLocale } from '@/composables/useLocale';
import TrendLineChart from '@/Components/Common/TrendLineChart.vue';

const { t, locale } = useLocale();

const props = defineProps({
    records: {
        type: Array,
        default: () => [],
    },
    dailyPassStats: {
        type: Array,
        default: () => [],
    },
    activeFilterLabel: {
        type: String,
        default: 'FAIL',
    },
});

const {
    granularity,
    selectedYear,
    selectedMonth,
    availableYears,
    chartSeries,
    seriesData,
    visibleSeries,
    seriesTotals,
    toggleSeries,
} = useInspectionTrend(props);

const localizedSeries = computed(() => {
    const labelMap = {
        normal: t('trend.normalCartons'),
        biru: t('trend.bluePack'),
        segel: t('trend.sealDefect'),
        robek: t('trend.tornPack'),
        bocor: t('trend.leakPack'),
    };
    return chartSeries.map((s) => ({
        ...s,
        label: labelMap[s.key] || s.label,
    }));
});

const selectedMonthValue = computed({
    get() {
        const mm = String(selectedMonth.value + 1).padStart(2, '0');
        return `${selectedYear.value}-${mm}`;
    },
    set(val) {
        if (!val || !val.includes('-')) return;
        const [yStr, mStr] = val.split('-');
        const y = Number(yStr);
        const m = Number(mStr) - 1;
        if (Number.isFinite(y) && Number.isFinite(m) && m >= 0 && m <= 11) {
            selectedYear.value = y;
            selectedMonth.value = m;
        }
    },
});

const periodTotals = computed(() => {
    const totals = seriesTotals.value;
    const totalDefects = (totals.biru || 0) + (totals.segel || 0) + (totals.robek || 0) + (totals.bocor || 0);
    const totalNormal = totals.normal || 0;
    const grandTotal = totalNormal + totalDefects;
    const passPct = grandTotal > 0 ? Math.round((totalNormal / grandTotal) * 100) : 0;
    const failPct = grandTotal > 0 ? 100 - passPct : 0;
    return { grandTotal, totalNormal, totalDefects, passPct, failPct };
});

const summaryBadges = computed(() => {
    const badges = [];
    if (periodTotals.value.totalNormal > 0) {
        badges.push({
            label: `+${periodTotals.value.passPct}% PASS`,
            colorClass: 'text-[#10B981]',
        });
    }
    if (periodTotals.value.totalDefects > 0) {
        badges.push({
            label: `-${periodTotals.value.failPct}% FAIL`,
            colorClass: 'text-[#FF5A1F]',
        });
    }
    return badges;
});
</script>

<template>
    <TrendLineChart
        chart-id="inspection"
        :title="t('trend.title')"
        :total-value="periodTotals.grandTotal"
        :total-unit="locale === 'en' ? 'Total Classes' : 'Total Kelas'"
        :summary-badges="summaryBadges"
        v-model:granularity="granularity"
        v-model:selected-month-value="selectedMonthValue"
        :available-years="availableYears"
        :chart-series="localizedSeries"
        :visible-series="visibleSeries"
        :series-totals="seriesTotals"
        :data-points="seriesData"
        :y-min-max="200"
        :y-step-base="20"
        :aria-label="t('trend.title')"
        @toggle-series="toggleSeries"
    />
</template>
