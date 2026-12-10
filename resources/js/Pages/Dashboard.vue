<script setup>
import {
    RefreshCw,
    FileJson,
    Maximize2,
    ArrowUpRight,
    AlertTriangle,
    FolderOpen,
    Camera,
    CameraOff,
} from 'lucide-vue-next';
import InspectionLayout from '../Layouts/InspectionLayout.vue';
import { useDashboard } from '../composables/useDashboard';
import ZoomImageModal from '../Components/Modals/ZoomImageModal.vue';
import InspectionChartCard from '../Components/Dashboard/InspectionChartCard.vue';

const {
    activeCapture,
    activeStation,
    selectedStationNo,
    cartonStats,
    filteredFailCartons,
    dbConnected,
    dbError,
    isLoading,
    brokenCam1,
    brokenCam2,
    zoomedView,
    zoomedImageBroken,
    zoomedImagePath,
    handleSelectCapture,
    selectStation,
    openZoom,
    closeZoom,
    openJsonModal,
    reloadJsonData,
    goToHistory,
} = useDashboard();
</script>

<template>
    <InspectionLayout title="Dashboard">
        <div class="grid min-h-0 flex-1 grid-cols-1 gap-4 lg:grid-cols-12 lg:gap-5">
            <section
                v-if="activeCapture && activeStation"
                class="iv-fade-up flex min-h-0 flex-col gap-4 rounded-[26px] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:p-6 lg:col-span-8"
            >
                <div class="flex shrink-0 flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-semibold tracking-tight text-[#111827]">
                                Captured Snapshots
                            </h2>
                            <span
                                class="rounded-full bg-[#111827] px-2.5 py-0.5 text-xs font-semibold text-white"
                            >
                                {{ activeStation.station_name }}
                            </span>
                            <span
                                :class="[
                                    'rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                    activeStation.status === 'FAIL'
                                        ? 'bg-[#FFF0EA] text-[#FF5A1F]'
                                        : 'bg-emerald-50 text-emerald-700',
                                ]"
                            >
                                {{ activeStation.status }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-[#8C93A0]">
                            Menampilkan tangkapan kamera untuk kardus {{ activeCapture.id }} pada {{ activeStation.station_name }}.
                        </p>
                    </div>

                    <!-- Action Controls -->
                    <div class="flex items-center gap-2.5">
                        <button
                            @click="reloadJsonData"
                            class="flex items-center gap-2 rounded-full bg-[#FF5A1F] px-5 py-2.5 text-xs font-semibold text-white shadow-[0_6px_16px_rgba(255,90,31,0.28)] transition hover:bg-[#EA4D14]"
                        >
                            <RefreshCw :size="14" />
                            <span>Refresh</span>
                        </button>

                        <button
                            @click="openJsonModal()"
                            title="View JSON Payload"
                            class="flex h-10 w-10 items-center justify-center rounded-full bg-[#F4F5F7] text-slate-700 transition hover:bg-slate-200/80"
                        >
                            <FileJson :size="17" />
                        </button>
                    </div>
                </div>

                <!-- Snapshots Area: 1 Kamera (ST 1-2) atau 2 Kamera (ST 3-4) + Station Selector -->
                <div class="flex min-h-0 flex-1 flex-col gap-4">
                    <Transition name="iv-tab" mode="out-in">
                        <div
                            :key="`${activeCapture.id}-st-${activeStation.station_no}`"
                            :class="[
                                'grid min-h-[260px] flex-1 grid-cols-1 gap-4',
                                activeStation.station_no >= 3 ? 'sm:grid-cols-2' : '',
                            ]"
                        >
                        <!-- Kamera 1 -->
                        <div
                            class="vision-grid-bg relative min-h-[240px] overflow-hidden rounded-[22px]"
                        >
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
                                    class="flex h-full w-full flex-col items-center justify-center p-5 text-center text-slate-300"
                                >
                                    <div
                                        class="mb-2.5 flex h-11 w-11 items-center justify-center rounded-2xl bg-white/10 text-[#FF5A1F] ring-1 ring-white/15 backdrop-blur-sm"
                                    >
                                        <Camera :size="20" />
                                    </div>
                                    <p class="text-sm font-semibold text-white">
                                        {{ activeStation.station_name }}
                                    </p>
                                    <p class="mt-1 max-w-xs text-xs text-slate-400">
                                        File belum ditemukan secara lokal.
                                    </p>
                                </div>
                            </template>
                            <div
                                v-else
                                class="flex h-full w-full flex-col items-center justify-center p-5 text-center text-slate-400"
                            >
                                <div
                                    class="mb-2.5 flex h-11 w-11 items-center justify-center rounded-2xl bg-white/5 text-slate-500 ring-1 ring-white/10"
                                >
                                    <CameraOff :size="20" />
                                </div>
                                <p class="text-sm font-semibold text-slate-300">
                                    CAM 1 Tidak Aktif
                                </p>
                                <p class="mt-1 max-w-xs text-xs text-slate-500">
                                    Tidak ada capture CAM 1 pada {{ activeStation.station_name }}.
                                </p>
                            </div>

                            <div
                                class="absolute left-4 top-4 flex items-center gap-2 rounded-full bg-white/95 px-3.5 py-1.5 text-xs font-semibold text-slate-800 shadow-sm backdrop-blur-sm"
                            >
                                <span
                                    :class="[
                                        'h-2 w-2 rounded-full',
                                        activeStation.cam1_image_path
                                            ? 'bg-[#FF5A1F]'
                                            : 'bg-slate-400',
                                    ]"
                                />
                                <span>CAM 1 - {{ activeStation.timestamp }}</span>
                            </div>

                            <button
                                v-if="activeStation.cam1_image_path"
                                @click="openZoom('cam1')"
                                title="Expand CAM 1 Capture"
                                class="absolute right-4 top-4 flex h-10 w-10 items-center justify-center rounded-full bg-white/95 text-slate-800 shadow-sm transition hover:scale-105 hover:bg-white"
                            >
                                <Maximize2 :size="16" />
                            </button>

                            <div
                                class="absolute bottom-3 left-3 right-3 flex items-center gap-2 rounded-xl bg-black/55 px-3.5 py-2 font-mono text-[11px] text-slate-200 backdrop-blur-md"
                            >
                                <FolderOpen :size="13" class="shrink-0 text-[#FF5A1F]" />
                                <span class="truncate">
                                    {{ activeStation.cam1_image_path || 'Belum ada path CAM 1' }}
                                </span>
                            </div>
                        </div>

                        <!-- Kamera 2 (Khusus Station 3 & 4) -->
                        <div
                            v-if="activeStation.station_no >= 3"
                            class="vision-grid-bg relative min-h-[240px] overflow-hidden rounded-[22px]"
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
                                    class="flex h-full w-full flex-col items-center justify-center p-5 text-center text-slate-300"
                                >
                                    <div
                                        class="mb-2.5 flex h-11 w-11 items-center justify-center rounded-2xl bg-white/10 text-[#FF5A1F] ring-1 ring-white/15 backdrop-blur-sm"
                                    >
                                        <Camera :size="20" />
                                    </div>
                                    <p class="text-sm font-semibold text-white">
                                        {{ activeStation.station_name }}
                                    </p>
                                    <p class="mt-1 max-w-xs text-xs text-slate-400">
                                        File belum ditemukan secara lokal.
                                    </p>
                                </div>
                            </template>
                            <div
                                v-else
                                class="flex h-full w-full flex-col items-center justify-center p-5 text-center text-slate-400"
                            >
                                <div
                                    class="mb-2.5 flex h-11 w-11 items-center justify-center rounded-2xl bg-white/5 text-slate-500 ring-1 ring-white/10"
                                >
                                    <CameraOff :size="20" />
                                </div>
                                <p class="text-sm font-semibold text-slate-300">
                                    CAM 2 Tidak Aktif
                                </p>
                                <p class="mt-1 max-w-xs text-xs text-slate-500">
                                    Tidak ada capture CAM 2 pada {{ activeStation.station_name }}.
                                </p>
                            </div>

                            <div
                                class="absolute left-4 top-4 flex items-center gap-2 rounded-full bg-white/95 px-3.5 py-1.5 text-xs font-semibold text-slate-800 shadow-sm backdrop-blur-sm"
                            >
                                <span
                                    :class="[
                                        'h-2 w-2 rounded-full',
                                        activeStation.cam2_image_path
                                            ? 'bg-[#FF5A1F]'
                                            : 'bg-slate-400',
                                    ]"
                                />
                                <span>CAM 2 - {{ activeStation.timestamp }}</span>
                            </div>

                            <button
                                v-if="activeStation.cam2_image_path"
                                @click="openZoom('cam2')"
                                title="Expand CAM 2 Capture"
                                class="absolute right-4 top-4 flex h-10 w-10 items-center justify-center rounded-full bg-white/95 text-slate-800 shadow-sm transition hover:scale-105 hover:bg-white"
                            >
                                <Maximize2 :size="16" />
                            </button>

                            <div
                                class="absolute bottom-3 left-3 right-3 flex items-center gap-2 rounded-xl bg-black/55 px-3.5 py-2 font-mono text-[11px] text-slate-200 backdrop-blur-md"
                            >
                                <FolderOpen :size="13" class="shrink-0 text-[#FF5A1F]" />
                                <span class="truncate">
                                    {{ activeStation.cam2_image_path || 'Belum ada path CAM 2' }}
                                </span>
                            </div>
                        </div>
                        </div>
                    </Transition>

                    <div
                        class="flex shrink-0 flex-col justify-between gap-3 rounded-[22px] bg-[#F5F6F8] p-4 sm:p-5"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="text-sm font-semibold text-[#111827]">
                                    Klik untuk ganti tampilan kamera
                                </span>
                                <span
                                    :class="[
                                        'rounded-full px-2.5 py-0.5 text-[11px] font-semibold',
                                        dbConnected
                                            ? 'bg-emerald-100/90 text-emerald-700'
                                            : 'bg-amber-100 text-amber-700',
                                    ]"
                                >
                                    {{ dbConnected ? 'Online' : isLoading ? 'Memuat...' : 'Offline' }}
                                </span>
                            </div>
                            <div class="flex items-center gap-2 text-xs text-slate-500">
                                <span>YOLOv8s-seg (NCNN)</span>
                                <span class="font-semibold text-[#111827]">
                                    {{ activeCapture.inference_ms }} ms
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                            <button
                                v-for="station in activeCapture.stations"
                                :key="station.id"
                                @click="selectStation(station.station_no)"
                                :class="[
                                    'flex flex-col justify-between rounded-[14px] px-3.5 py-2.5 text-left transition',
                                    selectedStationNo === station.station_no
                                        ? 'bg-white shadow-sm ring-2 ring-[#FF5A1F]'
                                        : 'bg-white/90 shadow-[0_1px_2px_rgba(16,24,40,0.03)] hover:bg-white',
                                ]"
                            >
                                <div class="flex items-center justify-between gap-1">
                                    <p class="text-xs font-bold text-[#111827]">
                                        {{ station.station_name }}
                                    </p>
                                    <span
                                        :class="[
                                            'rounded-full px-2 py-0.5 text-[10px] font-bold',
                                            station.status === 'FAIL'
                                                ? 'bg-[#FFF0EA] text-[#FF5A1F]'
                                                : 'bg-emerald-50 text-emerald-700',
                                        ]"
                                    >
                                        {{ station.status }}
                                    </span>
                                </div>
                                <div class="mt-1.5 flex items-center gap-1.5 text-[10px] font-medium text-[#8C93A0]">
                                    <span class="rounded bg-[#F5F6F8] px-1.5 py-0.5 text-slate-700">
                                        Kamera 1
                                    </span>
                                    <span
                                        v-if="station.station_no >= 3"
                                        class="rounded bg-[#F5F6F8] px-1.5 py-0.5 text-slate-700">
                                        Kamera 2
                                    </span>
                                </div>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <section
                v-else
                class="flex min-h-[360px] flex-col items-center justify-center gap-3 rounded-[26px] bg-white p-8 text-center shadow-[0_1px_2px_rgba(16,24,40,0.03)] lg:col-span-8"
            >
                <p class="text-base font-semibold text-[#111827]">
                    {{ isLoading ? 'Memuat data inspeksi...' : 'Belum ada data kardus FAIL.' }}
                </p>
                <p v-if="dbError" class="max-w-md text-xs text-[#FF5A1F]">
                    {{ dbError }}
                </p>
                <button
                    @click="reloadJsonData"
                    class="mt-1 flex items-center gap-2 rounded-full bg-[#FF5A1F] px-5 py-2.5 text-xs font-semibold text-white shadow-[0_6px_16px_rgba(255,90,31,0.28)] transition hover:bg-[#EA4D14]"
                >
                    <RefreshCw :size="14" />
                    <span>Load</span>
                </button>
            </section>

            <aside class="iv-fade-up iv-delay-1 flex min-h-0 flex-col gap-4 lg:col-span-4 lg:gap-5">
                <InspectionChartCard
                    :active-station-no="selectedStationNo"
                    @select-station="selectStation"
                />

                <div
                    class="flex min-h-0 flex-1 flex-col rounded-[26px] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:p-6"
                >
                    <div class="flex shrink-0 items-center justify-between">
                        <div>
                            <h2 class="text-xl font-semibold tracking-tight text-[#111827]">
                                Kardus FAIL
                            </h2>
                            <p class="mt-0.5 text-xs text-[#8C93A0]">
                                {{ activeCapture?.date_label}}
                            </p>
                        </div>
                        <button
                            @click="goToHistory"
                            title="Lihat Semua Riwayat"
                            class="flex h-10 w-10 items-center justify-center rounded-full bg-[#F5F6F8] text-slate-700 transition hover:bg-slate-200/80"
                        >
                            <ArrowUpRight :size="18" />
                        </button>
                    </div>

                    <!-- Per-Carton PASS & FAIL Counter Pills -->
                    <div class="mt-3 grid shrink-0 grid-cols-2 gap-2.5">
                        <div class="rounded-[14px] bg-emerald-50 px-3 py-2">
                            <p class="text-[11px] font-medium text-emerald-700/80">Kardus PASS</p>
                            <p class="text-base font-bold text-emerald-700">
                                {{ cartonStats.passCartons }}
                            </p>
                        </div>
                        <div class="rounded-[14px] bg-[#FFF0EA] px-3 py-2">
                            <p class="text-[11px] font-medium text-[#FF5A1F]/80">Kardus FAIL</p>
                            <p class="text-base font-bold text-[#FF5A1F]">
                                {{ cartonStats.failCartons }}
                            </p>
                        </div>
                    </div>

                    <!-- Scrollable List of FAIL Cartons -->
                    <TransitionGroup
                        tag="div"
                        name="iv-list"
                        class="custom-scrollbar mt-3 flex-1 space-y-2.5 overflow-y-auto p-0.5 pr-1"
                    >
                        <button
                            v-for="carton in filteredFailCartons"
                            :key="carton.id"
                            @click="handleSelectCapture(carton.id)"
                            class="flex w-full items-center gap-3.5 rounded-[18px] bg-[#F5F6F8] p-3 text-left transition duration-200 hover:-translate-y-0.5 hover:bg-[#FFF3EE] hover:ring-1 hover:ring-[#FF5A1F]/40"
                        >
                            <div
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-[#FF5A1F] shadow-sm"
                            >
                                <AlertTriangle :size="18" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="truncate text-sm font-semibold text-[#111827]">
                                        {{ carton.id }}
                                    </p>
                                    <span
                                        class="shrink-0 rounded-full bg-white px-2 py-0.5 text-[10px] font-semibold text-[#FF5A1F]"
                                    >
                                        {{ carton.defects.length }} FAIL
                                    </span>
                                </div>
                                <p class="mt-0.5 truncate text-xs text-slate-600">
                                    {{
                                        carton.defects
                                            .map((d) => `ST${d.station_no}: ${d.defect_class}`)
                                            .join(', ')
                                    }}
                                </p>
                                <p class="mt-0.5 truncate text-[11px] text-[#8C93A0]">
                                    {{ carton.timestamp }}
                                </p>
                            </div>
                        </button>

                        <div
                            v-if="filteredFailCartons.length === 0"
                            key="empty-fail-list"
                            class="flex h-24 flex-col items-center justify-center rounded-[18px] bg-[#F5F6F8] p-4 text-center text-xs text-[#8C93A0]"
                        >
                            Tidak ada kardus FAIL yang cocok.
                        </div>
                    </TransitionGroup>
                </div>
            </aside>

            <ZoomImageModal
                :view="zoomedView"
                :image-path="zoomedImagePath"
                :image-broken="zoomedImageBroken"
                @close="closeZoom"
            />
        </div>
    </InspectionLayout>
</template>
