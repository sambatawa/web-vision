<script setup>
import { computed } from 'vue';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { useInspectionTrend } from '../../composables/useInspectionTrend';
import { useTheme } from '../../composables/useTheme';

const { isDark } = useTheme();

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
    chartContainerRef,
    granularity,
    granularityOptions,
    selectedYear,
    selectedMonth,
    monthOptions,
    availableYears,
    canGoPrevMonth,
    canGoNextMonth,
    prevMonth,
    nextMonth,
    chartSeries,
    visibleSeries,
    seriesTotals,
    hoveredIndex,
    PAD,
    svgWidth,
    svgHeight,
    plotHeight,
    yTicks,
    plottedPoints,
    seriesPaths,
    seriesAreaPaths,
    activePoint,
    tooltipStyle,
    shouldShowXLabel,
    getHoverHitWidth,
    toggleSeries,
} = useInspectionTrend(props);

const periodTotals = computed(() => {
    const t = seriesTotals.value;
    const totalDefects = (t.biru || 0) + (t.segel || 0) + (t.robek || 0) + (t.bocor || 0);
    const totalNormal = t.normal || 0;
    const grandTotal = totalNormal + totalDefects;
    const passPct = grandTotal > 0 ? Math.round((totalNormal / grandTotal) * 100) : 0;
    const failPct = grandTotal > 0 ? 100 - passPct : 0;

    return {
        grandTotal,
        totalNormal,
        totalDefects,
        passPct,
        failPct,
    };
});

const activePeakY = computed(() => {
    if (!activePoint.value) return PAD.top;
    let minY = PAD.top + plotHeight;
    for (const s of chartSeries) {
        if (visibleSeries.value[s.key]) {
            const y = activePoint.value.yMap[s.key];
            if (y < minY) minY = y;
        }
    }
    return minY;
});

const activePointTotal = computed(() => {
    if (!activePoint.value) return 0;
    let sum = 0;
    for (const s of chartSeries) {
        if (visibleSeries.value[s.key]) {
            sum += Number(activePoint.value[s.key] || 0);
        }
    }
    return sum;
});
</script>

<template>
    <section
        class="w-full shrink-0 rounded-[22px] border border-[#EFE9E4] bg-[#FAF7F5] p-4 shadow-[0_4px_18px_rgba(16,24,40,0.03)] dark:border-[#262D3D] dark:bg-[#161A22] sm:rounded-[26px] sm:p-6"
    >
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-sm font-semibold tracking-tight text-[#4B5563]">
                        Grafik Inspeksi
                    </h2>
                </div>

                <div class="mt-1.5 flex flex-wrap items-baseline gap-2.5">
                    <span class="text-2xl font-extrabold tracking-tight text-[#111827] sm:text-[28px]">
                        {{ periodTotals.grandTotal }}
                        <span class="text-xs font-semibold text-[#8C93A0]">inspeksi</span>
                    </span>
                    <span
                        v-if="periodTotals.totalNormal > 0"
                        class="text-xs font-bold text-[#10B981]"
                    >
                        +{{ periodTotals.passPct }}% PASS
                    </span>
                    <span
                        v-if="periodTotals.totalDefects > 0"
                        class="text-xs font-bold text-[#FF5A1F]"
                    >
                        -{{ periodTotals.failPct }}% FAIL
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div
                    v-if="granularity === 'daily'"
                    class="flex items-center gap-1 rounded-xl border border-[#ECEEF2] bg-[#FAFAFB] p-1"
                >
                    <button
                        type="button"
                        @click="prevMonth"
                        :disabled="!canGoPrevMonth"
                        title="Bulan sebelumnya"
                        aria-label="Bulan sebelumnya"
                        class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-600 transition hover:bg-white hover:text-[#111827] disabled:cursor-not-allowed disabled:opacity-35"
                    >
                        <ChevronLeft :size="15" />
                    </button>

                    <select
                        id="trend-month-select"
                        name="trend_month"
                        v-model.number="selectedMonth"
                        @change="hoveredIndex = null"
                        aria-label="Pilih bulan"
                        class="no-native-arrow rounded-lg bg-white px-2.5 py-1 text-xs font-semibold text-[#111827] outline-none transition hover:bg-slate-50 focus:ring-1 focus:ring-[#FF5A1F]"
                    >
                        <option v-for="m in monthOptions" :key="m.value" :value="m.value">
                            {{ m.label }}
                        </option>
                    </select>

                    <select
                        id="trend-year-select"
                        name="trend_year"
                        v-model.number="selectedYear"
                        @change="hoveredIndex = null"
                        aria-label="Pilih tahun"
                        class="no-native-arrow rounded-lg bg-white px-2 py-1 text-xs font-semibold text-[#111827] outline-none transition hover:bg-slate-50 focus:ring-1 focus:ring-[#FF5A1F]"
                    >
                        <option v-for="y in availableYears" :key="y" :value="y">
                            {{ y }}
                        </option>
                    </select>

                    <button
                        type="button"
                        @click="nextMonth"
                        :disabled="!canGoNextMonth"
                        title="Bulan berikutnya"
                        aria-label="Bulan berikutnya"
                        class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-600 transition hover:bg-white hover:text-[#111827] disabled:cursor-not-allowed disabled:opacity-35"
                    >
                        <ChevronRight :size="15" />
                    </button>
                </div>

                <div class="flex items-center gap-1.5">
                    <button
                        v-for="opt in granularityOptions"
                        :key="opt.key"
                        type="button"
                        @click="
                            granularity = opt.key;
                            hoveredIndex = null;
                        "
                        :class="[
                            'rounded-xl border px-3.5 py-1.5 text-xs font-semibold transition',
                            granularity === opt.key
                                ? 'border-[#FF5A1F] bg-[#FF5A1F] text-white shadow-[0_6px_14px_rgba(255,90,31,0.28)]'
                                : 'border-[#ECEEF2] bg-white text-[#6B7280] hover:border-[#D1D5DB] hover:text-[#111827]',
                        ]"
                    >
                        {{ opt.label }}
                    </button>
                </div>
            </div>
        </div>

        <div
            ref="chartContainerRef"
            class="relative mt-5 w-full select-none"
            @mouseleave="hoveredIndex = null"
        >
            <Transition name="iv-pop">
                <div
                    v-if="activePoint"
                    :style="tooltipStyle"
                    class="pointer-events-none absolute top-1 z-10 w-max max-w-[calc(100vw-3rem)] -translate-x-1/2 rounded-[14px] border border-white/10 bg-[#2D313E] px-3.5 py-2.5 text-xs text-white shadow-[0_12px_28px_rgba(17,24,39,0.28)]"
                >
                    <div class="flex items-baseline justify-between gap-4 whitespace-nowrap">
                        <p class="text-sm font-extrabold tracking-tight text-white">
                            {{ activePointTotal }}
                            <span class="text-[10px] font-medium text-slate-300">total</span>
                        </p>
                        <p class="text-[11px] font-medium text-slate-400">
                            {{ activePoint.fullLabel }}
                        </p>
                    </div>
                    <div class="mt-2 grid grid-cols-1 gap-x-4 gap-y-1.5 whitespace-nowrap border-t border-white/10 pt-2 sm:grid-cols-2 sm:gap-y-1">
                        <span
                            v-for="s in chartSeries"
                            :key="`tip-${s.key}`"
                            v-show="visibleSeries[s.key]"
                            class="flex items-center justify-between gap-2 text-[11px] text-slate-200 sm:justify-start sm:gap-1.5"
                        >
                            <span class="flex items-center gap-1.5">
                                <span
                                    class="h-2 w-2 shrink-0 rounded-full"
                                    :style="{ backgroundColor: s.color }"
                                />
                                <span>{{ s.label }}:</span>
                            </span>
                            <strong class="font-bold text-white">{{ activePoint[s.key] }}</strong>
                        </span>
                    </div>
                </div>
            </Transition>

            <svg
                :key="granularity === 'daily' ? `daily-${selectedYear}-${selectedMonth}` : granularity"
                :viewBox="`0 0 ${svgWidth} ${svgHeight}`"
                :height="svgHeight"
                class="block w-full overflow-visible"
                role="img"
                aria-label="Grafik inspeksi kardus normal dan 4 jenis defect per hari, bulan, dan tahun"
            >
                <defs>
                    <linearGradient
                        v-for="s in chartSeries"
                        :key="`grad-${s.key}`"
                        :id="`seriesArea-${s.key}`"
                        x1="0"
                        y1="0"
                        x2="0"
                        y2="1"
                    >
                        <stop offset="0%" :stop-color="s.color" stop-opacity="0.18" />
                        <stop offset="100%" :stop-color="s.color" stop-opacity="0.0" />
                    </linearGradient>

                    <linearGradient id="ivHoverBeam" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#FF5A1F" :stop-opacity="isDark ? '0.32' : '0.28'" />
                        <stop offset="70%" stop-color="#FF5A1F" :stop-opacity="isDark ? '0.12' : '0.10'" />
                        <stop offset="100%" stop-color="#FF5A1F" stop-opacity="0.0" />
                    </linearGradient>
                </defs>

                <g v-for="pt in plottedPoints" :key="`vgrid-${pt.key}`">
                    <line
                        v-if="shouldShowXLabel(pt.idx, plottedPoints.length)"
                        :x1="pt.x"
                        :x2="pt.x"
                        :y1="PAD.top"
                        :y2="PAD.top + plotHeight"
                        :stroke="isDark ? '#1E2430' : '#EFE9E4'"
                        stroke-width="1"
                    />
                </g>

                <g v-for="tick in yTicks" :key="`y-${tick.val}`">
                    <line
                        :x1="PAD.left"
                        :x2="svgWidth - PAD.right"
                        :y1="tick.y"
                        :y2="tick.y"
                        :stroke="isDark ? '#262D3D' : '#EBE4DF'"
                        stroke-width="1"
                    />
                    <text
                        :x="PAD.left - 10"
                        :y="tick.y + 4"
                        text-anchor="end"
                        :fill="isDark ? '#8B95A7' : '#9CA3AF'"
                        font-size="11"
                        font-weight="500"
                    >
                        {{ tick.val }}
                    </text>
                </g>

                <rect
                    v-if="activePoint"
                    :x="activePoint.x - 14"
                    :y="Math.max(PAD.top - 6, activePeakY - 14)"
                    width="28"
                    :height="Math.max(16, PAD.top + plotHeight - Math.max(PAD.top - 6, activePeakY - 14))"
                    rx="14"
                    fill="url(#ivHoverBeam)"
                    class="transition-all duration-150"
                />

                <path
                    v-for="s in chartSeries"
                    :key="`area-${s.key}`"
                    v-show="visibleSeries[s.key] && seriesAreaPaths[s.key]"
                    :d="seriesAreaPaths[s.key]"
                    :fill="`url(#seriesArea-${s.key})`"
                    class="iv-area-fade"
                />

                <path
                    v-for="(s, idx) in chartSeries"
                    :key="`line-${s.key}`"
                    v-show="visibleSeries[s.key] && seriesPaths[s.key]"
                    :d="seriesPaths[s.key]"
                    pathLength="1"
                    :style="{ animationDelay: `${idx * 70}ms` }"
                    fill="none"
                    :stroke="s.color"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="iv-line-draw"
                />

                <g v-for="pt in plottedPoints" :key="pt.key">
                    <circle
                        v-for="s in chartSeries"
                        :key="`pt-${pt.key}-${s.key}`"
                        v-show="visibleSeries[s.key] && (pt[s.key] > 0 || hoveredIndex === pt.idx)"
                        :cx="pt.x"
                        :cy="pt.yMap[s.key]"
                        :r="hoveredIndex === pt.idx ? 5.5 : 3"
                        :fill="hoveredIndex === pt.idx && pt.yMap[s.key] === activePeakY ? '#FF5A1F' : (pt[s.key] > 0 || hoveredIndex === pt.idx ? s.color : isDark ? '#475569' : '#CBD5E1')"
                        :stroke="isDark ? '#161A22' : '#FFFFFF'"
                        stroke-width="2"
                        class="transition-all duration-150"
                    />

                    <circle
                        v-if="hoveredIndex === pt.idx"
                        :cx="pt.x"
                        :cy="activePeakY"
                        r="2"
                        fill="#FFFFFF"
                        class="pointer-events-none"
                    />

                    <text
                        v-if="shouldShowXLabel(pt.idx, plottedPoints.length)"
                        :x="pt.x"
                        :y="svgHeight - 10"
                        text-anchor="middle"
                        :fill="hoveredIndex === pt.idx ? (isDark ? '#F3F4F6' : '#111827') : (isDark ? '#8B95A7' : '#9CA3AF')"
                        :font-weight="hoveredIndex === pt.idx ? '700' : '500'"
                        font-size="11"
                    >
                        {{ pt.label }}
                    </text>

                    <rect
                        :x="pt.x - getHoverHitWidth(plottedPoints.length) / 2"
                        :y="PAD.top"
                        :width="getHoverHitWidth(plottedPoints.length)"
                        :height="plotHeight + PAD.bottom"
                        fill="transparent"
                        class="cursor-pointer"
                        @mouseenter="hoveredIndex = pt.idx"
                    />
                </g>
            </svg>
        </div>

        <div
            class="mt-3 flex flex-wrap items-center justify-between gap-x-5 gap-y-2 border-t border-[#ECEEF2] pt-3.5"
        >
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <button
                    v-for="s in chartSeries"
                    :key="s.key"
                    type="button"
                    :title="`Klik untuk tampilkan/sembunyikan ${s.label} (${s.stationHint})`"
                    @click="toggleSeries(s.key)"
                    :class="[
                        'group inline-flex items-center gap-2 text-xs transition',
                        visibleSeries[s.key]
                            ? 'text-[#4B5563] hover:text-[#111827]'
                            : 'text-[#9CA3AF] opacity-45 hover:opacity-80',
                    ]"
                >
                    <span
                        class="h-2.5 w-2.5 shrink-0 rounded-full transition-transform group-hover:scale-110"
                        :style="{ backgroundColor: visibleSeries[s.key] ? s.color : '#CBD5E1' }"
                    />
                    <span
                        :class="[
                            'hidden font-medium sm:inline',
                            !visibleSeries[s.key] ? 'line-through' : '',
                        ]"
                    >
                        {{ s.label }}
                    </span>
                    <span class="text-[11px] font-semibold text-[#8C93A0] sm:font-normal">
                        {{ s.stationHint }}
                    </span>
                    <span class="font-mono text-xs font-bold text-[#111827]">
                        {{ seriesTotals[s.key] }}
                    </span>
                </button>
            </div>
        </div>
    </section>
</template>
