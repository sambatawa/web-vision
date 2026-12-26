<script setup>
import { computed, useId } from 'vue';

const props = defineProps({
    label: {
        type: String,
        required: true,
    },
    value: {
        type: [Number, String],
        required: true,
    },
    unit: {
        type: String,
        default: '',
    },
    delta: {
        type: String,
        default: '',
    },
    deltaTone: {
        type: String,
        default: '',
    },
    tone: {
        type: String,
        default: 'green',
    },
    points: {
        type: Array,
        default: () => [],
    },
    compact: {
        type: Boolean,
        default: false,
    },
});

const gradientId = `spark-grad-${useId()}`;

const palette = computed(() => {
    if (props.tone === 'gray') {
        return {
            stroke: '#64748B',
            top: '#475569',
            mid: '#CBD5E1',
            bottom: '#CBD5E1',
        };
    }
    if (props.tone === 'amber') {
        return {
            stroke: '#F59E0B',
            top: '#D97706',
            mid: '#FCD34D',
            bottom: '#FCD34D',
        };
    }
    if (props.tone === 'red') {
        return {
            stroke: '#EC6A79',
            top: '#E85D70',
            mid: '#F497A3',
            bottom: '#F497A3',
        };
    }
    if (props.tone === 'emerald') {
        return {
            stroke: '#4CC37A',
            top: '#38B86B',
            mid: '#8EE0AE',
            bottom: '#8EE0AE',
        };
    }
    return {
        stroke: '#34C759',
        top: '#24B44B',
        mid: '#8CE6A2',
        bottom: '#8CE6A2',
    };
});

const cardToneClass = computed(() => {
    if (props.tone === 'gray') {
        return 'border-[#E6E8EC] bg-gradient-to-br from-[#FFFFFF] via-[#FAFAFB] to-[#F3F4F6] dark:border-[#2A3244] dark:from-[#161A22] dark:via-[#181C25] dark:to-[#1E2430]';
    }
    if (props.tone === 'amber') {
        return 'border-[#FDE8C8] bg-gradient-to-br from-[#FFFFFF] via-[#FFFDFB] to-[#FFF7E8] dark:border-[#362814] dark:from-[#161A22] dark:via-[#181B23] dark:to-[#241D12]';
    }
    if (props.tone === 'red') {
        return 'border-[#F8E2E5] bg-gradient-to-br from-[#FFFFFF] via-[#FFFDFD] to-[#FFF2F4] dark:border-[#342026] dark:from-[#161A22] dark:via-[#181B23] dark:to-[#24161B]';
    }
    if (props.tone === 'emerald') {
        return 'border-[#E1F3E9] bg-gradient-to-br from-[#FFFFFF] via-[#FCFDFD] to-[#EFFBF4] dark:border-[#1E332B] dark:from-[#161A22] dark:via-[#171C24] dark:to-[#12241E]';
    }
    return 'border-[#E2F4E8] bg-gradient-to-br from-[#FFFFFF] via-[#FCFDFC] to-[#F1FCF4] dark:border-[#1E3328] dark:from-[#161A22] dark:via-[#171C23] dark:to-[#12231B]';
});

const fallbackWaves = {
    gray: [18, 28, 16, 66, 32, 58, 24, 96, 20],
    green: [18, 28, 16, 66, 32, 58, 24, 96, 20],
    emerald: [22, 82, 34, 94, 48, 66, 44, 96, 30],
    amber: [32, 64, 42, 78, 52, 70, 46],
    red: [72, 46, 96, 56, 36, 62, 26],
};

const normalizedSeries = computed(() => {
    const raw = (props.points || []).map((v) => Number(v) || 0);
    const hasSignal = raw.length >= 3 && raw.some((v) => v > 0);

    if (!hasSignal) {
        return fallbackWaves[props.tone] || fallbackWaves.green;
    }

    const max = Math.max(...raw, 1);
    return raw.map((v) => Math.max(12, Math.round((v / max) * 94)));
});

const svgWidth = 120;
const svgHeight = 64;
const padX = 3;
const padTop = 5;
const padBottom = 2;

const chartPaths = computed(() => {
    const vals = normalizedSeries.value;
    const n = vals.length;
    const usableW = svgWidth - padX * 2;
    const usableH = svgHeight - padTop - padBottom;

    const coords = vals.map((v, idx) => ({
        x: n <= 1 ? svgWidth / 2 : padX + (idx / (n - 1)) * usableW,
        y: padTop + usableH - (v / 100) * usableH,
    }));

    if (coords.length < 2) {
        return { line: '', area: '' };
    }

    let line = `M ${coords[0].x.toFixed(2)} ${coords[0].y.toFixed(2)}`;
    for (let i = 0; i < coords.length - 1; i++) {
        const p0 = coords[Math.max(0, i - 1)];
        const p1 = coords[i];
        const p2 = coords[i + 1];
        const p3 = coords[Math.min(coords.length - 1, i + 2)];

        const cp1x = p1.x + (p2.x - p0.x) / 6;
        const cp1y = Math.min(svgHeight - padBottom, Math.max(padTop, p1.y + (p2.y - p0.y) / 6));
        const cp2x = p2.x - (p3.x - p1.x) / 6;
        const cp2y = Math.min(svgHeight - padBottom, Math.max(padTop, p2.y - (p3.y - p1.y) / 6));

        line += ` C ${cp1x.toFixed(2)} ${cp1y.toFixed(2)}, ${cp2x.toFixed(2)} ${cp2y.toFixed(2)}, ${p2.x.toFixed(2)} ${p2.y.toFixed(2)}`;
    }

    const baseY = (svgHeight - padBottom).toFixed(2);
    const area = `${line} L ${coords[coords.length - 1].x.toFixed(2)} ${baseY} L ${coords[0].x.toFixed(2)} ${baseY} Z`;

    return { line, area };
});
</script>

<template>
    <div
        :class="[
            'flex items-center justify-between gap-2 border transition',
            cardToneClass,
            compact
                ? 'rounded-[16px] px-3 py-2.5 shadow-[0_2px_10px_rgba(16,24,40,0.03)] sm:rounded-[18px] sm:px-3.5'
                : 'rounded-[20px] px-4 py-3.5 shadow-[0_4px_18px_rgba(16,24,40,0.04)] sm:rounded-[24px] sm:px-6 sm:py-4',
        ]"
    >
        <div class="flex min-w-0 flex-col justify-between self-stretch py-0.5">
            <p
                :class="[
                    'truncate font-bold text-[#4B5563]',
                    compact ? 'text-[11px] sm:text-xs' : 'text-xs',
                ]"
            >
                {{ label }}
            </p>
            <div class="mt-1.5 flex flex-wrap items-baseline gap-2 sm:mt-2">
                <span
                    :class="[
                        'font-bold leading-none tracking-tight text-[#111827]',
                        compact ? 'text-xl sm:text-2xl' : 'text-[28px] sm:text-[34px]',
                    ]"
                >
                    {{ value }}
                    <span
                        v-if="unit"
                        :class="[
                            'font-semibold tracking-normal text-[#8C93A0]',
                            compact ? 'text-[10px]' : 'text-xs',
                        ]"
                    >
                        {{ unit }}
                    </span>
                </span>
                <span
                    v-if="delta"
                    :class="[
                        'inline-flex items-center rounded-full font-bold leading-none',
                        compact ? 'px-1.5 py-0.5 text-[9.5px] sm:text-[10px]' : 'px-2 py-1 text-[11px]',
                        (deltaTone || tone) === 'red'
                            ? 'bg-rose-50 text-[#E85D70]'
                            : (deltaTone || tone) === 'amber'
                              ? 'bg-amber-50 text-amber-700'
                              : (deltaTone || tone) === 'gray'
                                ? 'bg-[#F5F6F8] text-[#4B5563]'
                                : 'bg-emerald-50 text-[#24B44B]',
                    ]"
                >
                    {{ delta }}
                </span>
            </div>
        </div>

        <div
            :class="[
                'shrink-0 overflow-hidden',
                compact ? 'h-10 w-14 sm:h-12 sm:w-20' : 'h-14 w-24 sm:h-16 sm:w-32',
            ]"
        >
            <svg
                :viewBox="`0 0 ${svgWidth} ${svgHeight}`"
                class="h-full w-full overflow-visible"
                preserveAspectRatio="none"
                aria-hidden="true"
            >
                <defs>
                    <linearGradient :id="gradientId" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" :stop-color="palette.top" stop-opacity="0.82" />
                        <stop offset="55%" :stop-color="palette.mid" stop-opacity="0.34" />
                        <stop offset="100%" :stop-color="palette.bottom" stop-opacity="0.02" />
                    </linearGradient>
                </defs>
                <path :d="chartPaths.area" :fill="`url(#${gradientId})`" />
                <path
                    :d="chartPaths.line"
                    fill="none"
                    :stroke="palette.stroke"
                    :stroke-width="compact ? 1.8 : 2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
            </svg>
        </div>
    </div>
</template>
