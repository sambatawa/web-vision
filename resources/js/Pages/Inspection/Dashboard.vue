<script setup>
import InspectionLayout from '@/Layouts/InspectionLayout.vue';
import {
  RefreshCw,
  Maximize2,
  ArrowUpRight,
  FolderOpen,
  Camera,
  CameraOff
} from 'lucide-vue-next';
import { useDashboard } from '@/composables/useDashboard';
import ZoomImageModal from '@/Components/Modals/ZoomImageModal.vue';
import InspectionChartCard from '@/Components/Dashboard/InspectionChartCard.vue';

const {
  activeCapture,
  latestStations,
  activeStation,
  selectedStationNo,
  cartonStats,
  filteredFailCartons,
  dbConnected,
  dbError,
  isLoading,
  isRefreshing,
  brokenCam1,
  brokenCam2,
  zoomedView,
  zoomedImageBroken,
  zoomedImagePath,
  handleSelectCapture,
  selectStation,
  openZoom,
  closeZoom,
  reloadJsonData,
  goToHistory
} = useDashboard();
</script>

<template>
    <InspectionLayout title="Dashboard">
  <div class="grid min-h-0 flex-1 grid-cols-1 gap-4 lg:grid-cols-12 lg:gap-5">
    <section
      v-if="activeCapture && activeStation"
      class="flex min-h-0 flex-col gap-4 rounded-[26px] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:p-6 lg:col-span-8"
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
                  : 'bg-emerald-50 text-emerald-700'
              ]"
            >
              {{ activeStation.status }}
            </span>
          </div>
          <p class="mt-1 text-xs text-[#8C93A0]">
            Menampilkan tangkapan kamera terbaru untuk {{ activeStation.station_name }}
            <span v-if="activeStation.carton_id && activeStation.carton_id !== '-'">
              (kardus {{ activeStation.carton_id }})
            </span>.
          </p>
        </div>

        <div class="flex items-center gap-2.5">
          <button
            @click="reloadJsonData"
            :disabled="isRefreshing"
            class="flex items-center gap-2 rounded-full bg-[#FF5A1F] px-5 py-2.5 text-xs font-semibold text-white shadow-[0_6px_16px_rgba(255,90,31,0.28)] transition hover:bg-[#EA4D14] disabled:opacity-80"
          >
            <RefreshCw :size="14" :class="{ 'animate-spin': isRefreshing }" />
            <span>Refresh</span>
          </button>
        </div>
      </div>
      <div class="flex min-h-0 flex-1 flex-col gap-4">
        <div
          :class="[
            'grid min-h-65 flex-1 grid-cols-1 gap-4',
            activeStation.station_no >= 3 ? 'sm:grid-cols-2' : ''
          ]"
        >
          <div class="vision-grid-bg relative min-h-60 overflow-hidden rounded-[22px]">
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
                  class="mb-2.5 flex h-11 w-11 items-center justify-center rounded-2xl bg-white/10 text-[#FF5A1F] ring-1 ring-white/15 backdrop-blur-xs"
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
              <p class="mt-1 max-w-xs text-xs text-slate-500">
                Tidak ada capture CAM 1 pada {{ activeStation.station_name }}.
              </p>
            </div>

            <div
              class="absolute left-4 top-4 flex items-center gap-2 rounded-full bg-white/95 px-3.5 py-1.5 text-xs font-semibold text-slate-800 shadow-sm backdrop-blur-xs"
            >
              <span
                :class="[
                  'h-2 w-2 rounded-full',
                  activeStation.cam1_image_path ? 'bg-[#FF5A1F]' : 'bg-slate-400'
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
          <div
            v-if="activeStation.station_no >= 3"
            class="vision-grid-bg relative min-h-60 overflow-hidden rounded-[22px]"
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
                  class="mb-2.5 flex h-11 w-11 items-center justify-center rounded-2xl bg-white/10 text-[#FF5A1F] ring-1 ring-white/15 backdrop-blur-xs"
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
              <p class="mt-1 max-w-xs text-xs text-slate-500">
                Tidak ada capture CAM 2 pada {{ activeStation.station_name }}.
              </p>
            </div>

            <div
              class="absolute left-4 top-4 flex items-center gap-2 rounded-full bg-white/95 px-3.5 py-1.5 text-xs font-semibold text-slate-800 shadow-sm backdrop-blur-xs"
            >
              <span
                :class="[
                  'h-2 w-2 rounded-full',
                  activeStation.cam2_image_path ? 'bg-[#FF5A1F]' : 'bg-slate-400'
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

        <div class="flex shrink-0 flex-col justify-between gap-3 rounded-[22px] bg-[#F5F6F8] p-4 sm:p-5">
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
                    : 'bg-amber-100 text-amber-700'
                ]"
              >
                {{ dbConnected ? 'Online' : isLoading ? 'Memuat...' : 'Offline' }}
              </span>
            </div>
            <div class="flex items-center gap-2 text-xs text-slate-500">
              <span>YOLOv8s-seg (NCNN)</span>
              <span class="font-semibold text-[#111827]">{{ activeStation.inference_ms ?? activeCapture.inference_ms }} ms</span>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
            <button
              v-for="station in latestStations"
              :key="station.station_no"
              @click="selectStation(station.station_no)"
              :class="[
                'flex flex-col justify-between rounded-[14px] px-3.5 py-2.5 text-left transition',
                selectedStationNo === station.station_no
                  ? 'bg-white ring-2 ring-[#FF5A1F] shadow-xs'
                  : 'bg-white/90 hover:bg-white shadow-[0_1px_2px_rgba(16,24,40,0.03)]'
              ]"
            >
              <div class="flex items-center justify-between gap-1">
                <p class="text-xs font-bold text-[#111827]">{{ station.station_name }}</p>
                <span
                  :class="[
                    'rounded-full px-2 py-0.5 text-[10px] font-bold',
                    station.status === 'FAIL'
                      ? 'bg-[#FFF0EA] text-[#FF5A1F]'
                      : 'bg-emerald-50 text-emerald-700'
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
                  class="rounded bg-[#F5F6F8] px-1.5 py-0.5 text-slate-700"
                >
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
      class="flex min-h-90 flex-col items-center justify-center gap-3 rounded-[26px] bg-white p-8 text-center shadow-[0_1px_2px_rgba(16,24,40,0.03)] lg:col-span-8"
    >
      <p class="text-base font-semibold text-[#111827]">
        {{ isLoading ? 'Memuat data inspeksi...' : 'Belum ada data kardus FAIL.' }}
      </p>
      <p v-if="dbError" class="max-w-md text-xs text-[#FF5A1F]">
        {{ dbError }} — pastikan server berjalan.
      </p>
      <button
        @click="reloadJsonData"
        :disabled="isRefreshing"
        class="mt-1 flex items-center gap-2 rounded-full bg-[#FF5A1F] px-5 py-2.5 text-xs font-semibold text-white shadow-[0_6px_16px_rgba(255,90,31,0.28)] transition hover:bg-[#EA4D14] disabled:opacity-80"
      >
        <RefreshCw :size="14" :class="{ 'animate-spin': isRefreshing }" />
        <span>Refresh</span>
      </button>
    </section>

    <!-- Right Sidebar Cards (4 cols) -->
    <aside class="flex min-h-0 flex-col gap-4 lg:col-span-4 lg:gap-5">
      <InspectionChartCard
        :active-station-no="selectedStationNo"
        @select-station="selectStation"
      />

      <div class="flex min-h-0 flex-1 flex-col rounded-[26px] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:p-6">
        <div class="flex shrink-0 items-center justify-between">
          <div>
            <h2 class="text-xl font-semibold tracking-tight text-[#111827]">Kardus FAIL</h2>
            <p class="mt-0.5 text-xs text-[#8C93A0]">
              {{ activeCapture?.date_label || '-' }}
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

        <div class="mt-3 grid shrink-0 grid-cols-2 gap-2.5">
          <div class="rounded-[14px] bg-emerald-50 px-3 py-2">
            <p class="text-[11px] font-medium text-emerald-700/80">Kardus PASS</p>
            <p class="text-base font-bold text-emerald-700">{{ cartonStats.passCartons }}</p>
          </div>
          <div class="rounded-[14px] bg-[#FFF0EA] px-3 py-2">
            <p class="text-[11px] font-medium text-[#FF5A1F]/80">Kardus FAIL</p>
            <p class="text-base font-bold text-[#FF5A1F]">{{ cartonStats.failCartons }}</p>
          </div>
        </div>

        <div class="custom-scrollbar mt-3 flex-1 overflow-auto rounded-[18px] border border-[#ECEEF2]">
          <table class="w-full border-collapse text-left">
            <thead class="sticky top-0 z-10 bg-[#F5F6F8]">
              <tr class="border-b border-[#ECEEF2] text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                <th class="px-3 py-2.5">ID Kardus</th>
                <th class="px-2 py-2.5 text-center">Temuan</th>
                <th class="px-3 py-2.5 text-right">Waktu</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#ECEEF2] bg-white">
              <tr
                v-for="carton in filteredFailCartons"
                :key="carton.id"
                @click="handleSelectCapture(carton.id)"
                :class="[
                  'cursor-pointer transition-colors hover:bg-[#FFF3EE]',
                  activeCapture?.id === carton.id ? 'bg-[#FFF7F4]' : ''
                ]"
              >
                <td class="max-w-[165px] px-3 py-2.5">
                  <p class="truncate font-mono text-xs font-bold text-[#111827]">
                    {{ carton.id }}
                  </p>
                  <p
                    class="mt-0.5 truncate text-[11px] text-[#6B7280]"
                    :title="carton.defects.map((d) => `ST${d.station_no}: ${d.defect_class}`).join(', ')"
                  >
                    {{ carton.defects.map((d) => `ST${d.station_no}: ${d.defect_class}`).join(', ') }}
                  </p>
                </td>
                <td class="whitespace-nowrap px-2 py-2.5 text-center align-middle">
                  <span
                    class="inline-flex rounded-full bg-[#FFF0EA] px-2 py-0.5 text-[10px] font-semibold text-[#FF5A1F]"
                  >
                    {{ carton.defects.length }} FAIL
                  </span>
                </td>
                <td class="whitespace-nowrap px-3 py-2.5 text-right align-middle font-mono text-[11px] text-[#8C93A0]">
                  {{ carton.timestamp }}
                </td>
              </tr>

              <tr v-if="filteredFailCartons.length === 0">
                <td colspan="3" class="px-3 py-8 text-center text-xs text-[#8C93A0]">
                  Tidak ada kardus FAIL yang cocok.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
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
