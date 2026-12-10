<script setup>
import { ref, computed, watch } from 'vue';
import {
    AlertTriangle,
    Camera,
    CameraOff,
    FileJson,
    FolderOpen,
    ExternalLink,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    carton: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['close', 'open-dashboard', 'open-json']);

const selectedStationNo = ref(1);
const brokenCam1 = ref(false);
const brokenCam2 = ref(false);

function pickDefaultStation(carton) {
    if (!carton || !Array.isArray(carton.stations) || carton.stations.length === 0) return 1;
    const firstFail = carton.stations.find((s) => s.status === 'FAIL');
    return firstFail ? firstFail.station_no : carton.stations[0].station_no;
}

watch(
    () => props.carton,
    (next) => {
        if (next) {
            selectedStationNo.value = pickDefaultStation(next);
            brokenCam1.value = false;
            brokenCam2.value = false;
        }
    },
    { immediate: true },
);

watch(selectedStationNo, () => {
    brokenCam1.value = false;
    brokenCam2.value = false;
});

const activeStation = computed(() => {
    if (!props.carton || !Array.isArray(props.carton.stations)) return null;
    return (
        props.carton.stations.find((s) => s.station_no === selectedStationNo.value) ||
        props.carton.stations[0] ||
        null
    );
});
</script>

<template>
    <Transition name="iv-modal">
        <div
            v-if="carton"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 p-4 backdrop-blur-sm"
            @click.self="emit('close')"
        >
            <div
                class="iv-modal-panel flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-[28px] bg-white shadow-2xl"
            >
            <!-- Modal Header -->
            <div
                class="flex shrink-0 items-start justify-between gap-4 border-b border-[#ECEEF2] px-6 py-4"
            >
                <div class="flex min-w-0 items-center gap-3.5">
                    <div
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#FFF0EA] text-[#FF5A1F]"
                    >
                        <AlertTriangle :size="20" />
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-lg font-bold text-[#111827]">
                                Detail Kardus {{ carton.id }}
                            </h3>
                            <span
                                class="rounded-full bg-[#F5F6F8] px-2.5 py-0.5 text-xs font-medium text-slate-700"
                            >
                                {{ carton.product }}
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-[#8C93A0]">
                            Diinspeksi pada {{ carton.date_label }} pukul {{ carton.timestamp }}
                            dengan waktu proses {{ carton.inference_ms }} ms.
                        </p>
                    </div>
                </div>

                <button
                    @click="emit('close')"
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#F4F5F7] text-slate-600 transition hover:bg-slate-200"
                >
                    <X :size="16" />
                </button>
            </div>

            <!-- Modal Scrollable Body -->
            <div class="custom-scrollbar flex-1 space-y-5 overflow-y-auto p-6">
                <!-- Detail FAIL Breakdown -->
                <div>
                    <p class="mb-2.5 text-xs font-semibold uppercase tracking-wide text-[#8C93A0]">
                        Detail Temuan FAIL pada Kardus Ini
                    </p>
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <button
                            v-for="(defect, idx) in carton.defects"
                            :key="`${carton.id}-modal-defect-${idx}`"
                            @click="selectedStationNo = defect.station_no"
                            :class="[
                                'flex items-center justify-between gap-3 rounded-[16px] px-4 py-3 text-left transition',
                                selectedStationNo === defect.station_no
                                    ? 'bg-[#FFF3EE] ring-1 ring-[#FF5A1F]/40'
                                    : 'bg-[#F5F6F8] hover:bg-[#ECEEF2]',
                            ]"
                        >
                            <div class="flex min-w-0 items-center gap-2.5">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-[#FF5A1F]" />
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-[#111827]">
                                        {{ defect.defect_class }}
                                    </p>
                                    <p class="mt-0.5 text-xs text-[#6B7280]">
                                        Station {{ defect.station_no }} • {{ defect.camera }}
                                    </p>
                                </div>
                            </div>
                            <span
                                class="shrink-0 rounded-full bg-white px-2.5 py-1 text-xs font-bold text-[#FF5A1F] shadow-sm"
                            >
                                {{ Math.round(defect.confidence * 100) }}%
                            </span>
                        </button>
                    </div>
                </div>

                <!-- Station Selector Tabs (Station 1 - 4) -->
                <div v-if="carton.stations && carton.stations.length > 0">
                    <p class="mb-2.5 text-xs font-semibold uppercase tracking-wide text-[#8C93A0]">
                        Capture per Station (ST 1–2: 1 Kamera • ST 3–4: 2 Kamera)
                    </p>
                    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                        <button
                            v-for="st in carton.stations"
                            :key="st.id"
                            @click="selectedStationNo = st.station_no"
                            :class="[
                                'flex flex-col gap-1 rounded-[14px] px-3.5 py-2.5 text-left transition',
                                selectedStationNo === st.station_no
                                    ? 'bg-[#111827] text-white shadow-sm'
                                    : 'bg-[#F5F6F8] text-[#111827] hover:bg-[#ECEEF2]',
                            ]"
                        >
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-xs font-bold">{{ st.station_name }}</span>
                                <span
                                    :class="[
                                        'rounded-full px-2 py-0.5 text-[10px] font-bold',
                                        st.status === 'FAIL'
                                            ? 'bg-[#FF5A1F] text-white'
                                            : selectedStationNo === st.station_no
                                              ? 'bg-emerald-500/20 text-emerald-300'
                                              : 'bg-emerald-50 text-emerald-700',
                                    ]"
                                >
                                    {{ st.status }}
                                </span>
                            </div>
                            <span
                                :class="[
                                    'text-[10px] font-medium',
                                    selectedStationNo === st.station_no
                                        ? 'text-slate-300'
                                        : 'text-[#8C93A0]',
                                ]"
                            >
                                {{ st.station_no >= 3 ? '2 Kamera (Kam 1 & 2)' : '1 Kamera (Kam 1)' }}
                            </span>
                        </button>
                    </div>

                    <!-- Preview Kamera: 1 Kamera (Station 1 & 2) atau 2 Kamera (Station 3 & 4) -->
                    <div
                        v-if="activeStation"
                        :class="[
                            'mt-3 grid grid-cols-1 gap-4',
                            activeStation.station_no >= 3 ? 'sm:grid-cols-2' : '',
                        ]"
                    >
                        <!-- Kamera 1 -->
                        <div class="vision-grid-bg relative h-52 overflow-hidden rounded-[20px]">
                            <template v-if="activeStation.cam1_image_path">
                                <img
                                    v-if="!brokenCam1"
                                    :src="activeStation.cam1_image_path"
                                    :alt="activeStation.cam1_image_path"
                                    @error="brokenCam1 = true"
                                    class="h-full w-full object-cover"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full flex-col items-center justify-center p-4 text-center text-slate-300"
                                >
                                    <Camera :size="22" class="mb-2 text-[#FF5A1F]" />
                                    <p class="text-xs font-semibold text-white">
                                        {{ activeStation.station_name }} • Kamera 1
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-slate-400">
                                        Preview fallback path gambar
                                    </p>
                                </div>
                            </template>
                            <div
                                v-else
                                class="flex h-full w-full flex-col items-center justify-center p-4 text-center text-slate-400"
                            >
                                <CameraOff :size="20" class="mb-1.5 text-slate-500" />
                                <p class="text-xs font-semibold text-slate-300">
                                    Kamera 1 Tidak Aktif
                                </p>
                            </div>

                            <div
                                class="absolute left-3 top-3 flex items-center gap-1.5 rounded-full bg-white/95 px-3 py-1 text-[11px] font-semibold text-slate-800 shadow-sm"
                            >
                                <span
                                    :class="[
                                        'h-2 w-2 rounded-full',
                                        activeStation.cam1_image_path
                                            ? 'bg-[#FF5A1F]'
                                            : 'bg-slate-400',
                                    ]"
                                />
                                <span>Kamera 1</span>
                            </div>

                            <div
                                class="absolute bottom-2.5 left-2.5 right-2.5 flex items-center gap-2 rounded-xl bg-black/55 px-3 py-1.5 font-mono text-[10px] text-slate-200 backdrop-blur-md"
                            >
                                <FolderOpen :size="12" class="shrink-0 text-[#FF5A1F]" />
                                <span class="truncate">
                                    {{ activeStation.cam1_image_path || 'Belum ada path Kamera 1' }}
                                </span>
                            </div>
                        </div>

                        <!-- Kamera 2 (Khusus Station 3 & Station 4) -->
                        <div
                            v-if="activeStation.station_no >= 3"
                            class="vision-grid-bg relative h-52 overflow-hidden rounded-[20px]"
                        >
                            <template v-if="activeStation.cam2_image_path">
                                <img
                                    v-if="!brokenCam2"
                                    :src="activeStation.cam2_image_path"
                                    :alt="activeStation.cam2_image_path"
                                    @error="brokenCam2 = true"
                                    class="h-full w-full object-cover"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full flex-col items-center justify-center p-4 text-center text-slate-300"
                                >
                                    <Camera :size="22" class="mb-2 text-[#FF5A1F]" />
                                    <p class="text-xs font-semibold text-white">
                                        {{ activeStation.station_name }} • Kamera 2
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-slate-400">
                                        Preview fallback path gambar
                                    </p>
                                </div>
                            </template>
                            <div
                                v-else
                                class="flex h-full w-full flex-col items-center justify-center p-4 text-center text-slate-400"
                            >
                                <CameraOff :size="20" class="mb-1.5 text-slate-500" />
                                <p class="text-xs font-semibold text-slate-300">
                                    Kamera 2 Tidak Aktif
                                </p>
                            </div>

                            <div
                                class="absolute left-3 top-3 flex items-center gap-1.5 rounded-full bg-white/95 px-3 py-1 text-[11px] font-semibold text-slate-800 shadow-sm"
                            >
                                <span
                                    :class="[
                                        'h-2 w-2 rounded-full',
                                        activeStation.cam2_image_path
                                            ? 'bg-[#FF5A1F]'
                                            : 'bg-slate-400',
                                    ]"
                                />
                                <span>Kamera 2</span>
                            </div>

                            <div
                                class="absolute bottom-2.5 left-2.5 right-2.5 flex items-center gap-2 rounded-xl bg-black/55 px-3 py-1.5 font-mono text-[10px] text-slate-200 backdrop-blur-md"
                            >
                                <FolderOpen :size="12" class="shrink-0 text-[#FF5A1F]" />
                                <span class="truncate">
                                    {{ activeStation.cam2_image_path || 'Belum ada path Kamera 2' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div
                class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-[#ECEEF2] px-6 py-4"
            >
                <button
                    @click="emit('open-json', carton)"
                    class="flex items-center gap-2 rounded-full border border-[#E6E8EC] bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                >
                    <FileJson :size="14" />
                    <span>Lihat JSON</span>
                </button>

                <div class="flex items-center gap-2.5">
                    <button
                        @click="emit('open-dashboard', carton.id)"
                        class="flex items-center gap-1.5 rounded-full bg-[#111827] px-4 py-2 text-xs font-semibold text-white transition hover:bg-slate-800"
                    >
                        <ExternalLink :size="14" />
                        <span>Buka di Dashboard</span>
                    </button>
                    <button
                        @click="emit('close')"
                        class="rounded-full bg-[#F4F5F7] px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
        </div>
    </Transition>
</template>
