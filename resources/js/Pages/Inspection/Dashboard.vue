<script setup>
import InspectionLayout from '@/Layouts/InspectionLayout.vue';
import {
  Maximize2,
  ArrowUpRight,
  FolderOpen,
  Camera,
  CameraOff,
  Clock,
  CheckCircle2,
  ChevronRight
} from 'lucide-vue-next';
import { useDashboard } from '@/composables/useDashboard';
import ZoomImageModal from '@/Components/Modals/ZoomImageModal.vue';
import InspectionChartCard from '@/Components/Dashboard/InspectionChartCard.vue';
import MetricSparkCard from '@/Components/Common/MetricSparkCard.vue';

const {
  activeCapture,
  latestStations,
  activeStation,
  selectedStationNo,
  todayCartonStats,
  todayDefectSummary,
  todayFailCartons,
  dbConnected,
  dbError,
  isLoading,
  brokenCam1,
  zoomedView,
  zoomedImageBroken,
  zoomedImagePath,
  handleSelectCapture,
  selectStation,
  openZoom,
  closeZoom,
  goToHistory
} = useDashboard();
</script>

<template>
    <InspectionLayout title="Dashboard">
  <div class="grid min-h-0 flex-1 grid-cols-1 gap-4 lg:grid-cols-12 lg:gap-5">
    <div class="flex min-h-0 flex-col gap-4 lg:col-span-8 lg:gap-5">
    <section
      v-if="activeCapture && activeStation"
      class="vision-grid-bg relative flex min-h-[380px] flex-1 flex-col overflow-hidden rounded-[22px] shadow-[0_4px_20px_rgba(16,24,40,0.08)] sm:min-h-[460px] sm:rounded-[26px] lg:min-h-0"
    >
      <template v-if="activeStation.cam1_image_path">
        <img
          v-if="!brokenCam1"
          :src="activeStation.cam1_image_path"
          :alt="activeStation.cam1_image_path"
          @error="brokenCam1 = true"
          class="absolute inset-0 h-full w-full object-cover"
        />
        <div
          v-else
          class="relative z-10 flex h-full w-full flex-col items-center justify-center p-6 text-center text-slate-300"
        >
          <div
            class="mb-2.5 flex h-12 w-12 items-center justify-center rounded-2xl bg-white/10 text-[#FF5A1F] ring-1 ring-white/15 backdrop-blur-md"
          >
            <Camera :size="22" />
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
        class="relative z-10 flex h-full w-full flex-col items-center justify-center p-6 text-center text-slate-400"
      >
        <div
          class="mb-2.5 flex h-12 w-12 items-center justify-center rounded-2xl bg-white/5 text-slate-400 ring-1 ring-white/10 backdrop-blur-md"
        >
          <CameraOff :size="22" />
        </div>
        <p class="mt-1 max-w-xs text-xs text-slate-400">
          Tidak ada capture CAM 1 pada {{ activeStation.station_name }}.
        </p>
      </div>

      <div
        class="pointer-events-none absolute inset-x-0 top-0 z-10 h-36 bg-gradient-to-b from-black/65 via-black/25 to-transparent"
      />
      <div
        class="pointer-events-none absolute inset-x-0 bottom-0 z-10 h-44 bg-gradient-to-t from-black/75 via-black/30 to-transparent"
      />

      <div class="relative z-20 flex items-start justify-between gap-2.5 p-3.5 sm:gap-4 sm:p-6">
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
            <h2 class="text-md font-bold tracking-tight text-white drop-shadow-sm sm:text-[26px]">
              {{ activeStation.station_name }}
            </h2>
            <span
              :class="[
                'rounded-full px-2 py-0.5 text-[8px] font-bold backdrop-blur-md sm:px-2.5 sm:text-[11px]',
                activeStation.status === 'FAIL'
                  ? 'bg-[#FF5A1F]/90 text-white'
                  : 'bg-[#10B981]/85 text-white'
              ]"
            >
              {{ activeStation.status }}
            </span>
          </div>
          <p class="mt-1 truncate text-[11px] font-medium text-white/75 sm:text-xs">
            <span v-if="activeStation.carton_id && activeStation.carton_id !== '-'">
              {{ activeStation.carton_id }} -
            </span>
            <span>{{ activeStation.timestamp }}</span>
          </p>
        </div>

        <div
          class="flex max-w-[175px] shrink-0 gap-2 rounded-full border border-white/15 bg-black/35 p-2 text-white shadow-[0_8px_24px_rgba(0,0,0,0.28)] backdrop-blur-md sm:max-w-[230px] sm:gap-2.5 sm:rounded-[22px] sm:p-3"
        >
          <div
            v-if="activeStation.defects && activeStation.defects.length > 0"
            class="flex flex-col gap-1.5"
          >
            <span
              v-for="(defect, idx) in activeStation.defects.slice(0, 3)"
              :key="`hud-def-${idx}`"
              :class="[
                'rounded-full px-2 py-1 text-center text-[8px] sm:text-xs font-semibold',
                idx === 0
                  ? 'bg-[#FF5A1F] text-white'
                  : 'border border-white/15 bg-black/40 text-white/90'
              ]"
            >
              {{ defect.defect_class }} ({{ Math.round(defect.confidence * 100) }}%)
            </span>
          </div>
          <span
            v-else
            class="rounded-full bg-[#10B981]/85 px-2 py-1 text-center text-[8px] sm:text-xs font-semibold text-white"
          >
            Normal (PASS)
          </span>

          <div class="flex items-center justify-between gap-3">
            <button
              v-if="activeStation.cam1_image_path"
              type="button"
              @click="openZoom('cam1')"
              title="Perbesar Gambar"
              class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25"
            >
              <Maximize2 :size="13" />
            </button>
          </div>
        </div>
      </div>

      <div class="relative z-20 mt-auto flex flex-col gap-2.5 p-3.5 sm:gap-3 sm:p-6">
        <div class="hidden flex-wrap items-end justify-between gap-3 sm:flex">
          <div
            class="flex max-w-xs items-center gap-2 rounded-full border border-white/15 bg-black/40 px-3.5 py-1.5 font-mono text-[11px] text-white/85 backdrop-blur-md sm:max-w-sm"
          >
            <FolderOpen :size="13" class="shrink-0 text-[#FF5A1F]" />
            <span class="truncate">
              {{ activeStation.cam1_image_path || 'Belum ada path CAM 1' }}
            </span>
          </div>
        </div>

        <div class="flex justify-center pt-1">
          <div
            class="inline-flex flex-wrap items-center justify-center gap-1.5 rounded-full border border-white/25 bg-white/20 p-1 shadow-[0_8px_24px_rgba(0,0,0,0.22)] backdrop-blur-md sm:gap-2 sm:p-1.5"
          >
            <button
              v-for="station in latestStations"
              :key="station.station_no"
              type="button"
              @click="selectStation(station.station_no)"
              :title="`Tampilkan ${station.station_name} (${station.status})`"
              :class="[
                'flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-bold sm:gap-2 sm:px-4 sm:py-2 sm:text-xs',
                selectedStationNo === station.station_no
                  ? 'bg-[#FF5A1F] text-white'
                  : 'bg-[#141414] text-white hover:bg-[#222222]'
              ]"
            >
              <Camera :size="13" class="sm:h-[14px] sm:w-[14px]" />
              <span>ST {{ station.station_no }}</span>
            </button>
          </div>
        </div>
      </div>
    </section>

    <section
      v-else
      class="flex min-h-90 flex-1 flex-col items-center justify-center gap-3 rounded-[26px] bg-white p-8 text-center shadow-[0_1px_2px_rgba(16,24,40,0.03)]"
    >
      <p class="text-base font-semibold text-[#111827]">
        {{ isLoading ? 'Memuat data inspeksi...' : 'Belum ada data kardus FAIL.' }}
      </p>
      <p v-if="dbError" class="max-w-md text-xs text-[#FF5A1F]">
        {{ dbError }} - pastikan server berjalan.
      </p>
    </section>

      <div class="grid shrink-0 grid-cols-2 gap-2.5 sm:grid-cols-5 sm:gap-3">
        <div
          class="relative col-span-2 flex flex-col justify-between overflow-hidden rounded-[20px] border border-[#EFE7E1] bg-[#FAF7F5] px-3.5 pb-6 pt-3 shadow-[0_1px_2px_rgba(16,24,40,0.03)] dark:border-[#242B38] dark:bg-[#161A22] sm:col-span-1 sm:rounded-[22px] sm:px-4 sm:pb-7 sm:pt-3.5"
        >
          <svg
            viewBox="0 0 120 44"
            preserveAspectRatio="none"
            class="pointer-events-none absolute inset-x-0 bottom-0 h-12 w-full"
            aria-hidden="true"
          >
            <defs>
              <linearGradient id="dash-wave-total" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#FF5A1F" stop-opacity="0.28" />
                <stop offset="100%" stop-color="#FF5A1F" stop-opacity="0.02" />
              </linearGradient>
            </defs>
            <path :d="todayDefectSummary.waveArea" fill="url(#dash-wave-total)" />
            <path
              :d="todayDefectSummary.waveLine"
              fill="none"
              stroke="#FF5A1F"
              stroke-opacity="0.5"
              stroke-width="1.6"
              stroke-linecap="round"
              stroke-linejoin="round"
            />
          </svg>

          <div class="relative z-10 flex items-center justify-between gap-2">
            <span
              :class="[
                'inline-flex items-center rounded-full px-2 py-0.5 text-[10.5px] font-bold leading-4',
                todayDefectSummary.deltaTone === 'up'
                  ? 'bg-[#FFE4D9] text-[#FF5A1F] dark:bg-[#2B1B15] dark:text-[#FF7847]'
                  : todayDefectSummary.deltaTone === 'down'
                    ? 'bg-[#DCFCE7] text-[#15803D] dark:bg-[#14291E] dark:text-[#4ADE80]'
                    : 'bg-[#EFECE9] text-[#6B7280] dark:bg-[#1F2532] dark:text-[#9CA3AF]'
              ]"
            >
              {{ todayDefectSummary.deltaLabel }}
            </span>
            <span class="rounded-full bg-white/80 px-2 py-0.5 text-[10px] font-semibold text-[#6B7280] dark:bg-[#1F2532] dark:text-[#9CA3AF]">
              Hari ini
            </span>
          </div>

          <div class="relative z-10 mt-2.5">
            <p class="truncate text-xs font-medium text-[#6B7280]">Total Temuan</p>
            <p class="mt-0.5 text-2xl font-bold leading-none tracking-tight text-[#111827] sm:text-[26px]">
              {{ todayDefectSummary.total }}
            </p>
          </div>
        </div>

        <div
          v-for="item in todayDefectSummary.items"
          :key="item.key"
          class="relative flex flex-col justify-between overflow-hidden rounded-[20px] border border-[#EFE7E1] bg-[#FAF7F5] px-3.5 pb-6 pt-3 text-left shadow-[0_1px_2px_rgba(16,24,40,0.03)] dark:border-[#242B38] dark:bg-[#161A22] sm:rounded-[22px] sm:px-4 sm:pb-7 sm:pt-3.5"
        >
          <svg
            viewBox="0 0 120 44"
            preserveAspectRatio="none"
            class="pointer-events-none absolute inset-x-0 bottom-0 h-12 w-full"
            aria-hidden="true"
          >
            <defs>
              <linearGradient :id="`dash-wave-${item.key}`" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" :stop-color="item.accentColor" stop-opacity="0.28" />
                <stop offset="100%" :stop-color="item.accentColor" stop-opacity="0.02" />
              </linearGradient>
            </defs>
            <path :d="item.waveArea" :fill="`url(#dash-wave-${item.key})`" />
            <path
              :d="item.waveLine"
              fill="none"
              :stroke="item.accentColor"
              stroke-opacity="0.5"
              stroke-width="1.6"
              stroke-linecap="round"
              stroke-linejoin="round"
            />
          </svg>

          <div class="relative z-10 flex items-center justify-between gap-1.5">
            <span
              :class="[
                'inline-flex items-center rounded-full px-2 py-0.5 text-[10.5px] font-bold leading-4',
                item.deltaTone === 'up'
                  ? 'bg-[#FFE4D9] text-[#FF5A1F] dark:bg-[#2B1B15] dark:text-[#FF7847]'
                  : item.deltaTone === 'down'
                    ? 'bg-[#DCFCE7] text-[#15803D] dark:bg-[#14291E] dark:text-[#4ADE80]'
                    : 'bg-[#EFECE9] text-[#6B7280] dark:bg-[#1F2532] dark:text-[#9CA3AF]'
              ]"
            >
              {{ item.deltaLabel }}
            </span>
            <span class="rounded-full bg-white/80 px-2 py-0.5 text-[10px] font-semibold text-[#6B7280] dark:bg-[#1F2532] dark:text-[#9CA3AF]">
              ST {{ item.stationNo }}
            </span>
          </div>

          <div class="relative z-10 mt-2.5">
            <p class="truncate text-xs font-medium text-[#6B7280]">{{ item.label }}</p>
            <p class="mt-0.5 text-2xl font-bold leading-none tracking-tight text-[#111827] sm:text-[26px]">
              {{ item.count }}
            </p>
          </div>
        </div>
      </div>
    </div>

    <aside class="flex min-h-0 flex-col gap-4 lg:col-span-4 lg:gap-5">
      <InspectionChartCard />

      <div class="flex min-h-0 flex-1 flex-col rounded-[22px] bg-white p-4 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:rounded-[26px] sm:p-6">
        <div class="flex shrink-0 items-center justify-between">
          <div>
            <h2 class="text-xl font-semibold tracking-tight text-[#111827]">Kardus FAIL</h2>
            <p class="mt-0.5 text-xs text-[#8C93A0]">
              Hari ini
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
          <MetricSparkCard
            label="Kardus PASS"
            :value="todayCartonStats.passCartons"
            :delta="`+${todayCartonStats.passRate}%`"
            delta-tone="emerald"
            tone="emerald"
            compact
          />
          <MetricSparkCard
            label="Kardus FAIL"
            :value="todayCartonStats.failCartons"
            :delta="`-${todayCartonStats.totalCartons > 0 ? 100 - todayCartonStats.passRate : 0}%`"
            delta-tone="red"
            tone="red"
            compact
          />
        </div>

        <div class="custom-scrollbar mt-3.5 flex-1 overflow-auto rounded-xl border border-[#ECEEF2] bg-white">
          <table class="w-full border-collapse text-left text-sm">
            <thead class="sticky top-0 z-10 bg-[#F5F6F8]">
              <tr class="border-b border-[#ECEEF2] text-xs font-medium text-[#6B7280]">
                <th class="px-3.5 py-3 font-medium">ID Kardus</th>
                <th class="px-2 py-3 text-center font-medium">Temuan</th>
                <th class="px-3.5 py-3 text-right font-medium">Waktu</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#ECEEF2] bg-white">
              <tr
                v-for="carton in todayFailCartons"
                :key="carton.id"
                @click="handleSelectCapture(carton.id)"
                class="group cursor-pointer transition-colors hover:bg-[#FAFAFB]"
              >
                <td class="max-w-[175px] px-3.5 py-3">
                  <div class="flex items-center gap-1.5">
                    <span class="truncate font-mono text-xs font-semibold text-[#111827]">
                      {{ carton.id }}
                    </span>
                  </div>
                  <div class="mt-1 flex flex-wrap items-center gap-1">
                    <span
                      v-for="stNo in [1, 2, 3, 4].filter((n) => carton[`station_${n}`] === 'FAIL')"
                      :key="`${carton.id}-st-tag-${stNo}`"
                      class="inline-flex rounded-md bg-[#F5F6F8] px-1.5 py-0.5 text-[10px] font-medium text-[#4B5563]"
                    >
                      {{ stNo === 1 ? 'Biru' : stNo === 2 ? 'Segel' : stNo === 3 ? 'Sobek' : 'Bocor' }}
                    </span>
                    <span
                      class="truncate text-[11px] text-[#8C93A0]"
                      :title="carton.defects.map((d) => `ST${d.station_no}: ${d.defect_class}`).join(', ')"
                    >
                      {{ carton.defects[0]?.defect_class || '-' }}
                    </span>
                  </div>
                </td>

                <td class="whitespace-nowrap px-2 py-3 text-center align-middle">
                  <span
                    class="inline-flex items-center rounded-md bg-[#FFF0EA] px-2.5 py-1 text-xs font-medium text-[#FF5A1F]"
                  >
                    {{ carton.defects.length }} FAIL
                  </span>
                </td>

                <td class="whitespace-nowrap px-3.5 py-3 text-right align-middle">
                  <div class="inline-flex items-center justify-end gap-1 font-mono text-xs font-medium text-[#6B7280]">
                    <Clock :size="11" class="text-[#9CA3AF]" />
                    <span>{{ carton.timestamp }}</span>
                    <ChevronRight
                      :size="13"
                      class="text-[#9CA3AF] opacity-0 transition-opacity group-hover:opacity-100"
                    />
                  </div>
                </td>
              </tr>

              <tr v-if="todayFailCartons.length === 0">
                <td colspan="3" class="px-4 py-10 text-center">
                  <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                    <CheckCircle2 :size="18" />
                  </div>
                  <p class="mt-2.5 text-xs font-semibold text-[#111827]">
                    Belum ada kardus FAIL hari ini
                  </p>
                  <p class="mt-0.5 text-[11px] text-[#8C93A0]">
                    Semua lini inspeksi berjalan normal.
                  </p>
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
      :title="activeStation ? `${activeStation.station_name} - CAM 1` : ''"
      @close="closeZoom"
    />
  </div>
    </InspectionLayout>
</template>
