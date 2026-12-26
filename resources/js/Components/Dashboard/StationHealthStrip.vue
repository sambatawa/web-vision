<script setup>
import { computed } from 'vue';
import { Activity } from 'lucide-vue-next';
import { useLocale } from '@/composables/useLocale';

const props = defineProps({
    stations: {
        type: Array,
        default: () => [],
    },
    defectSummary: {
        type: Object,
        required: true,
    },
    selectedStationNo: {
        type: Number,
        default: 1,
    },
    lineQuality: {
        type: Object,
        required: true,
    },
});

const { t } = useLocale();

const mergedStationCards = computed(() => {
    const healthByNo = new Map(
        (props.stations || []).map((st) => [Number(st.stationNo), st]),
    );
    return (props.defectSummary?.items || []).map((item) => {
        const health = healthByNo.get(Number(item.stationNo)) || {
            healthState: 'idle',
            lastTime: '-',
        };
        return {
            ...item,
            healthState: health.healthState,
            lastTime: health.lastTime,
        };
    });
});
</script>

<template>
    <div
        class="flex shrink-0 flex-col gap-3 rounded-[22px] border border-[#ECEEF2] bg-white p-3 shadow-[0_2px_10px_rgba(16,24,40,0.03)] sm:rounded-[26px] sm:p-3.5 xl:flex-row xl:items-stretch xl:gap-3.5"
    >
        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-5 xl:flex-1">
            <div
                class="relative col-span-2 flex flex-col justify-between overflow-hidden rounded-[18px] border border-[#E6E8EC] bg-gradient-to-br from-[#FFFFFF] via-[#FAFAFB] to-[#F3F4F6] px-3.5 pb-4 pt-3 shadow-[0_1px_2px_rgba(16,24,40,0.02)] dark:border-[#2A3244] dark:from-[#161A22] dark:via-[#181C25] dark:to-[#1E2430] sm:col-span-1"
            >
                <svg
                    viewBox="0 0 120 44"
                    preserveAspectRatio="none"
                    class="pointer-events-none absolute inset-x-0 bottom-0 h-11 w-full"
                    aria-hidden="true"
                >
                    <defs>
                        <linearGradient id="dash-wave-total" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#64748B" stop-opacity="0.24" />
                            <stop offset="100%" stop-color="#64748B" stop-opacity="0.02" />
                        </linearGradient>
                    </defs>
                    <path :d="defectSummary.waveArea" fill="url(#dash-wave-total)" />
                    <path
                        :d="defectSummary.waveLine"
                        fill="none"
                        stroke="#64748B"
                        stroke-opacity="0.6"
                        stroke-width="1.6"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                </svg>

                <div class="relative z-10 flex items-center justify-between gap-1.5">
                    <p class="truncate text-xs font-bold text-[#4B5563]">
                        {{ t('dashboard.totalFindings') }}
                    </p>
                    <span
                        class="shrink-0 whitespace-nowrap rounded-full bg-white/90 px-2 py-0.5 text-[9.5px] font-semibold text-[#6B7280] shadow-2xs dark:bg-[#1F2532] dark:text-[#9CA3AF]"
                    >
                        {{ t('dashboard.today') }}
                    </span>
                </div>

                <div class="relative z-10 mt-3 flex flex-wrap items-baseline gap-1.5">
                    <p class="text-[22px] font-extrabold leading-none tracking-tight tabular-nums text-[#111827] sm:text-2xl">
                        {{ defectSummary.total }}
                    </p>
                    <span
                        :class="[
                            'inline-flex items-center rounded-full px-1.5 py-0.5 text-[10px] font-bold leading-none',
                            defectSummary.deltaTone === 'up'
                                ? 'bg-[#FFE4D9] text-[#FF5A1F] dark:bg-[#2B1B15] dark:text-[#FF7847]'
                                : defectSummary.deltaTone === 'down'
                                  ? 'bg-[#DCFCE7] text-[#15803D] dark:bg-[#14291E] dark:text-[#4ADE80]'
                                  : 'bg-[#EFECE9] text-[#6B7280] dark:bg-[#1F2532] dark:text-[#9CA3AF]',
                        ]"
                    >
                        {{ defectSummary.deltaLabel }}
                    </span>
                </div>

                <p class="relative z-10 mt-2 truncate text-[10px] font-medium text-[#8C93A0]">
                    ST1 - ST4
                </p>
            </div>

            <div
                v-for="item in mergedStationCards"
                :key="item.key"
                :class="[
                    'relative flex flex-col justify-between overflow-hidden rounded-[18px] border bg-[#FAF7F5] px-3.5 pb-4 pt-3 text-left transition dark:bg-[#161A22]',
                    selectedStationNo === item.stationNo
                        ? 'border-[#FF5A1F]/60 shadow-[0_6px_18px_rgba(255,90,31,0.12)] ring-1 ring-[#FF5A1F]/20'
                        : 'border-[#EFE7E1] shadow-[0_1px_2px_rgba(16,24,40,0.02)] dark:border-[#242B38]',
                ]"
            >
                <svg
                    viewBox="0 0 120 44"
                    preserveAspectRatio="none"
                    class="pointer-events-none absolute inset-x-0 bottom-0 h-11 w-full"
                    aria-hidden="true"
                >
                    <defs>
                        <linearGradient :id="`dash-wave-${item.key}`" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" :stop-color="item.accentColor" stop-opacity="0.24" />
                            <stop offset="100%" :stop-color="item.accentColor" stop-opacity="0.02" />
                        </linearGradient>
                    </defs>
                    <path :d="item.waveArea" :fill="`url(#dash-wave-${item.key})`" />
                    <path
                        :d="item.waveLine"
                        fill="none"
                        :stroke="item.accentColor"
                        stroke-opacity="0.55"
                        stroke-width="1.6"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                </svg>

                <div class="relative z-10 flex items-center justify-between gap-1.5">
                    <p class="truncate text-xs font-bold text-[#4B5563]">
                        {{ item.label }}
                    </p>
                    <span
                        :class="[
                            'shrink-0 whitespace-nowrap rounded-full px-2 py-0.5 text-[9.5px] font-bold shadow-2xs',
                            selectedStationNo === item.stationNo
                                ? 'bg-[#FF5A1F] text-white'
                                : 'bg-white/90 text-[#6B7280] dark:bg-[#1F2532] dark:text-[#9CA3AF]',
                        ]"
                    >
                        ST{{ item.stationNo }}
                    </span>
                </div>

                <div class="relative z-10 mt-3 flex flex-wrap items-baseline gap-1.5">
                    <p class="text-[22px] font-extrabold leading-none tracking-tight tabular-nums text-[#111827] sm:text-2xl">
                        {{ item.count }}
                    </p>
                    <span
                        :class="[
                            'inline-flex items-center rounded-full px-1.5 py-0.5 text-[10px] font-bold leading-none',
                            item.deltaTone === 'up'
                                ? 'bg-[#FFE4D9] text-[#FF5A1F] dark:bg-[#2B1B15] dark:text-[#FF7847]'
                                : item.deltaTone === 'down'
                                  ? 'bg-[#DCFCE7] text-[#15803D] dark:bg-[#14291E] dark:text-[#4ADE80]'
                                  : 'bg-[#EFECE9] text-[#6B7280] dark:bg-[#1F2532] dark:text-[#9CA3AF]',
                        ]"
                    >
                        {{ item.deltaLabel }}
                    </span>
                </div>

                <div class="relative z-10 mt-2 flex items-center justify-between gap-1.5">
                    <span
                        :class="[
                            'truncate text-[10px] font-semibold',
                            item.healthState === 'online'
                                ? 'text-emerald-600'
                                : item.healthState === 'offline'
                                  ? 'text-red-600'
                                  : 'text-amber-600',
                        ]"
                    >
                        {{
                            item.healthState === 'online'
                                ? t('dashboard.stationOnline')
                                : item.healthState === 'offline'
                                  ? t('dashboard.stationOffline')
                                  : t('dashboard.stationIdle')
                        }}
                    </span>
                    <span class="truncate font-mono text-[9.5px] text-[#8C93A0]">
                        {{ item.lastTime }}
                    </span>
                </div>
            </div>
        </div>

        <div
            class="flex items-stretch border-t border-[#ECEEF2] pt-2.5 xl:shrink-0 xl:border-l xl:border-t-0 xl:pl-3.5 xl:pt-0"
        >
            <div
                class="flex w-full flex-row items-center justify-between gap-3 rounded-[18px] border border-[#FFE1D5] bg-[#FFF7F4] px-4 py-3 dark:border-[#FF5A1F]/25 dark:bg-[#211816] xl:min-w-[148px] xl:flex-col xl:items-stretch xl:justify-between xl:gap-0"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-bold text-[#6B7280]">
                        {{ t('dashboard.throughputLabel') }}
                    </p>
                    <div
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#FF5A1F] text-white shadow-[0_4px_10px_rgba(255,90,31,0.3)]"
                    >
                        <Activity :size="14" />
                    </div>
                </div>

                <div class="text-right xl:mt-2 xl:text-left">
                    <p class="text-[22px] font-extrabold leading-none tracking-tight tabular-nums text-[#111827] sm:text-2xl">
                        {{ lineQuality.throughputPerHour }}
                    </p>
                    <p class="mt-1 whitespace-nowrap text-[10px] font-medium text-[#8C93A0]">
                        {{ t('dashboard.throughputUnit') }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
