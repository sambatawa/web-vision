<script setup>
import { ref, computed } from 'vue';
import { ArrowUpRight, BarChart3, PieChart } from 'lucide-vue-next';
import { useInspectionChart } from '../../composables/useInspectionChart';
import { useTheme } from '../../composables/useTheme';
import { useLocale } from '../../composables/useLocale';

const props = defineProps({
    activeStationNo: {
        type: Number,
        default: 1,
    },
});

const emit = defineEmits(['select-station']);

const { isDark } = useTheme();
const { t } = useLocale();
const {
    chartMode,
    cartonStats,
    defectChartData,
    totalDefectCount,
    peakDefectLabel,
    donutMetrics,
    setChartMode,
} = useInspectionChart();

const hoveredStationNo = ref(null);

const peakStationNo = computed(() => {
    const peak = defectChartData.value.find((bar) => bar.isPeak);
    return peak ? peak.stationNo : (defectChartData.value[0]?.stationNo ?? 1);
});

const focusedStationNo = computed(() => hoveredStationNo.value ?? peakStationNo.value);

const focusedBar = computed(() => {
    return (
        defectChartData.value.find((bar) => bar.stationNo === focusedStationNo.value) ||
        defectChartData.value[0] ||
        null
    );
});

const tooltipPositionStyle = computed(() => {
    const idx = defectChartData.value.findIndex((bar) => bar.stationNo === focusedStationNo.value);
    if (idx <= 0) return { left: '12px' };
    if (idx === 1) return { left: '37.5%', transform: 'translateX(-50%)' };
    if (idx === 2) return { left: '62.5%', transform: 'translateX(-50%)' };
    return { right: '12px' };
});
</script>

<template>
    <div
        class="shrink-0 rounded-[26px] bg-[#FAF7F5] p-5 shadow-[0_1px_2px_rgba(16,24,40,0.03)] dark:bg-[#161A22] sm:p-6"
    >
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-semibold leading-tight tracking-tight text-[#111827] sm:text-lg">
                    {{ t('chart.title') }}
                </h2>
                <p class="mt-0.5 text-[11px] text-[#8C93A0]">
                    {{ t('chart.subtitle') }}
                </p>
            </div>

            <div class="flex items-center rounded-full bg-[#F5F6F8] p-1">
                <button
                    @click="setChartMode('defect')"
                    :class="[
                        'flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-semibold transition',
                        chartMode === 'defect'
                            ? 'bg-[#111827] text-white shadow-sm'
                            : 'text-slate-600 hover:text-slate-900',
                    ]"
                >
                    <BarChart3 :size="12" />
                    <span>{{ t('chart.modeDefect') }}</span>
                </button>
                <button
                    @click="setChartMode('ratio')"
                    :class="[
                        'flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-semibold transition',
                        chartMode === 'ratio'
                            ? 'bg-[#111827] text-white shadow-sm'
                            : 'text-slate-600 hover:text-slate-900',
                    ]"
                >
                    <PieChart :size="12" />
                    <span>{{ t('chart.modeRatio') }}</span>
                </button>
            </div>
        </div>

        <div class="mt-4 flex items-center gap-4">
            <div class="flex items-baseline gap-1.5">
                <span class="text-2xl font-extrabold tracking-tight text-[#111827]">
                    {{ cartonStats.totalCartons }}
                </span>
                <span class="text-xs font-medium text-[#8C93A0]">{{ t('chart.cartons') }}</span>
            </div>
            <span class="h-5 w-px bg-[#ECEEF2]" />
            <div class="flex items-baseline gap-1.5">
                <span class="text-2xl font-extrabold tracking-tight text-[#FF5A1F]">
                    {{ totalDefectCount }}
                </span>
                <span class="text-xs font-medium text-[#8C93A0]">{{ t('chart.findings') }}</span>
            </div>
        </div>

        <Transition name="iv-tab" mode="out-in">
            <div v-if="chartMode === 'defect'" key="defect" class="mt-3">
                <div
                    class="relative rounded-[22px] bg-[#FAF7F5] px-3 pb-3 pt-14 dark:bg-[#1A1F29]"
                    @mouseleave="hoveredStationNo = null"
                >
                    <div
                        v-if="focusedBar"
                        :style="tooltipPositionStyle"
                        class="pointer-events-none absolute top-2.5 z-10 transition-all duration-200"
                    >
                        <Transition name="iv-tab" mode="out-in">
                            <div
                                :key="focusedBar.key"
                                class="flex items-center gap-2 rounded-[16px] border border-[#ECEEF2] bg-white px-3 py-1.5 shadow-[0_8px_20px_rgba(16,24,40,0.08)]"
                            >
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#FFF0EA] text-[#FF5A1F]"
                                >
                                    <ArrowUpRight :size="13" :stroke-width="2.4" />
                                </span>
                                <div class="whitespace-nowrap leading-tight">
                                    <p class="text-xs font-extrabold text-[#111827]">
                                        {{ focusedBar.count }}
                                        <span class="text-[10px] font-semibold text-[#8C93A0]">{{ t('chart.findings') }}</span>
                                    </p>
                                    <p class="text-[10px] font-bold text-[#FF5A1F]">
                                        {{ focusedBar.sharePct }}% - {{ focusedBar.stationHint }}
                                    </p>
                                </div>
                            </div>
                        </Transition>
                    </div>

                    <div class="relative grid h-40 grid-cols-4 items-end gap-2.5 pt-2">
                        <div
                            v-for="(bar, idx) in defectChartData"
                            :key="bar.key"
                            @mouseenter="hoveredStationNo = bar.stationNo"
                            :title="`${bar.fullName} (${bar.stationHint}): ${bar.count} temuan (${bar.sharePct}%)`"
                            :class="[
                                'group relative flex h-full flex-col items-center justify-end gap-2',
                                idx < defectChartData.length - 1
                                    ? 'after:pointer-events-none after:absolute after:-right-1.5 after:bottom-7 after:top-1 after:border-r after:border-dashed after:border-[#E6DCD6] dark:after:border-[#2A3244]'
                                    : '',
                            ]"
                        >
                            <div class="flex h-28 w-full items-end justify-center px-1">
                                <div
                                    :style="{
                                        height: `${bar.heightPct}%`,
                                        animationDelay: `${idx * 65}ms`,
                                    }"
                                    :class="[
                                        'iv-bar-grow relative flex w-full max-w-[54px] flex-col items-center justify-between overflow-hidden rounded-[18px] py-2 transition-all duration-300',
                                        focusedStationNo === bar.stationNo
                                            ? 'bg-gradient-to-b from-[#FF5A1F] via-[#FF7442] to-[#FFA07A] text-white shadow-[0_10px_22px_rgba(255,90,31,0.34)]'
                                            : 'bg-[#F0E6DF] text-[#374151] group-hover:bg-[#E7D8CE] dark:bg-[#252C3B] dark:text-[#CBD5E1] dark:group-hover:bg-[#2E374A]',
                                    ]"
                                >
                                    <span
                                        v-if="focusedStationNo === bar.stationNo"
                                        class="pointer-events-none absolute inset-0 opacity-20"
                                        style="
                                            background-image: repeating-linear-gradient(
                                                -45deg,
                                                #ffffff 0px,
                                                #ffffff 3px,
                                                transparent 3px,
                                                transparent 8px
                                            );
                                        "
                                    />

                                    <span
                                        v-if="focusedStationNo === bar.stationNo"
                                        class="relative z-10 h-4 w-4 rounded-full border-[3px] border-white bg-transparent shadow-xs"
                                    />
                                    <span v-else class="h-1" />

                                    <span
                                        :class="[
                                            'relative z-10 text-[11px] font-bold leading-none',
                                            focusedStationNo === bar.stationNo
                                                ? 'text-white'
                                                : 'text-[#374151] dark:text-[#CBD5E1]',
                                        ]"
                                    >
                                        {{ bar.sharePct }}%
                                    </span>
                                </div>
                            </div>

                            <div class="flex flex-col items-center leading-tight">
                                <span
                                    :class="[
                                        'text-[11px] font-bold transition',
                                        focusedStationNo === bar.stationNo
                                            ? 'text-[#FF5A1F]'
                                            : 'text-[#4B5563] group-hover:text-[#111827]',
                                    ]"
                                >
                                    {{ bar.shortLabel }}
                                </span>
                                <span class="text-[9px] font-medium text-[#8C93A0]">
                                    {{ bar.stationHint }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between text-xs text-[#8C93A0]">
                    <span>{{ t('chart.peakDefect') }}</span>
                    <span class="font-semibold text-[#111827]">{{ peakDefectLabel }}</span>
                </div>
            </div>

            <div v-else key="ratio" class="mt-3">
                <div class="flex items-center gap-5 rounded-[22px] bg-[#FAF7F5] px-5 py-5 dark:bg-[#1A1F29]">
                    <div class="relative flex h-32 w-32 shrink-0 items-center justify-center">
                        <svg class="h-full w-full -rotate-90 overflow-visible" viewBox="0 0 110 110">
                            <defs>
                                <linearGradient id="ivRatioPassGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#34D399" />
                                    <stop offset="100%" stop-color="#059669" />
                                </linearGradient>
                            </defs>

                            <circle
                                cx="55"
                                cy="55"
                                :r="donutMetrics.radius"
                                fill="none"
                                :stroke="isDark ? '#262D3D' : '#EDEAE7'"
                                :stroke-width="donutMetrics.strokeWidth"
                            />

                            <circle
                                v-for="seg in donutMetrics.segments"
                                :key="seg.key"
                                cx="55"
                                cy="55"
                                :r="donutMetrics.radius"
                                fill="none"
                                :stroke="seg.stroke"
                                :stroke-width="donutMetrics.strokeWidth"
                                stroke-linecap="round"
                                :stroke-dasharray="`${seg.dash} ${donutMetrics.circumference}`"
                                :stroke-dashoffset="seg.offset"
                                class="transition-all duration-500"
                            />
                        </svg>

                        <div class="absolute text-center leading-tight">
                            <p class="text-2xl font-bold tracking-tight text-[#111827]">
                                {{ cartonStats.passRate }}%
                            </p>
                            <p class="mt-0.5 text-[11px] font-medium text-[#9CA3AF]">pass</p>
                        </div>
                    </div>

                    <div class="min-w-0 flex-1 divide-y divide-[#ECEEF2]">
                        <div
                            v-for="item in donutMetrics.items"
                            :key="item.key"
                            class="flex items-center justify-between gap-2 py-2.5 first:pt-0 last:pb-0"
                        >
                            <div class="flex min-w-0 items-center gap-2.5">
                                <span
                                    class="h-3 w-3 shrink-0 rounded-full shadow-2xs"
                                    :style="{ background: item.dotStyle }"
                                />
                                <span class="truncate text-xs font-medium text-[#6B7280]">
                                    {{ item.label }}
                                </span>
                            </div>
                            <span class="text-sm font-bold text-[#111827]">
                                {{ item.count }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between text-xs text-[#8C93A0]">
                    <span>Rasio kelolosan lini</span>
                    <span class="font-semibold text-emerald-700">{{ cartonStats.passRate }}% Lolos</span>
                </div>
            </div>
        </Transition>
    </div>
</template>
