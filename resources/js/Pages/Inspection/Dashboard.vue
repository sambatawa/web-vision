<script setup>
import { watch } from 'vue';
import InspectionLayout from '@/Layouts/InspectionLayout.vue';
import {
  Maximize2,
  ArrowUpRight,
  FolderOpen,
  Camera,
  CameraOff,
  Clock,
  ChevronRight,
  LayoutGrid,
  Square
} from 'lucide-vue-next';
import { useDashboard } from '@/composables/useDashboard';
import { useLocale } from '@/composables/useLocale';
import { showAlertModal } from '@/composables/useAlertModal';
import ZoomImageModal from '@/Components/Modals/ZoomImageModal.vue';
import InspectionChartCard from '@/Components/Dashboard/InspectionChartCard.vue';
import StationHealthStrip from '@/Components/Dashboard/StationHealthStrip.vue';
import ConveyorTrackingCard from '@/Components/Dashboard/ConveyorTrackingCard.vue';
import MetricSparkCard from '@/Components/Common/MetricSparkCard.vue';

const {
  activeCapture,
  latestStations,
  activeStation,
  selectedStationNo,
  viewMode,
  stationHealthList,
  lineQuality,
  consecutiveFailAlert,
  conveyorTrack,
  todayCartonStats,
  todayDefectSummary,
  todayFailCartons,
  dbConnected,
  dbError,
  isLoading,
  brokenCam1,
  brokenQuadCams,
  zoomedView,
  zoomedStation,
  zoomedImageBroken,
  zoomedImagePath,
  handleSelectCapture,
  selectStation,
  focusStationSingle,
  setViewMode,
  openZoom,
  closeZoom,
  goToHistory
} = useDashboard();

const { t } = useLocale();

let lastShownStreakKey = '';

watch(
  consecutiveFailAlert,
  (alert) => {
    if (!alert) {
      lastShownStreakKey = '';
      return;
    }
    const key = `${alert.stationNo}-${alert.count}-${alert.defectLabel}`;
    if (key === lastShownStreakKey) return;
    lastShownStreakKey = key;

    showAlertModal({
      variant: 'warning',
      title: t('dashboard.consecutiveAlertTitle'),
      message: t('dashboard.consecutiveAlertDesc', {
        count: alert.count,
        station: alert.stationName,
        defect: alert.defectLabel,
      }),
      details: [
        {
          label: t('alerts.consecutiveStationLabel'),
          value: alert.stationName,
        },
        {
          label: t('alerts.consecutiveDefectLabel'),
          value: alert.defectLabel,
        },
        {
          label: t('alerts.consecutiveCountLabel'),
          value: t('alerts.consecutiveCountValue', { count: alert.count }),
        },
      ],
      showCancel: true,
      cancelText: t('modals.close'),
      confirmText: t('dashboard.inspectStation'),
      onAction: () => focusStationSingle(alert.stationNo),
    });
  },
  { immediate: true }
);
</script>

<template>
    <InspectionLayout :title="t('dashboard.title')">
  <div class="custom-scrollbar min-h-0 flex-1 overflow-y-auto lg:pr-1">
  <div class="grid min-h-full grid-cols-1 items-stretch gap-4 lg:grid-cols-12 lg:gap-5">
    <div class="flex min-h-0 flex-col gap-4 lg:col-span-8 lg:gap-5">
    <StationHealthStrip
      :stations="stationHealthList"
      :defect-summary="todayDefectSummary"
      :selected-station-no="selectedStationNo"
      :line-quality="lineQuality"
    />

    <section
      v-if="activeCapture && activeStation"
      class="vision-grid-bg relative flex min-h-[380px] flex-1 flex-col overflow-hidden rounded-[22px] shadow-[0_4px_20px_rgba(16,24,40,0.08)] sm:min-h-[440px] sm:rounded-[26px]"
    >
      <template v-if="viewMode === 'single'">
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
              {{ t('dashboard.fileNotFound') }}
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
            {{ t('dashboard.noCapture', { station: activeStation.station_name }) }}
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
                  'rounded-full px-2 py-0.5 text-[9px] font-bold backdrop-blur-md sm:px-2.5 sm:text-[11px]',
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

          <div class="flex shrink-0 flex-wrap items-center justify-end gap-2">
            <div
              class="flex max-w-[185px] flex-col gap-1 rounded-full border border-white/15 bg-black/35 p-1 text-white shadow-[0_8px_24px_rgba(0,0,0,0.28)] backdrop-blur-md sm:max-w-[230px]"
            >
              <template v-if="activeStation.defects && activeStation.defects.length > 0">
                <span
                  v-for="(defect, idx) in activeStation.defects.slice(0, 3)"
                  :key="`hud-def-${idx}`"
                  :class="[
                    'rounded-full px-2.5 py-1 text-center text-[10px] font-semibold sm:text-xs',
                    idx === 0
                      ? 'bg-[#FF5A1F] text-white'
                      : 'border border-white/15 bg-black/40 text-white/90'
                  ]"
                >
                  {{ defect.defect_class }} ({{ Math.round(defect.confidence * 100) }}%)
                </span>
              </template>
              <span
                v-else
                class="rounded-full bg-[#10B981]/85 px-2.5 py-1 text-center text-[10px] font-semibold text-white sm:text-xs"
              >
                {{ t('dashboard.normalPass') }}
              </span>
            </div>

            <div class="flex items-center gap-1.5">
              <div class="inline-flex items-center gap-1 rounded-full border border-white/15 bg-black/40 p-1 backdrop-blur-md">
                <button
                  type="button"
                  @click="setViewMode('single')"
                  :title="t('dashboard.singleView')"
                  :aria-label="t('dashboard.singleView')"
                  class="flex h-7 w-7 items-center justify-center rounded-full bg-[#FF5A1F] text-white transition"
                >
                  <Square :size="13" />
                </button>
                <button
                  type="button"
                  @click="setViewMode('quad')"
                  :title="t('dashboard.quadView')"
                  :aria-label="t('dashboard.quadView')"
                  class="flex h-7 w-7 items-center justify-center rounded-full text-white/80 transition hover:bg-white/15 hover:text-white"
                >
                  <LayoutGrid :size="13" />
                </button>
              </div>

              <button
                v-if="activeStation.cam1_image_path"
                type="button"
                @click="openZoom('cam1')"
                :title="t('dashboard.zoomImage')"
                :aria-label="t('dashboard.zoomImage')"
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-white/15 bg-black/40 text-white backdrop-blur-md transition hover:bg-white/20"
              >
                <Maximize2 :size="15" />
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
                {{ activeStation.cam1_image_path || t('dashboard.noPathCam1') }}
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
                :title="t('dashboard.showStation', { name: station.station_name, status: station.status })"
                :class="[
                  'flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-bold sm:gap-2 sm:px-4 sm:py-2 sm:text-xs',
                  selectedStationNo === station.station_no
                    ? 'bg-[#FF5A1F] text-white'
                    : 'bg-[#141414] text-white hover:bg-[#222222]'
                ]"
              >
                <Camera :size="13" class="sm:h-[14px] sm:w-[14px]" />
                <span>ST{{ station.station_no }}</span>
              </button>
            </div>
          </div>
        </div>
      </template>

      <div v-else class="relative z-20 flex flex-1 flex-col gap-3 p-3.5 sm:p-4">
        <div class="flex items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <h2 class="text-sm font-bold text-white sm:text-base">
              {{ t('dashboard.quadView') }}
            </h2>
          </div>

          <div class="inline-flex items-center gap-1 rounded-full border border-white/15 bg-black/40 p-1 backdrop-blur-md">
            <button
              type="button"
              @click="setViewMode('single')"
              :title="t('dashboard.singleView')"
              :aria-label="t('dashboard.singleView')"
              class="flex h-7 w-7 items-center justify-center rounded-full text-white/80 transition hover:bg-white/15 hover:text-white"
            >
              <Square :size="13" />
            </button>
            <button
              type="button"
              @click="setViewMode('quad')"
              :title="t('dashboard.quadView')"
              :aria-label="t('dashboard.quadView')"
              class="flex h-7 w-7 items-center justify-center rounded-full bg-[#FF5A1F] text-white transition"
            >
              <LayoutGrid :size="13" />
            </button>
          </div>
        </div>

        <div class="grid flex-1 grid-cols-1 gap-2.5 sm:grid-cols-2">
          <div
            v-for="st in latestStations"
            :key="`quad-st-${st.station_no}`"
            @click="focusStationSingle(st.station_no)"
            :class="[
              'group relative flex min-h-[168px] cursor-pointer flex-col justify-between overflow-hidden rounded-[18px] border bg-[#11151E] transition',
              selectedStationNo === st.station_no
                ? 'border-[#FF5A1F]'
                : 'border-white/10 hover:border-white/30'
            ]"
          >
            <img
              v-if="st.cam1_image_path && !brokenQuadCams[st.station_no]"
              :src="st.cam1_image_path"
              :alt="st.station_name"
              @error="brokenQuadCams[st.station_no] = true"
              class="absolute inset-0 h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]"
            />
            <div
              v-else
              class="absolute inset-0 flex flex-col items-center justify-center gap-1.5 text-slate-400"
            >
              <CameraOff :size="18" />
              <span class="text-[11px]">{{ t('dashboard.noCapture', { station: st.station_name }) }}</span>
            </div>

            <div class="pointer-events-none absolute inset-x-0 top-0 h-16 bg-gradient-to-b from-black/75 to-transparent" />
            <div class="pointer-events-none absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-black/80 to-transparent" />

            <div class="relative z-10 flex items-center justify-between gap-2 p-2.5">
              <div class="flex items-center gap-1.5">
                <span class="text-xs font-bold text-white">{{ st.station_name }}</span>
                <span
                  :class="[
                    'rounded-full px-2 py-0.5 text-[10px] font-bold',
                    st.status === 'FAIL'
                      ? 'bg-[#FF5A1F]/90 text-white'
                      : 'bg-[#10B981]/85 text-white'
                  ]"
                >
                  {{ st.status }}
                </span>
              </div>

              <button
                v-if="st.cam1_image_path"
                type="button"
                @click.stop="openZoom('cam1', st.station_no)"
                :title="t('dashboard.zoomImage')"
                :aria-label="t('dashboard.zoomImage')"
                class="flex h-7 w-7 items-center justify-center rounded-full border border-white/15 bg-black/45 text-white transition hover:bg-[#FF5A1F]"
              >
                <Maximize2 :size="12" />
              </button>
            </div>

            <div class="relative z-10 flex items-center justify-between gap-2 px-2.5 pb-2.5 text-[11px] text-white/85">
              <span class="truncate font-mono">{{ st.timestamp }}</span>
              <span
                v-if="st.defects && st.defects.length > 0"
                class="truncate rounded-full bg-[#FF5A1F]/90 px-2 py-0.5 text-[10px] font-semibold text-white"
              >
                {{ st.defects[0].defect_class }} ({{ Math.round(st.defects[0].confidence * 100) }}%)
              </span>
              <span
                v-else
                class="rounded-full bg-[#10B981]/85 px-2 py-0.5 text-[10px] font-semibold text-white"
              >
                {{ t('dashboard.normalPass') }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section
      v-else
      class="flex min-h-90 flex-1 flex-col items-center justify-center gap-3 rounded-[26px] bg-white p-8 text-center shadow-[0_1px_2px_rgba(16,24,40,0.03)]"
    >
      <p class="text-base font-semibold text-[#111827]">
        {{ isLoading ? t('dashboard.loadingData') : t('dashboard.noFailData') }}
      </p>
      <p v-if="dbError" class="max-w-md text-xs text-[#FF5A1F]">
        {{ dbError }} - {{ t('dashboard.ensureServer') }}
      </p>
    </section>

    <ConveyorTrackingCard
      :track="conveyorTrack"
      :connected="dbConnected"
    />
    </div>

    <aside class="flex min-h-0 flex-col gap-4 lg:col-span-4 lg:gap-5">
      <InspectionChartCard />

      <div class="flex min-h-0 flex-1 flex-col rounded-[22px] bg-white p-4 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:rounded-[26px] sm:p-6">
        <div class="flex shrink-0 items-center justify-between">
          <div>
            <div class="flex items-center gap-2">
              <h2 class="text-base font-semibold leading-tight tracking-tight text-[#111827] sm:text-lg">{{ t('dashboard.failCartonsTitle') }}</h2>
              <span class="inline-flex rounded-full bg-[#FFF0EA] px-2 py-0.5 font-mono text-[11px] font-bold text-[#FF5A1F]">
                {{ todayFailCartons.length }}
              </span>
            </div>
            <p class="mt-0.5 text-[11px] text-[#8C93A0]">
              {{ t('dashboard.failCartonsSubtitle') }}
            </p>
          </div>
          <button
            @click="goToHistory"
            :title="t('dashboard.viewAllHistory')"
            class="flex h-10 w-10 items-center justify-center rounded-full bg-[#F5F6F8] text-slate-700 transition hover:bg-slate-200/80"
          >
            <ArrowUpRight :size="18" />
          </button>
        </div>

        <div class="mt-3 grid shrink-0 grid-cols-2 gap-2.5">
          <MetricSparkCard
            :label="t('dashboard.passCartons')"
            :value="todayCartonStats.passCartons"
            :delta="`+${todayCartonStats.passRate}%`"
            delta-tone="emerald"
            tone="emerald"
            compact
          />
          <MetricSparkCard
            :label="t('dashboard.failCartons')"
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
                <th class="px-3.5 py-3 text-center font-medium">{{ t('dashboard.colCartonId') }}</th>
                <th class="px-2 py-3 text-center font-medium">{{ t('dashboard.colFindings') }}</th>
                <th class="px-3.5 py-3 text-center font-medium">{{ t('dashboard.colTime') }}</th>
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
                      {{
                        stNo === 1
                          ? t('dashboard.biruShort')
                          : stNo === 2
                            ? t('dashboard.segelShort')
                            : stNo === 3
                              ? t('dashboard.sobekShort')
                              : t('dashboard.bocorShort')
                      }}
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
                  <p class="text-xs font-semibold text-[#111827]">
                    {{ t('dashboard.emptyTodayTitle') }}
                  </p>
                  <p class="mt-0.5 text-[11px] text-[#8C93A0]">
                    {{ t('dashboard.emptyTodayDesc') }}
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
      :title="zoomedStation ? `${zoomedStation.station_name} - CAM 1` : ''"
      @close="closeZoom"
    />
  </div>
  </div>
    </InspectionLayout>
</template>
