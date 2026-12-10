<script setup>
import { BarChart3, PieChart } from 'lucide-vue-next';
import { useInspectionChart } from '../../composables/useInspectionChart';

defineProps({
    activeStationNo: {
        type: Number,
        default: 1,
    },
});

const emit = defineEmits(['select-station']);

const {
    chartMode,
    cartonStats,
    defectChartData,
    peakDefectLabel,
    donutMetrics,
    setChartMode,
} = useInspectionChart();
</script>

<template>
    <div
        class="shrink-0 rounded-[26px] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:p-6"
    >
        <!-- Header + Mode Switcher -->
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-xl font-semibold tracking-tight text-[#111827]">Grafik Inspeksi</h2>
                <p class="mt-0.5 text-xs text-[#8C93A0]">
                    Ringkasan hasil inspeksi dari {{ cartonStats.totalCartons }} kardus.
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
                    <span>Defect</span>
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
                    <span>Rasio</span>
                </button>
            </div>
        </div>

        <!-- Mode 1 & 2 Switch Transition -->
        <Transition name="iv-tab" mode="out-in">
            <div v-if="chartMode === 'defect'" key="defect" class="mt-4">
                <div class="relative rounded-[20px] bg-[#F5F6F8] px-4 pb-3 pt-4">
                    <div
                        class="pointer-events-none absolute inset-x-4 top-5 flex h-28 flex-col justify-between"
                    >
                        <div class="border-b border-dashed border-slate-300/70" />
                        <div class="border-b border-dashed border-slate-300/70" />
                        <div class="border-b border-dashed border-slate-300/70" />
                    </div>

                    <div class="relative z-10 grid h-40 grid-cols-4 items-end gap-2.5 pt-4">
                        <button
                            v-for="(bar, idx) in defectChartData"
                            :key="bar.key"
                            @click="emit('select-station', bar.stationNo)"
                            :title="`${bar.fullName} (${bar.stationHint}): ${bar.count}`"
                            class="group flex h-full flex-col items-center justify-end gap-1"
                        >
                            <span
                                :class="[
                                    'text-xs font-bold transition duration-200 group-hover:-translate-y-0.5',
                                    bar.count > 0 ? 'text-[#111827]' : 'text-slate-400',
                                ]"
                            >
                                {{ bar.count }}
                            </span>

                            <div class="flex h-24 w-full items-end justify-center">
                                <div
                                    :style="{
                                        height: `${bar.heightPct}%`,
                                        animationDelay: `${idx * 65}ms`,
                                    }"
                                    :class="[
                                        'iv-bar-grow w-9 rounded-b-md rounded-t-xl transition-all duration-300 group-hover:scale-x-105',
                                        bar.count === 0
                                            ? 'bg-slate-200 group-hover:bg-slate-300'
                                            : activeStationNo === bar.stationNo
                                              ? bar.activeBarClass
                                              : bar.barClass,
                                    ]"
                                />
                            </div>

                            <div class="flex flex-col items-center leading-tight">
                                <span
                                    :class="[
                                        'rounded-full px-2 py-0.5 text-[11px] font-semibold transition',
                                        activeStationNo === bar.stationNo
                                            ? 'bg-[#111827] text-white'
                                            : 'text-[#111827] group-hover:text-black',
                                    ]"
                                >
                                    {{ bar.shortLabel }}
                                </span>
                                <span class="mt-0.5 text-[9px] font-medium text-[#8C93A0]">
                                    {{ bar.stationHint }}
                                </span>
                            </div>
                        </button>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between text-xs text-[#8C93A0]">
                    <span>Defect terbanyak</span>
                    <span class="font-semibold text-[#111827]">{{ peakDefectLabel }}</span>
                </div>
            </div>

            <!-- Mode 2: Donut Chart Rasio PASS vs FAIL -->
            <div v-else key="ratio" class="mt-4">
            <div class="flex items-center gap-4 rounded-[20px] bg-[#F5F6F8] p-4">
                <div class="relative flex h-28 w-28 shrink-0 items-center justify-center">
                    <svg class="h-full w-full -rotate-90" viewBox="0 0 110 110">
                        <circle
                            cx="55"
                            cy="55"
                            :r="donutMetrics.radius"
                            fill="none"
                            stroke="#E5E7EB"
                            stroke-width="11"
                        />
                        <circle
                            cx="55"
                            cy="55"
                            :r="donutMetrics.radius"
                            fill="none"
                            stroke="#10B981"
                            stroke-width="11"
                            stroke-linecap="round"
                            :stroke-dasharray="`${donutMetrics.passDash} ${donutMetrics.circumference}`"
                            :stroke-dashoffset="donutMetrics.passOffset"
                            class="transition-all duration-500"
                        />
                        <circle
                            v-if="cartonStats.failCartons > 0"
                            cx="55"
                            cy="55"
                            :r="donutMetrics.radius"
                            fill="none"
                            stroke="#FF5A1F"
                            stroke-width="11"
                            stroke-linecap="round"
                            :stroke-dasharray="`${donutMetrics.failDash} ${donutMetrics.circumference}`"
                            :stroke-dashoffset="donutMetrics.failOffset"
                            class="transition-all duration-500"
                        />
                    </svg>
                    <div class="absolute text-center leading-tight">
                        <p class="text-lg font-bold text-[#111827]">{{ cartonStats.passRate }}%</p>
                        <p class="text-[10px] font-medium text-[#8C93A0]">PASS</p>
                    </div>
                </div>

                <div class="min-w-0 flex-1 space-y-2.5">
                    <div class="flex items-center justify-between rounded-xl bg-white px-3 py-2">
                        <div class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-full bg-emerald-500" />
                            <span class="text-xs font-medium text-slate-600">PASS</span>
                        </div>
                        <span class="text-xs font-bold text-emerald-700">
                            {{ cartonStats.passCartons }} ({{ cartonStats.passRate }}%)
                        </span>
                    </div>

                    <div class="flex items-center justify-between rounded-xl bg-white px-3 py-2">
                        <div class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-full bg-[#FF5A1F]" />
                            <span class="text-xs font-medium text-slate-600">FAIL</span>
                        </div>
                        <span class="text-xs font-bold text-[#FF5A1F]">
                            {{ cartonStats.failCartons }} ({{ donutMetrics.failRate }}%)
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
