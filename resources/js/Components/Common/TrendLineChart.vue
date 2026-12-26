<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { useTheme } from '@/composables/useTheme';
import { useLocale } from '@/composables/useLocale';
import MonthPickerPopover from '@/Components/Common/MonthPickerPopover.vue';

const props = defineProps({
    chartId: {
        type: String,
        default: 'trend',
    },
    title: {
        type: String,
        required: true,
    },
    totalValue: {
        type: Number,
        default: 0,
    },
    totalUnit: {
        type: String,
        default: '',
    },
    summaryBadges: {
        type: Array,
        default: () => [],
    },
    granularity: {
        type: String,
        default: 'daily',
    },
    selectedMonthValue: {
        type: String,
        required: true,
    },
    availableYears: {
        type: Array,
        default: () => [new Date().getFullYear()],
    },
    chartSeries: {
        type: Array,
        required: true,
    },
    visibleSeries: {
        type: Object,
        required: true,
    },
    seriesTotals: {
        type: Object,
        required: true,
    },
    dataPoints: {
        type: Array,
        default: () => [],
    },
    yMinMax: {
        type: Number,
        default: 200,
    },
    yStepBase: {
        type: Number,
        default: 20,
    },
    ariaLabel: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['update:granularity', 'update:selectedMonthValue', 'toggle-series']);

const { isDark } = useTheme();
const { t } = useLocale();

const chartContainerRef = ref(null);
const svgWidth = ref(860);
const svgHeight = 250;
const PAD = { top: 26, right: 20, bottom: 32, left: 42 };
const plotHeight = svgHeight - PAD.top - PAD.bottom;
const hoveredIndex = ref(null);

const granularityOptions = computed(() => [
    { key: 'daily', label: t('history.daily') },
    { key: 'monthly', label: t('history.monthly') },
    { key: 'yearly', label: t('history.yearly') },
]);

const monthModel = computed({
    get: () => props.selectedMonthValue,
    set: (val) => {
        hoveredIndex.value = null;
        emit('update:selectedMonthValue', val);
    },
});

const plotWidth = computed(() => Math.max(240, svgWidth.value - PAD.left - PAD.right));

const yMax = computed(() => {
    let peak = 0;
    for (const pt of props.dataPoints) {
        for (const s of props.chartSeries) {
            if (props.visibleSeries[s.key] && Number(pt[s.key] || 0) > peak) {
                peak = Number(pt[s.key] || 0);
            }
        }
    }
    if (peak <= props.yMinMax) return props.yMinMax;
    return Math.ceil(peak / props.yStepBase) * props.yStepBase;
});

const yTicks = computed(() => {
    const maxVal = yMax.value;
    const base = props.yStepBase;
    const step = maxVal <= props.yMinMax ? base : Math.ceil(maxVal / 10 / base) * base;
    const ticks = [];
    for (let val = 0; val <= maxVal; val += step) {
        const y = PAD.top + plotHeight - (val / maxVal) * plotHeight;
        ticks.push({ val, y });
    }
    return ticks;
});

const plottedPoints = computed(() => {
    const list = props.dataPoints;
    const count = list.length;
    const maxVal = yMax.value;
    const pw = plotWidth.value;

    return list.map((item, idx) => {
        const x = count <= 1 ? PAD.left + pw / 2 : PAD.left + (idx / (count - 1)) * pw;
        const yMap = {};
        for (const s of props.chartSeries) {
            yMap[s.key] = PAD.top + plotHeight - (Number(item[s.key] || 0) / maxVal) * plotHeight;
        }
        return { ...item, idx, x, yMap };
    });
});

function buildSmoothPath(points, seriesKey) {
    if (!points.length) return '';
    if (points.length === 1) return `M ${points[0].x} ${points[0].yMap[seriesKey]}`;

    const n = points.length;
    const xs = points.map((p) => p.x);
    const ys = points.map((p) => p.yMap[seriesKey]);
    const deltas = [];
    for (let i = 0; i < n - 1; i += 1) {
        deltas.push((ys[i + 1] - ys[i]) / Math.max(1e-6, xs[i + 1] - xs[i]));
    }

    const m = new Array(n).fill(0);
    m[0] = deltas[0];
    m[n - 1] = deltas[n - 2];
    for (let i = 1; i < n - 1; i += 1) {
        m[i] = deltas[i - 1] * deltas[i] <= 0 ? 0 : (deltas[i - 1] + deltas[i]) / 2;
    }

    for (let i = 0; i < n - 1; i += 1) {
        if (deltas[i] === 0) {
            m[i] = 0;
            m[i + 1] = 0;
        } else {
            const a = m[i] / deltas[i];
            const b = m[i + 1] / deltas[i];
            const h = Math.hypot(a, b);
            if (h > 3) {
                const scale = 3 / h;
                m[i] = scale * a * deltas[i];
                m[i + 1] = scale * b * deltas[i];
            }
        }
    }

    const minY = PAD.top;
    const maxY = PAD.top + plotHeight;
    let d = `M ${xs[0].toFixed(2)} ${ys[0].toFixed(2)}`;
    for (let i = 0; i < n - 1; i += 1) {
        const dx = xs[i + 1] - xs[i];
        const cp1x = xs[i] + dx / 3;
        const cp1y = Math.min(maxY, Math.max(minY, ys[i] + (m[i] * dx) / 3));
        const cp2x = xs[i + 1] - dx / 3;
        const cp2y = Math.min(maxY, Math.max(minY, ys[i + 1] - (m[i + 1] * dx) / 3));
        d += ` C ${cp1x.toFixed(2)} ${cp1y.toFixed(2)}, ${cp2x.toFixed(2)} ${cp2y.toFixed(2)}, ${xs[i + 1].toFixed(2)} ${ys[i + 1].toFixed(2)}`;
    }
    return d;
}

const seriesPaths = computed(() => {
    const pts = plottedPoints.value;
    const map = {};
    for (const s of props.chartSeries) {
        map[s.key] = buildSmoothPath(pts, s.key);
    }
    return map;
});

const seriesAreaPaths = computed(() => {
    const pts = plottedPoints.value;
    const map = {};
    if (!pts.length) return map;
    const baseY = (PAD.top + plotHeight).toFixed(2);
    const lastX = pts[pts.length - 1].x.toFixed(2);
    const firstX = pts[0].x.toFixed(2);
    for (const s of props.chartSeries) {
        const line = seriesPaths.value[s.key];
        map[s.key] = line ? `${line} L ${lastX} ${baseY} L ${firstX} ${baseY} Z` : '';
    }
    return map;
});

const activePoint = computed(() => {
    if (hoveredIndex.value === null) return null;
    return plottedPoints.value[hoveredIndex.value] || null;
});

const activePeakY = computed(() => {
    if (!activePoint.value) return PAD.top + plotHeight;
    let minY = PAD.top + plotHeight;
    for (const s of props.chartSeries) {
        if (props.visibleSeries[s.key]) {
            const y = activePoint.value.yMap[s.key];
            if (y < minY) minY = y;
        }
    }
    return minY;
});

const activePointTotal = computed(() => {
    if (!activePoint.value) return 0;
    let sum = 0;
    for (const s of props.chartSeries) {
        if (props.visibleSeries[s.key]) {
            sum += Number(activePoint.value[s.key] || 0);
        }
    }
    return sum;
});

const tooltipStyle = computed(() => {
    if (!activePoint.value) return {};
    const leftPct = (activePoint.value.x / svgWidth.value) * 100;
    const clamped = Math.min(82, Math.max(18, leftPct));
    return { left: `${clamped}%` };
});

function shouldShowXLabel(idx, total) {
    if (total <= 12) return true;
    if (svgWidth.value >= 720) return true;
    if (idx === 0 || idx === total - 1) return true;
    if (svgWidth.value >= 520) return idx % 2 === 0;
    return idx % 5 === 0;
}

function getHoverHitWidth(total) {
    if (total <= 1) return plotWidth.value;
    return plotWidth.value / (total - 1);
}

watch(
    () => [props.granularity, props.selectedMonthValue],
    () => {
        hoveredIndex.value = null;
    },
);

let resizeObserver = null;
onMounted(() => {
    if (chartContainerRef.value) {
        svgWidth.value = Math.max(320, Math.round(chartContainerRef.value.clientWidth));
        if (typeof ResizeObserver !== 'undefined') {
            resizeObserver = new ResizeObserver((entries) => {
                for (const entry of entries) {
                    const nextW = Math.round(entry.contentRect.width);
                    if (nextW > 200) svgWidth.value = nextW;
                }
            });
            resizeObserver.observe(chartContainerRef.value);
        }
    }
});

onBeforeUnmount(() => {
    if (resizeObserver) resizeObserver.disconnect();
});
</script>

<template>
    <section
        class="w-full shrink-0 rounded-[22px] border border-[#EFE9E4] bg-[#FAF7F5] p-4 shadow-[0_4px_18px_rgba(16,24,40,0.03)] dark:border-[#262D3D] dark:bg-[#161A22] sm:rounded-[26px] sm:p-6"
    >
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base font-semibold leading-tight tracking-tight text-[#111827] sm:text-lg">
                        {{ title }}
                    </h2>
                </div>

                <div class="mt-1.5 flex flex-wrap items-baseline gap-2.5">
                    <span class="text-2xl font-extrabold tracking-tight text-[#111827] sm:text-[28px]">
                        {{ totalValue }}
                        <span v-if="totalUnit" class="text-xs font-semibold text-[#8C93A0]">{{ totalUnit }}</span>
                    </span>
                    <span
                        v-for="(badge, bIdx) in summaryBadges"
                        :key="`badge-${bIdx}`"
                        :class="['text-xs font-bold', badge.colorClass]"
                    >
                        {{ badge.label }}
                    </span>
                </div>
            </div>

            <div class="flex flex-nowrap items-center gap-1.5 sm:gap-2">
                <div
                    :aria-hidden="granularity !== 'daily'"
                    :class="[
                        'shrink-0 items-center rounded-full bg-[#F5F6F8] p-1',
                        granularity === 'daily'
                            ? 'flex'
                            : 'hidden sm:flex sm:invisible sm:pointer-events-none',
                    ]"
                >
                    <MonthPickerPopover
                        v-model="monthModel"
                        :years="availableYears"
                        :disabled="granularity !== 'daily'"
                        :tabindex="granularity === 'daily' ? 0 : -1"
                        :aria-label="t('trend.selectMonth')"
                    />
                </div>

                <div class="flex shrink-0 items-center gap-0.5 rounded-full bg-[#F5F6F8] p-1 sm:gap-1">
                    <button
                        v-for="opt in granularityOptions"
                        :key="opt.key"
                        type="button"
                        @click="
                            emit('update:granularity', opt.key);
                            hoveredIndex = null;
                        "
                        :class="[
                            'rounded-full px-2 py-1 text-center text-[11px] font-semibold transition sm:min-w-[72px] sm:px-3 sm:text-xs',
                            granularity === opt.key
                                ? 'bg-[#FF5A1F] text-white shadow-[0_4px_10px_rgba(255,90,31,0.28)]'
                                : 'text-[#6B7280] hover:text-[#111827]',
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
                    <div class="flex items-baseline justify-between gap-5 whitespace-nowrap border-b border-white/10 pb-2">
                        <p class="text-sm font-extrabold tracking-tight text-white">
                            {{ activePointTotal }}
                            <span class="text-[10px] font-medium text-slate-300">{{ t('trend.total') }}</span>
                        </p>
                        <p class="text-[11px] font-medium text-slate-400">
                            {{ activePoint.fullLabel }}
                        </p>
                    </div>
                    <table class="mt-1.5 w-full min-w-[190px] border-collapse text-[11px]">
                        <tbody class="divide-y divide-white/10">
                            <tr
                                v-for="s in chartSeries"
                                :key="`tip-${s.key}`"
                                v-show="visibleSeries[s.key]"
                            >
                                <td
                                    class="py-1 pr-5 text-left font-semibold whitespace-nowrap"
                                    :style="{
                                        color:
                                            s.color === '#2563EB'
                                                ? '#60A5FA'
                                                : s.color === '#E11D48'
                                                  ? '#FB7185'
                                                  : s.color,
                                    }"
                                >
                                    {{ s.label }}
                                </td>
                                <td class="py-1 text-right font-mono font-bold tabular-nums text-white">
                                    {{ activePoint[s.key] }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </Transition>

            <svg
                :key="granularity === 'daily' ? `${chartId}-daily-${selectedMonthValue}` : `${chartId}-${granularity}`"
                :viewBox="`0 0 ${svgWidth} ${svgHeight}`"
                :height="svgHeight"
                class="block w-full overflow-visible"
                role="img"
                :aria-label="ariaLabel || title"
            >
                <defs>
                    <linearGradient
                        v-for="s in chartSeries"
                        :key="`grad-${s.key}`"
                        :id="`${chartId}-seriesArea-${s.key}`"
                        x1="0"
                        y1="0"
                        x2="0"
                        y2="1"
                    >
                        <stop offset="0%" :stop-color="s.color" stop-opacity="0.18" />
                        <stop offset="100%" :stop-color="s.color" stop-opacity="0.0" />
                    </linearGradient>

                    <linearGradient :id="`${chartId}-hoverBeam`" x1="0" y1="0" x2="0" y2="1">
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
                    :fill="`url(#${chartId}-hoverBeam)`"
                    class="transition-all duration-150"
                />

                <path
                    v-for="s in chartSeries"
                    :key="`area-${s.key}`"
                    v-show="visibleSeries[s.key] && seriesAreaPaths[s.key]"
                    :d="seriesAreaPaths[s.key]"
                    :fill="`url(#${chartId}-seriesArea-${s.key})`"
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

        <div class="mt-3 flex flex-wrap items-center justify-between gap-x-5 gap-y-2 border-t border-[#ECEEF2] pt-3.5">
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <button
                    v-for="s in chartSeries"
                    :key="s.key"
                    type="button"
                    @click="emit('toggle-series', s.key)"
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
                            s.stationHint ? 'hidden font-medium sm:inline' : 'font-medium',
                            !visibleSeries[s.key] ? 'line-through' : '',
                        ]"
                    >
                        {{ s.label }}
                    </span>
                    <span v-if="s.stationHint" class="text-[11px] font-semibold text-[#8C93A0] sm:font-normal">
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
