<script setup>
import { computed } from 'vue';
import { CheckCircle2, AlertTriangle } from 'lucide-vue-next';
import { useTheme } from '@/composables/useTheme';
import { useLocale } from '@/composables/useLocale';

const props = defineProps({
    track: {
        type: Object,
        required: true,
    },
    connected: {
        type: Boolean,
        default: true,
    },
});

const { isDark } = useTheme();
const { t } = useLocale();

const stationPositions = [
    { stationNo: 1, x: 185, camX: 168, y: 186 },
    { stationNo: 2, x: 375, camX: 358, y: 186 },
    { stationNo: 3, x: 565, camX: 548, y: 186 },
    { stationNo: 4, x: 755, camX: 738, y: 186 },
];

const sceneStations = computed(() => {
    const byNo = new Map((props.track?.nodes || []).map((n) => [Number(n.stationNo), n]));
    return stationPositions.map((pos) => {
        const node = byNo.get(pos.stationNo) || {
            stationNo: pos.stationNo,
            stationName: `ST${pos.stationNo}`,
            defectLabel: '',
            status: 'PASS',
            confidence: null,
            timestamp: '-',
        };
        return {
            ...pos,
            ...node,
            isFail: node.status === 'FAIL',
        };
    });
});

const palette = computed(() =>
    isDark.value
        ? {
              canvasBg: '#121620',
              wallTop: '#1A202E',
              wallFace: '#161B26',
              wallRib: '#232B3D',
              floor: '#0F131B',
              floorGrid: '#1D2433',
              beltTop: '#1E2534',
              beltSide: '#151A25',
              railTop: '#334155',
              railSide: '#1E293B',
              leg: '#252F42',
              camBody: '#2A3447',
              camTop: '#3B4861',
              camMount: '#1E2636',
              cartonTop: '#D6A87C',
              cartonLeft: '#BA8B60',
              cartonRight: '#9E7149',
              tape: '#E7CFAF',
              labelBg: '#161B26',
              labelBorder: '#2C3548',
              labelText: '#F3F4F6',
              subText: '#94A3B8',
          }
        : {
              canvasBg: '#FAF7F5',
              wallTop: '#F1ECE8',
              wallFace: '#F6F2EE',
              wallRib: '#E6DFD9',
              floor: '#EFEAE5',
              floorGrid: '#E4DDD7',
              beltTop: '#333A47',
              beltSide: '#222731',
              railTop: '#CBD5E1',
              railSide: '#94A3B8',
              leg: '#64748B',
              camBody: '#2D3442',
              camTop: '#475569',
              camMount: '#94A3B8',
              cartonTop: '#E5BC93',
              cartonLeft: '#CFA074',
              cartonRight: '#B8875B',
              tape: '#F5E4CE',
              labelBg: '#FFFFFF',
              labelBorder: '#E6E8EC',
              labelText: '#111827',
              subText: '#6B7280',
          },
);
</script>

<template>
    <section
        class="shrink-0 rounded-[22px] border border-[#ECEEF2] bg-white p-4 shadow-[0_2px_10px_rgba(16,24,40,0.03)] sm:rounded-[26px] sm:p-5"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-semibold leading-tight tracking-tight text-[#111827] sm:text-lg">
                    {{ t('dashboard.conveyorTitle') }}
                </h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span
                    :class="[
                        'inline-flex items-center rounded-full px-2.5 py-1.5 text-[11px] font-semibold',
                        connected
                            ? 'bg-emerald-50 text-emerald-700'
                            : 'bg-red-50 text-red-600',
                    ]"
                >
                    {{ connected ? t('dashboard.liveConnected') : t('dashboard.liveDisconnected') }}
                </span>
            </div>
        </div>

        <div
            class="mt-3.5 overflow-hidden rounded-[20px] border border-[#EFE7E1] bg-[#FAF7F5] dark:border-[#242B38] dark:bg-[#121620]"
        >
            <svg
                viewBox="0 0 920 290"
                class="block h-auto w-full select-none"
                role="img"
                :aria-label="t('dashboard.conveyorTitle')"
            >
                <defs>
                    <linearGradient id="conv-scan-pass" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#10B981" stop-opacity="0.34" />
                        <stop offset="100%" stop-color="#10B981" stop-opacity="0.02" />
                    </linearGradient>
                    <linearGradient id="conv-scan-fail" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#FF5A1F" stop-opacity="0.42" />
                        <stop offset="100%" stop-color="#FF5A1F" stop-opacity="0.04" />
                    </linearGradient>
                    <linearGradient id="conv-floor-fade" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" :stop-color="palette.floor" stop-opacity="1" />
                        <stop offset="100%" :stop-color="palette.canvasBg" stop-opacity="1" />
                    </linearGradient>
                </defs>

                <rect x="0" y="0" width="920" height="290" :fill="palette.canvasBg" />

                <polygon points="36,144 884,144 920,290 0,290" fill="url(#conv-floor-fade)" />

                <g :stroke="palette.floorGrid" stroke-width="1" opacity="0.8">
                    <line x1="22" y1="184" x2="898" y2="184" />
                    <line x1="10" y1="228" x2="910" y2="228" />
                    <line x1="0" y1="272" x2="920" y2="272" />
                    <line x1="130" y1="144" x2="80" y2="290" />
                    <line x1="290" y1="144" x2="262" y2="290" />
                    <line x1="460" y1="144" x2="460" y2="290" />
                    <line x1="630" y1="144" x2="658" y2="290" />
                    <line x1="790" y1="144" x2="840" y2="290" />
                </g>

                <polygon points="36,16 884,16 884,144 36,144" :fill="palette.wallFace" />
                <polygon points="36,16 884,16 894,6 26,6" :fill="palette.wallTop" />
                <line x1="36" y1="144" x2="884" y2="144" :stroke="palette.wallRib" stroke-width="2" />

                <g :stroke="palette.wallRib" stroke-width="1">
                    <line x1="120" y1="16" x2="120" y2="144" />
                    <line x1="275" y1="16" x2="275" y2="144" />
                    <line x1="460" y1="16" x2="460" y2="144" />
                    <line x1="645" y1="16" x2="645" y2="144" />
                    <line x1="800" y1="16" x2="800" y2="144" />
                    <line x1="36" y1="54" x2="884" y2="54" stroke-dasharray="4 4" opacity="0.6" />
                </g>

                <g>
                    <ellipse cx="135" cy="264" rx="22" ry="5" fill="#000000" opacity="0.14" />
                    <ellipse cx="355" cy="264" rx="22" ry="5" fill="#000000" opacity="0.14" />
                    <ellipse cx="565" cy="264" rx="22" ry="5" fill="#000000" opacity="0.14" />
                    <ellipse cx="785" cy="264" rx="22" ry="5" fill="#000000" opacity="0.14" />

                    <rect x="128" y="218" width="10" height="46" rx="2" :fill="palette.leg" />
                    <rect x="348" y="218" width="10" height="46" rx="2" :fill="palette.leg" />
                    <rect x="558" y="218" width="10" height="46" rx="2" :fill="palette.leg" />
                    <rect x="778" y="218" width="10" height="46" rx="2" :fill="palette.leg" />
                </g>

                <g>
                    <polygon points="64,162 856,162 878,214 42,214" :fill="palette.railTop" />
                    <polygon points="74,168 846,168 864,208 56,208" :fill="palette.beltTop" />
                    <polygon points="42,214 878,214 878,228 42,228" :fill="palette.railSide" />
                    <polygon points="46,216 874,216 874,224 46,224" :fill="palette.beltSide" />

                    <line
                        x1="82"
                        y1="188"
                        x2="838"
                        y2="188"
                        stroke="#FF5A1F"
                        stroke-opacity="0.45"
                        stroke-width="2"
                        stroke-dasharray="10 14"
                        class="iv-conveyor-flow"
                    />
                </g>

                <g
                    v-for="st in sceneStations"
                    :key="`scene-st-${st.stationNo}`"
                >
                    <polygon
                        :points="`${st.camX + 18},86 ${st.x - 42},198 ${st.x + 42},198`"
                        :fill="st.isFail ? 'url(#conv-scan-fail)' : 'url(#conv-scan-pass)'"
                        :opacity="st.isFail ? 0.95 : 0.65"
                    />

                    <g :transform="`translate(${st.camX}, 60)`">
                        <rect x="-10" y="0" width="22" height="6" rx="2" :fill="palette.camMount" />
                        <rect x="6" y="4" width="6" height="14" rx="2" :fill="palette.camMount" />
                        <polygon points="2,14 34,24 28,34 -2,24" :fill="palette.camBody" />
                        <polygon points="2,14 34,24 37,20 5,10" :fill="palette.camTop" />
                        <circle cx="30" cy="28" r="4.5" fill="#0F172A" stroke="#94A3B8" stroke-width="1.2" />
                        <circle
                            cx="12"
                            cy="21"
                            r="2.4"
                            :fill="st.isFail ? '#FF5A1F' : '#10B981'"
                        />
                    </g>

                    <g :transform="`translate(${st.x}, ${st.y})`">
                        <ellipse
                            cx="0"
                            cy="14"
                            rx="34"
                            ry="9"
                            :fill="st.isFail ? '#FF5A1F' : '#000000'"
                            :opacity="st.isFail ? 0.25 : 0.22"
                        />

                        <polygon points="-28,-8 0,-22 28,-8 0,6" :fill="palette.cartonTop" />
                        <polygon points="-28,-8 0,6 0,24 -28,10" :fill="palette.cartonLeft" />
                        <polygon points="0,6 28,-8 28,10 0,24" :fill="palette.cartonRight" />

                        <polygon points="-14,-15 14,-1 10,1 -18,-13" :fill="palette.tape" opacity="0.9" />

                        <g v-if="st.isFail && st.stationNo === 1">
                            <polygon points="-18,-9 2,-19 16,-11 -4,-1" fill="#2563EB" opacity="0.65" />
                            <polygon points="-22,-4 -6,4 -6,15 -22,7" fill="#2563EB" opacity="0.55" />
                        </g>

                        <g v-if="st.isFail && st.stationNo === 2">
                            <polygon points="-12,-14 14,-1 18,-8 -6,-19" fill="#F59E0B" opacity="0.88" />
                            <path d="M -8 -12 L 10 -3" stroke="#111827" stroke-width="1.4" stroke-dasharray="3 2" />
                        </g>

                        <g v-if="st.isFail && st.stationNo === 3">
                            <path
                                d="M -18 0 L -12 5 L -16 10 L -8 16 M 8 4 L 14 9 L 10 14 L 18 16"
                                fill="none"
                                stroke="#E11D48"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </g>

                        <g v-if="st.isFail && st.stationNo === 4">
                            <ellipse cx="14" cy="18" rx="14" ry="5" fill="#FF5A1F" opacity="0.55" />
                            <path d="M 8 10 Q 14 16 18 18" fill="none" stroke="#FF5A1F" stroke-width="2.2" stroke-linecap="round" />
                        </g>

                        <polygon
                            v-if="st.isFail"
                            points="-31,-9 0,-25 31,-9 31,11 0,27 -31,11"
                            fill="none"
                            stroke="#FF5A1F"
                            stroke-width="2"
                            stroke-dasharray="4 3"
                        />
                    </g>

                    <g :transform="`translate(${st.x}, 32)`">
                        <rect
                            x="-84"
                            y="-14"
                            width="168"
                            height="28"
                            rx="14"
                            :fill="palette.labelBg"
                            :stroke="st.isFail ? '#FF5A1F' : palette.labelBorder"
                            :stroke-width="st.isFail ? 1.8 : 1"
                        />
                        <text
                            x="-72"
                            y="3.5"
                            :fill="palette.labelText"
                            font-size="10.5"
                            font-weight="700"
                        >
                            {{ st.defectLabel }}
                        </text>
                        <rect
                            x="24"
                            y="-9"
                            width="52"
                            height="18"
                            rx="9"
                            :fill="st.isFail ? '#FF5A1F' : '#10B981'"
                        />
                        <text
                            x="50"
                            y="3.5"
                            text-anchor="middle"
                            fill="#FFFFFF"
                            font-size="9.5"
                            font-weight="700"
                        >
                            {{ st.isFail ? t('dashboard.stationFail') : t('dashboard.stationPass') }}
                        </text>
                    </g>
                </g>
            </svg>
        </div>

        <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
            <div
                v-for="st in sceneStations"
                :key="`conv-legend-${st.stationNo}`"
                :class="[
                    'flex items-center justify-between gap-2 rounded-2xl border px-3 py-2 text-left',
                    st.isFail
                        ? 'border-[#FF5A1F]/40 bg-[#FFF7F4] dark:bg-[#211816]'
                        : 'border-[#ECEEF2] bg-[#FAFAFB] dark:border-[#242B38] dark:bg-[#161A22]',
                ]"
            >
                <div class="min-w-0">
                    <p class="truncate font-mono text-xs font-bold text-[#111827]">
                        {{ st.cartonId || '-' }}
                    </p>
                    <p class="mt-0.5 font-mono text-[10px] text-[#8C93A0]">
                        {{ st.timestamp }}
                    </p>
                </div>

                <span
                    :class="[
                        'inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold',
                        st.isFail
                            ? 'bg-[#FFF0EA] text-[#FF5A1F]'
                            : 'bg-emerald-50 text-emerald-700',
                    ]"
                >
                    <AlertTriangle v-if="st.isFail" :size="10" />
                    <CheckCircle2 v-else :size="10" />
                    <span v-if="st.isFail && st.confidence !== null">{{ st.confidence }}%</span>
                    <span v-else>{{ st.isFail ? t('dashboard.stationFail') : t('dashboard.stationPass') }}</span>
                </span>
            </div>
        </div>
    </section>
</template>

<style scoped>
.iv-conveyor-flow {
    animation: iv-belt-move 1.4s linear infinite;
}

@keyframes iv-belt-move {
    from {
        stroke-dashoffset: 24;
    }
    to {
        stroke-dashoffset: 0;
    }
}
</style>
