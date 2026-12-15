<script setup>
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { useInspectionTrend } from '../../composables/useInspectionTrend';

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
</script>

<template>
    <section
        class="w-full shrink-0 rounded-[26px] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:p-6"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-semibold tracking-tight text-[#111827]">
                        Grafik Inspeksi
                    </h2>
                    <span
                        class="inline-flex rounded-full bg-[#FFF0EA] px-2.5 py-0.5 text-xs font-bold text-[#FF5A1F]"
                    >
                        {{ activeFilterLabel }}
                    </span>
                </div>

                <p class="mt-1 text-xs text-[#8C93A0]">
                    Perbandingan jumlah kardus normal dan empat jenis defect berdasarkan periode
                    waktu.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div
                    v-if="granularity === 'daily'"
                    class="flex items-center gap-1 rounded-full bg-[#F5F6F8] p-1"
                >
                    <button
                        type="button"
                        @click="prevMonth"
                        title="Bulan sebelumnya"
                        aria-label="Bulan sebelumnya"
                        class="flex h-7 w-7 items-center justify-center rounded-full text-slate-600 transition hover:bg-white hover:text-[#111827] hover:shadow-xs"
                    >
                        <ChevronLeft :size="15" />
                    </button>

                    <select
                        v-model.number="selectedMonth"
                        @change="hoveredIndex = null"
                        aria-label="Pilih bulan"
                        class="no-native-arrow rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-[#111827] shadow-2xs outline-none transition hover:bg-slate-50 focus:ring-1 focus:ring-[#FF5A1F]"
                    >
                        <option v-for="m in monthOptions" :key="m.value" :value="m.value">
                            {{ m.label }}
                        </option>
                    </select>

                    <select
                        v-model.number="selectedYear"
                        @change="hoveredIndex = null"
                        aria-label="Pilih tahun"
                        class="no-native-arrow rounded-full bg-white px-2 py-1 text-xs font-semibold text-[#111827] shadow-2xs outline-none transition hover:bg-slate-50 focus:ring-1 focus:ring-[#FF5A1F]"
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
                        class="flex h-7 w-7 items-center justify-center rounded-full text-slate-600 transition hover:bg-white hover:text-[#111827] hover:shadow-xs disabled:cursor-not-allowed disabled:opacity-35 disabled:hover:bg-transparent disabled:hover:text-slate-600 disabled:hover:shadow-none"
                    >
                        <ChevronRight :size="15" />
                    </button>
                </div>

                <div class="flex items-center gap-1 rounded-full bg-[#F5F6F8] p-1">
                    <button
                        v-for="opt in granularityOptions"
                        :key="opt.key"
                        type="button"
                        @click="
                            granularity = opt.key;
                            hoveredIndex = null;
                        "
                        :class="[
                            'rounded-full px-3 py-1.5 text-xs font-semibold transition',
                            granularity === opt.key
                                ? 'bg-[#111827] text-white shadow-sm'
                                : 'text-slate-600 hover:text-slate-900',
                        ]"
                    >
                        {{ opt.label }}
                    </button>
                </div>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
            <button
                v-for="s in chartSeries"
                :key="s.key"
                type="button"
                :title="`${s.label} (${s.stationHint})`"
                @click="toggleSeries(s.key)"
                :class="[
                    'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 font-semibold transition sm:px-3',
                    visibleSeries[s.key]
                        ? `${s.pillBg} ${s.pillText}`
                        : 'bg-[#F5F6F8] text-[#8C93A0] opacity-55 hover:opacity-100',
                ]"
            >
                <span :class="['h-2 w-2 rounded-full', s.dotClass]" />
                <span class="hidden sm:inline">{{ s.label }}</span>
                <span class="text-[11px] font-semibold sm:text-[10px] sm:font-normal sm:opacity-75">
                    <span class="hidden sm:inline">(</span>{{ s.stationHint }}<span class="hidden sm:inline">)</span>
                </span>
                <span class="rounded-full bg-white/85 px-1.5 py-0.5 text-[10px] font-bold text-[#111827]">
                    {{ seriesTotals[s.key] }}
                </span>
            </button>
        </div>

        <div
            ref="chartContainerRef"
            class="relative mt-4 w-full select-none"
            @mouseleave="hoveredIndex = null"
        >
            <Transition name="iv-pop">
                <div
                    v-if="activePoint"
                    :style="tooltipStyle"
                    class="pointer-events-none absolute top-0 z-10 -translate-x-1/2 rounded-2xl bg-[#111827] px-3.5 py-2.5 text-xs text-white shadow-[0_10px_24px_rgba(17,24,39,0.22)]"
                >
                    <p class="font-semibold text-white">{{ activePoint.fullLabel }}</p>
                    <div class="mt-1.5 grid grid-cols-2 gap-x-4 gap-y-1 whitespace-nowrap">
                        <span
                            v-for="s in chartSeries"
                            :key="`tip-${s.key}`"
                            v-show="visibleSeries[s.key]"
                            class="flex items-center gap-1.5 text-[11px] text-slate-200"
                        >
                            <span
                                class="h-2 w-2 rounded-full"
                                :style="{ backgroundColor: s.color }"
                            />
                            <span>{{ s.label }}:</span>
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
                </defs>

                <g v-for="tick in yTicks" :key="`y-${tick.val}`">
                    <line
                        :x1="PAD.left"
                        :x2="svgWidth - PAD.right"
                        :y1="tick.y"
                        :y2="tick.y"
                        stroke="#E5E7EB"
                        stroke-width="1"
                        :stroke-dasharray="tick.val === 0 ? '' : '4 4'"
                    />
                    <text
                        :x="PAD.left - 10"
                        :y="tick.y + 4"
                        text-anchor="end"
                        fill="#8C93A0"
                        font-size="11"
                        font-weight="500"
                    >
                        {{ tick.val }}
                    </text>
                </g>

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

                <line
                    v-if="activePoint"
                    :x1="activePoint.x"
                    :x2="activePoint.x"
                    :y1="PAD.top"
                    :y2="PAD.top + plotHeight"
                    stroke="#CBD5E1"
                    stroke-width="1.25"
                    stroke-dasharray="3 3"
                />

                <g v-for="pt in plottedPoints" :key="pt.key">
                    <circle
                        v-for="s in chartSeries"
                        :key="`pt-${pt.key}-${s.key}`"
                        v-show="visibleSeries[s.key] && (pt[s.key] > 0 || hoveredIndex === pt.idx)"
                        :cx="pt.x"
                        :cy="pt.yMap[s.key]"
                        :r="hoveredIndex === pt.idx ? 5.5 : 3.5"
                        :fill="pt[s.key] > 0 || hoveredIndex === pt.idx ? s.color : '#CBD5E1'"
                        stroke="#FFFFFF"
                        stroke-width="2"
                        class="transition-all duration-150"
                    />

                    <text
                        v-if="shouldShowXLabel(pt.idx, plottedPoints.length)"
                        :x="pt.x"
                        :y="svgHeight - 10"
                        text-anchor="middle"
                        :fill="hoveredIndex === pt.idx ? '#111827' : '#8C93A0'"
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
    </section>
</template>
