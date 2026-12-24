<script setup>
import { ref, computed, watch } from 'vue';
import {
    Camera,
    CameraOff,
    FolderOpen,
    ExternalLink,
    X,
} from 'lucide-vue-next';
import ZoomableImageViewer from '@/Components/Common/ZoomableImageViewer.vue';
import ZoomImageModal from '@/Components/Modals/ZoomImageModal.vue';

const props = defineProps({
    carton: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['close', 'open-dashboard']);

const selectedStationNo = ref(1);
const brokenCam1 = ref(false);
const fullscreenOpen = ref(false);

function pickDefaultStation(carton) {
    if (!carton || !Array.isArray(carton.stations) || carton.stations.length === 0) return 1;
    const firstFail = carton.stations.find((s) => s.status === 'FAIL');
    return firstFail ? firstFail.station_no : carton.stations[0].station_no;
}

watch(
    () => props.carton?.id,
    (nextId, prevId) => {
        if (nextId && nextId !== prevId) {
            selectedStationNo.value = pickDefaultStation(props.carton);
            brokenCam1.value = false;
            fullscreenOpen.value = false;
        }
        if (!nextId) {
            fullscreenOpen.value = false;
        }
    },
    { immediate: true },
);

watch(selectedStationNo, () => {
    brokenCam1.value = false;
    fullscreenOpen.value = false;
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
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-3 backdrop-blur-sm sm:p-4"
            @click.self="emit('close')"
        >
            <div class="iv-modal-panel relative w-full max-w-5xl">
                <button
                    type="button"
                    @click="emit('close')"
                    aria-label="Tutup detail"
                    class="absolute right-3 top-3 z-30 flex h-9 w-9 items-center justify-center rounded-full bg-[#18181B] text-white shadow-[0_8px_20px_rgba(0,0,0,0.28)] ring-2 ring-white transition hover:bg-[#27272A] dark:bg-[#252C3B] dark:ring-[#161A22] dark:hover:bg-[#333D52] sm:-right-2.5 sm:-top-2.5"
                >
                    <X :size="16" :stroke-width="2.2" />
                </button>

                <div
                    class="custom-scrollbar relative grid max-h-[88dvh] w-full grid-cols-1 overflow-y-auto rounded-[24px] bg-white shadow-2xl dark:bg-[#161A22] sm:rounded-[28px] lg:max-h-[88vh] lg:grid-cols-12 lg:overflow-hidden"
                >
                    <div
                        class="relative flex min-h-0 flex-col justify-between bg-[#FFF0EA] p-5 dark:bg-[#231814] sm:p-7 lg:col-span-5"
                    >
                        <svg
                            class="pointer-events-none absolute -right-12 top-0 hidden h-full w-16 lg:block"
                            viewBox="0 0 80 600"
                            preserveAspectRatio="none"
                            aria-hidden="true"
                        >
                            <path
                                d="M0,0 L12,0 C75,160 75,440 12,600 L0,600 Z"
                                class="fill-[#FFF0EA] dark:fill-[#231814]"
                            />
                        </svg>

                        <div class="custom-scrollbar relative z-10 flex-1 overflow-y-auto pr-1">
                            <p class="text-xs font-medium text-[#FF5A1F]">
                                Detail Kardus
                            </p>

                            <div class="mt-1 flex flex-wrap items-center gap-2">
                                <h3 class="font-mono text-xl font-bold text-[#111827] sm:text-2xl">
                                    {{ carton.id }}
                                </h3>
                                <span
                                    class="inline-flex rounded-md bg-[#FF5A1F] px-2 py-0.5 text-xs font-semibold text-white"
                                >
                                    {{ carton.defects.length }} FAIL
                                </span>
                            </div>

                            <p class="mt-1.5 text-xs text-[#6B7280]">
                                {{ carton.date_label }} - {{ carton.timestamp }} ({{ carton.inference_ms }} ms)
                            </p>

                            <div class="mt-5 space-y-2">
                                <p class="text-xs font-semibold text-[#4B5563]">
                                    Temuan
                                </p>
                                <button
                                    v-for="(defect, idx) in carton.defects"
                                    :key="`${carton.id}-modal-defect-${idx}`"
                                    type="button"
                                    @click="selectedStationNo = defect.station_no"
                                    :class="[
                                        'flex w-full items-center justify-between gap-3 rounded-2xl border px-3.5 py-2.5 text-left transition',
                                        selectedStationNo === defect.station_no
                                            ? 'border-[#FF5A1F] bg-white shadow-[0_6px_16px_rgba(255,90,31,0.12)] dark:bg-[#161A22]'
                                            : 'border-black/5 bg-white/75 hover:bg-white dark:border-white/10 dark:bg-[#161A22]/75 dark:hover:bg-[#161A22]',
                                    ]"
                                >
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-semibold text-[#111827]">
                                            {{ defect.defect_class }}
                                        </p>
                                        <p class="mt-0.5 text-[11px] text-[#6B7280]">
                                            Station {{ defect.station_no }} - {{ defect.camera }}
                                        </p>
                                    </div>
                                    <span
                                        class="shrink-0 rounded-md bg-[#FFF0EA] px-2 py-0.5 text-xs font-semibold text-[#FF5A1F]"
                                    >
                                        {{ Math.round(defect.confidence * 100) }}%
                                    </span>
                                </button>
                            </div>
                        </div>

                        <div class="relative z-10 mt-5 flex flex-wrap items-center gap-2.5 border-t border-black/10 pt-4 dark:border-white/10">
                            <button
                                type="button"
                                @click="emit('open-dashboard', carton.id)"
                                class="flex flex-1 items-center justify-center gap-2 rounded-full bg-[#111827] px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-[#FF5A1F]"
                            >
                                <ExternalLink :size="14" />
                                <span>Buka di Dashboard</span>
                            </button>
                            <button
                                type="button"
                                @click="emit('close')"
                                class="rounded-full border border-black/10 bg-white/80 px-4 py-2.5 text-xs font-semibold text-[#4B5563] transition hover:bg-white hover:text-[#111827] dark:border-white/10 dark:bg-[#161A22]"
                            >
                                Tutup
                            </button>
                        </div>
                    </div>

                    <div
                        class="flex min-h-0 flex-col justify-between gap-4 bg-white p-5 dark:bg-[#161A22] sm:p-7 lg:col-span-7 lg:pl-14"
                    >
                        <div v-if="carton.stations && carton.stations.length > 0" class="flex flex-1 flex-col gap-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-semibold text-[#4B5563]">
                                    Foto per Station
                                </p>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button
                                        v-for="st in carton.stations"
                                        :key="st.id"
                                        type="button"
                                        @click="selectedStationNo = st.station_no"
                                        :class="[
                                            'inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold transition',
                                            selectedStationNo === st.station_no
                                                ? 'bg-[#111827] text-white shadow-sm'
                                                : 'bg-[#F5F6F8] text-[#4B5563] hover:bg-[#ECEEF2] hover:text-[#111827]',
                                        ]"
                                    >
                                        <span>ST {{ st.station_no }}</span>
                                        <span
                                            v-if="st.status"
                                            :class="[
                                                'rounded-full px-1.5 py-0.2 text-[9px] font-extrabold leading-4',
                                                st.status === 'FAIL'
                                                    ? 'bg-[#FF5A1F] text-white'
                                                    : selectedStationNo === st.station_no
                                                      ? 'bg-emerald-500/25 text-emerald-300'
                                                      : 'bg-emerald-50 text-emerald-700',
                                            ]"
                                        >
                                            {{ st.status }}
                                        </span>
                                    </button>
                                </div>
                            </div>

                            <div
                                v-if="activeStation"
                                class="vision-grid-bg relative flex min-h-[220px] flex-1 items-center justify-center overflow-hidden rounded-[18px] shadow-inner sm:min-h-[340px] sm:rounded-[22px]"
                            >
                                <template v-if="activeStation.cam1_image_path">
                                    <ZoomableImageViewer
                                        v-if="!brokenCam1"
                                        :src="activeStation.cam1_image_path"
                                        :alt="activeStation.cam1_image_path"
                                        fit="contain"
                                        show-fullscreen-button
                                        @error="brokenCam1 = true"
                                        @fullscreen="fullscreenOpen = true"
                                    />
                                    <div
                                        v-else
                                        class="flex h-full w-full flex-col items-center justify-center p-5 text-center text-slate-300"
                                    >
                                        <Camera :size="24" class="mb-2 text-[#FF5A1F]" />
                                        <p class="text-xs font-semibold text-white">
                                            {{ activeStation.station_name }} - Kamera 1
                                        </p>
                                        <p class="mt-0.5 text-[11px] text-slate-400">
                                            Preview fallback path gambar
                                        </p>
                                    </div>
                                </template>
                                <div
                                    v-else
                                    class="flex h-full w-full flex-col items-center justify-center p-5 text-center text-slate-400"
                                >
                                    <CameraOff :size="22" class="mb-1.5 text-slate-500" />
                                    <p class="text-xs font-semibold text-slate-300">
                                        Kamera 1 Tidak Aktif
                                    </p>
                                </div>

                                <div
                                    class="pointer-events-none absolute left-3.5 top-3.5 z-10 flex items-center gap-1.5 rounded-full bg-black/55 px-3 py-1 text-[11px] font-semibold text-white backdrop-blur-md"
                                >
                                    <Camera :size="12" class="text-[#FF5A1F]" />
                                    <span>{{ activeStation.station_name }} - CAM 1</span>
                                </div>

                                <div
                                    class="pointer-events-none absolute bottom-3 left-3 right-3 z-10 flex items-center gap-2 rounded-xl bg-black/60 px-3.5 py-2 font-mono text-[10.5px] text-slate-200 backdrop-blur-md"
                                >
                                    <FolderOpen :size="12" class="shrink-0 text-[#FF5A1F]" />
                                    <span class="truncate">
                                        {{ activeStation.cam1_image_path || 'Belum ada path Kamera 1' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <ZoomImageModal
                :view="fullscreenOpen ? 'cam1' : null"
                :image-path="activeStation?.cam1_image_path || ''"
                :image-broken="brokenCam1"
                :title="activeStation ? `${carton.id} - ${activeStation.station_name} - CAM 1` : carton.id"
                @close="fullscreenOpen = false"
            />
        </div>
    </Transition>
</template>
