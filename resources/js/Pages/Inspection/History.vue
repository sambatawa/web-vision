<script setup>
import { computed, ref, watch } from 'vue';
import InspectionLayout from '@/Layouts/InspectionLayout.vue';
import {
  ArrowDown,
  ArrowUp,
  ArrowUpDown,
  CameraOff,
  Check,
  Eye,
  FileSpreadsheet,
  FileText,
  LayoutGrid,
  Loader2,
  RotateCcw,
  Table2,
  X
} from 'lucide-vue-next';
import { useHistory } from '@/composables/useHistory';
import { useLocale } from '@/composables/useLocale';
import { useTheme } from '@/composables/useTheme';
import { buildDonutMetrics } from '@/utils/donutHelpers';
import MetricSparkCard from '@/Components/Common/MetricSparkCard.vue';
import MonthPickerPopover from '@/Components/Common/MonthPickerPopover.vue';
import SearchInputPill from '@/Components/Common/SearchInputPill.vue';
import TablePagination from '@/Components/Common/TablePagination.vue';
import InspectionTrendChart from '@/Components/History/InspectionTrendChart.vue';
import CartonDetailModal from '@/Components/Modals/CartonDetailModal.vue';

const {
  searchQuery,
  detailCarton,
  exportPeriod,
  exportDate,
  exportMonth,
  exportingFormat,
  exportPeriodSummary,
  columnFilters,
  sortState,
  stationFilteredHistory,
  failCartonLogs,
  filteredHistory,
  paginatedHistory,
  itemsPerPage,
  currentPage,
  totalItems,
  totalPages,
  pageStart,
  pageEnd,
  dailyPassStats,
  sparklineSeries,
  summaryStats,
  goToPage,
  prevPage,
  nextPage,
  toggleSort,
  cycleStationFilter,
  openCartonDetail,
  closeCartonDetail,
  downloadExport
} = useHistory();

const { t, formatDateLabel } = useLocale();
const { isDark } = useTheme();

const viewMode = ref('table');
const brokenThumbIds = ref(new Set());

const todayIso = new Date().toISOString().slice(0, 10);
const breakdownPeriod = ref('all');
const breakdownDate = ref(todayIso);
const breakdownMonth = ref(todayIso.slice(0, 7));

watch(
  () => failCartonLogs.value[0]?.inspected_at,
  (latestIso) => {
    if (!latestIso) return;
    const datePart = String(latestIso).slice(0, 10);
    if (/^\d{4}-\d{2}-\d{2}$/.test(datePart) && breakdownDate.value === todayIso) {
      breakdownDate.value = datePart;
      breakdownMonth.value = datePart.slice(0, 7);
    }
  },
  { immediate: true }
);

const breakdownHistory = computed(() => {
  const list = failCartonLogs.value || [];
  if (breakdownPeriod.value === 'all') return list;
  return list.filter((carton) => {
    const iso = String(carton?.inspected_at || '');
    if (breakdownPeriod.value === 'monthly') {
      return iso.slice(0, 7) === breakdownMonth.value;
    }
    return iso.slice(0, 10) === breakdownDate.value;
  });
});

const stationColumnHeaders = computed(() => [
  { no: 1, code: 'ST1', label: t('dashboard.biru'), short: t('dashboard.biruShort'), color: '#3B82F6' },
  { no: 2, code: 'ST2', label: t('dashboard.segel'), short: t('dashboard.segelShort'), color: '#F59E0B' },
  { no: 3, code: 'ST3', label: t('dashboard.sobek'), short: t('dashboard.sobekShort'), color: '#FF5A1F' },
  { no: 4, code: 'ST4', label: t('dashboard.bocor'), short: t('dashboard.bocorShort'), color: '#E11D48' }
]);

const activeStationFilterCount = computed(() =>
  [1, 2, 3, 4].filter((no) => columnFilters[`station_${no}`] !== 'ALL').length
);

const stationDefectBreakdown = computed(() => {
  const counts = { 1: 0, 2: 0, 3: 0, 4: 0 };
  for (const carton of breakdownHistory.value || []) {
    for (const stNo of [1, 2, 3, 4]) {
      if (carton[`station_${stNo}`] === 'FAIL') {
        counts[stNo] += 1;
      }
    }
  }

  const totalFails = counts[1] + counts[2] + counts[3] + counts[4];
  const maxCount = Math.max(1, counts[1], counts[2], counts[3], counts[4]);

  return stationColumnHeaders.value.map((st) => {
    const count = counts[st.no];
    const sharePct = totalFails > 0 ? Math.round((count / totalFails) * 100) : 0;
    const barPct = count > 0 ? Math.max(8, Math.round((count / maxCount) * 100)) : 0;
    return {
      ...st,
      count,
      sharePct,
      barPct
    };
  });
});

const dominantStation = computed(() => {
  const sorted = [...stationDefectBreakdown.value].sort((a, b) => b.count - a.count);
  return sorted[0]?.count > 0 ? sorted[0] : null;
});

const breakdownTelemetry = computed(() => {
  const list = breakdownHistory.value || [];
  const count = list.length;
  if (count === 0) {
    return {
      avgInferenceMs: 0,
      avgConfidencePct: 0,
      peakDayLabel: '',
      peakDayCount: 0
    };
  }

  let inferenceSum = 0;
  let confidenceSum = 0;
  let confidenceCount = 0;
  const dayCounts = new Map();

  for (const carton of list) {
    inferenceSum += Number(carton.inference_ms ?? 0);
    for (const d of carton.defects || []) {
      const conf = Number(d?.confidence);
      if (Number.isFinite(conf) && conf > 0) {
        confidenceSum += conf;
        confidenceCount += 1;
      }
    }
    const dayKey = String(carton.inspected_at || '').slice(0, 10);
    if (dayKey) {
      dayCounts.set(dayKey, (dayCounts.get(dayKey) || 0) + 1);
    }
  }

  let peakIso = '';
  let peakDayCount = 0;
  for (const [dayKey, dayTotal] of dayCounts.entries()) {
    if (dayTotal > peakDayCount || (dayTotal === peakDayCount && dayKey > peakIso)) {
      peakIso = dayKey;
      peakDayCount = dayTotal;
    }
  }

  let peakDayLabel = '';
  if (peakIso) {
    const formatted = formatDateLabel(peakIso, peakIso);
    const parts = formatted.split(' ');
    peakDayLabel = parts.length >= 2 ? `${parts[0]} ${parts[1].slice(0, 3)}` : formatted;
  }

  return {
    avgInferenceMs: Math.round(inferenceSum / count),
    avgConfidencePct: confidenceCount > 0 ? Math.round((confidenceSum / confidenceCount) * 100) : 0,
    peakDayLabel,
    peakDayCount
  };
});

const stationDonutMetrics = computed(() =>
  buildDonutMetrics(stationDefectBreakdown.value, {
    radius: 44,
    strokeWidth: 11,
    gapPadding: 6
  })
);

const availableExportYears = computed(() => {
  const yearSet = new Set([new Date().getFullYear()]);
  for (const r of failCartonLogs.value || []) {
    const raw = r?.inspected_at || r?.created_at || '';
    const d = new Date(raw.includes('T') ? raw : raw.replace(' ', 'T'));
    if (!Number.isNaN(d.getTime())) yearSet.add(d.getFullYear());
  }
  for (const s of dailyPassStats.value || []) {
    const d = new Date(`${s?.date || ''}T00:00:00`);
    if (!Number.isNaN(d.getTime())) yearSet.add(d.getFullYear());
  }
  return Array.from(yearSet).sort((a, b) => a - b);
});

function toggleQuickStationFail(stNo) {
  const key = `station_${stNo}`;
  columnFilters[key] = columnFilters[key] === 'FAIL' ? 'ALL' : 'FAIL';
  currentPage.value = 1;
}

function resetStationFilters() {
  for (const stNo of [1, 2, 3, 4]) {
    columnFilters[`station_${stNo}`] = 'ALL';
  }
  currentPage.value = 1;
}

function getPrimaryPreviewPath(carton) {
  if (!carton || !Array.isArray(carton.stations)) return '';
  const failWithImg = carton.stations.find((s) => s.status === 'FAIL' && s.cam1_image_path);
  if (failWithImg) return failWithImg.cam1_image_path;
  const anyWithImg = carton.stations.find((s) => s.cam1_image_path);
  return anyWithImg ? anyWithImg.cam1_image_path : '';
}

function markThumbBroken(cartonId) {
  if (!cartonId) return;
  const next = new Set(brokenThumbIds.value);
  next.add(cartonId);
  brokenThumbIds.value = next;
}
</script>

<template>
  <InspectionLayout :title="t('history.title')">
    <div
      class="custom-scrollbar flex min-h-0 min-w-0 flex-1 flex-col gap-4 overflow-x-hidden overflow-y-auto lg:gap-5 lg:pr-1"
      style="scrollbar-gutter: stable;"
    >
      <div class="grid shrink-0 grid-cols-1 items-stretch gap-4 lg:grid-cols-12 lg:gap-5">
        <div class="flex min-w-0 flex-col gap-4 lg:col-span-8 lg:gap-5">
          <div class="grid shrink-0 grid-cols-1 gap-3.5 sm:grid-cols-3 lg:gap-4">
            <MetricSparkCard
              compact
              :label="t('history.totalInspected')"
              :value="summaryStats.totalCartons"
              :unit="t('history.unitCartons')"
              :delta="sparklineSeries.totalDeltaLabel"
              :delta-tone="sparklineSeries.totalDeltaTone"
              tone="gray"
              :points="sparklineSeries.total"
            />

            <MetricSparkCard
              compact
              :label="t('history.passCartons')"
              :value="summaryStats.passCartons"
              :unit="t('history.unitNormal')"
              :delta="sparklineSeries.passDeltaLabel"
              delta-tone="emerald"
              tone="emerald"
              :points="sparklineSeries.pass"
            />

            <MetricSparkCard
              compact
              :label="t('history.failCartons')"
              :value="summaryStats.failCartons"
              :unit="t('history.unitDefect')"
              :delta="sparklineSeries.failDeltaLabel"
              delta-tone="red"
              tone="red"
              :points="sparklineSeries.fail"
            />
          </div>

          <InspectionTrendChart
            class="flex-1"
            :records="stationFilteredHistory"
            :daily-pass-stats="dailyPassStats"
            active-filter-label="FAIL"
          />
        </div>

        <aside
          class="flex flex-col justify-between gap-4 rounded-2xl border border-[#ECEEF2] bg-white p-4 shadow-[0_2px_12px_rgba(16,24,40,0.03)] sm:p-5 lg:col-span-4"
        >
          <div class="flex flex-1 flex-col justify-between gap-4">
            <div class="flex flex-col gap-2.5">
              <div class="flex items-center justify-between gap-2">
                <h3 class="text-sm font-bold tracking-tight text-[#111827] sm:text-base">
                  {{ t('history.defectBreakdownTitle') }}
                </h3>
              </div>

              <div class="flex w-full flex-nowrap items-center justify-between rounded-full bg-[#F5F6F8] p-1 sm:w-fit sm:justify-start">
                <div class="flex shrink-0 items-center gap-0.5 sm:gap-1">
                  <button
                    type="button"
                    @click="breakdownPeriod = 'all'"
                    :class="[
                      'inline-flex h-7 items-center rounded-full px-2 text-[11px] font-semibold leading-none transition-colors duration-200 sm:px-2.5 sm:text-xs',
                      breakdownPeriod === 'all'
                        ? 'bg-[#111827] text-white shadow-xs'
                        : 'text-[#6B7280] hover:text-[#111827]'
                    ]"
                  >
                    {{ t('history.allPeriod') }}
                  </button>
                  <button
                    type="button"
                    @click="breakdownPeriod = 'daily'"
                    :class="[
                      'inline-flex h-7 items-center rounded-full px-2 text-[11px] font-semibold leading-none transition-colors duration-200 sm:px-2.5 sm:text-xs',
                      breakdownPeriod === 'daily'
                        ? 'bg-[#111827] text-white shadow-xs'
                        : 'text-[#6B7280] hover:text-[#111827]'
                    ]"
                  >
                    {{ t('history.daily') }}
                  </button>
                  <button
                    type="button"
                    @click="breakdownPeriod = 'monthly'"
                    :class="[
                      'inline-flex h-7 items-center rounded-full px-2 text-[11px] font-semibold leading-none transition-colors duration-200 sm:px-2.5 sm:text-xs',
                      breakdownPeriod === 'monthly'
                        ? 'bg-[#111827] text-white shadow-xs'
                        : 'text-[#6B7280] hover:text-[#111827]'
                    ]"
                  >
                    {{ t('history.monthly') }}
                  </button>
                </div>

                <div
                  v-if="breakdownPeriod !== 'all'"
                  class="ml-1 flex h-7 shrink-0 items-center sm:ml-1.5"
                >
                  <input
                    v-if="breakdownPeriod === 'daily'"
                    id="breakdown-date-input"
                    name="breakdown_date"
                    v-model="breakdownDate"
                    type="date"
                    min="2024-01-01"
                    :max="`${new Date().getFullYear()}-12-31`"
                    :aria-label="t('history.pickExportDate')"
                    class="box-border h-7 w-[114px] rounded-full border border-[#E6E8EC] bg-white px-2 py-0 font-mono text-[11px] font-semibold leading-none text-[#111827] outline-none transition focus:border-[#FF5A1F] sm:w-[144px] sm:px-2.5 sm:text-xs"
                  />
                  <MonthPickerPopover
                    v-else
                    v-model="breakdownMonth"
                    :years="availableExportYears"
                    :aria-label="t('history.pickExportMonth')"
                  />
                </div>
              </div>
            </div>

            <div class="flex flex-1 flex-col items-center justify-center gap-4 rounded-2xl bg-[#FAF7F5] p-5 dark:bg-[#FF5A1F]/[0.07] sm:flex-row sm:gap-5">
              <div class="relative flex h-44 w-44 shrink-0 items-center justify-center sm:h-48 sm:w-48">
                <svg class="h-full w-full -rotate-90 overflow-visible" viewBox="0 0 110 110">
                  <circle
                    cx="55"
                    cy="55"
                    :r="stationDonutMetrics.radius"
                    fill="none"
                    :stroke="isDark ? '#262D3D' : '#EDEAE7'"
                    :stroke-width="stationDonutMetrics.strokeWidth"
                  />
                  <circle
                    v-for="seg in stationDonutMetrics.segments"
                    :key="`donut-seg-${seg.no}`"
                    cx="55"
                    cy="55"
                    :r="stationDonutMetrics.radius"
                    fill="none"
                    :stroke="seg.color"
                    :stroke-width="stationDonutMetrics.strokeWidth"
                    stroke-linecap="round"
                    :stroke-dasharray="`${seg.dash} ${stationDonutMetrics.circumference}`"
                    :stroke-dashoffset="seg.offset"
                    class="transition-all duration-500"
                  />
                </svg>

                <div class="absolute text-center leading-tight">
                  <p class="text-3xl font-extrabold tabular-nums tracking-tight text-[#111827]">
                    {{ stationDonutMetrics.total }}
                  </p>
                  <p class="mt-0.5 text-xs font-medium text-[#8C93A0]">
                    {{ t('chart.findings') }}
                  </p>
                </div>
              </div>

              <div class="w-full min-w-0 flex-1 divide-y divide-[#ECEEF2]">
                <div
                  v-for="item in stationDonutMetrics.items"
                  :key="`breakdown-${item.no}`"
                  class="flex items-center justify-between gap-2 py-2.5 first:pt-0 last:pb-0"
                >
                  <div class="flex min-w-0 items-center gap-2">
                    <span
                      class="h-2.5 w-2.5 shrink-0 rounded-full shadow-2xs"
                      :style="{ backgroundColor: item.color }"
                    />
                    <span class="truncate text-xs font-medium text-[#6B7280]">
                      <span class="font-bold text-[#111827]">{{ item.code }}</span>
                      {{ item.short }}
                    </span>
                  </div>
                  <div class="flex shrink-0 items-baseline gap-1 tabular-nums">
                    <span class="text-sm font-bold text-[#111827]">{{ item.count }}</span>
                    <span class="text-[11px] font-medium text-[#8C93A0]">({{ item.sharePct }}%)</span>
                  </div>
                </div>
              </div>
            </div>

            <div class="grid grid-cols-2 overflow-hidden rounded-2xl bg-[#FAF7F5] dark:bg-[#FF5A1F]/[0.07]">
              <div class="border-b border-r border-[#ECEEF2] p-3.5 dark:border-[#FF5A1F]/15">
                <p class="truncate text-xs font-semibold text-[#6B7280]">
                  {{ t('history.avgConfidenceLabel') }}
                </p>
                <p class="mt-2 text-lg font-bold tabular-nums leading-tight text-[#111827]">
                  {{ breakdownTelemetry.avgConfidencePct }}%
                </p>
              </div>

              <div class="border-b border-[#ECEEF2] p-3.5 dark:border-[#FF5A1F]/15">
                <p class="truncate text-xs font-semibold text-[#6B7280]">
                  {{ t('history.peakFailDayLabel') }}
                </p>
                <div class="mt-2 flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5 leading-tight">
                  <p class="text-lg font-bold tabular-nums text-[#111827]">
                    <template v-if="breakdownTelemetry.peakDayLabel">
                      {{ breakdownTelemetry.peakDayLabel }}
                    </template>
                    <template v-else>
                      <span class="text-sm font-medium text-[#8C93A0]">{{ t('history.noPeakDay') }}</span>
                    </template>
                  </p>
                  <span
                    v-if="breakdownTelemetry.peakDayCount > 0"
                    class="text-xs font-semibold tabular-nums text-[#8C93A0]"
                  >
                    {{ breakdownTelemetry.peakDayCount }} FAIL
                  </span>
                </div>
              </div>

              <div class="border-r border-[#ECEEF2] p-3.5 dark:border-[#FF5A1F]/15">
                <p class="truncate text-xs font-semibold text-[#6B7280]">
                  {{ t('history.dominantStation') }}
                </p>
                <div class="mt-2 flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5 leading-tight">
                  <p class="inline-flex items-center gap-1.5 text-lg font-bold text-[#111827]">
                    <template v-if="dominantStation">
                      <span
                        class="h-2.5 w-2.5 shrink-0 rounded-full"
                        :style="{ backgroundColor: dominantStation.color }"
                      />
                      <span>{{ dominantStation.code }} {{ dominantStation.short }}</span>
                    </template>
                    <template v-else>
                      <span class="text-sm font-medium text-[#8C93A0]">{{ t('history.noDominantStation') }}</span>
                    </template>
                  </p>
                  <span
                    v-if="dominantStation"
                    class="text-xs font-semibold tabular-nums text-[#8C93A0]"
                  >
                    {{ dominantStation.sharePct }}%
                  </span>
                </div>
              </div>

              <div class="p-3.5">
                <p class="truncate text-xs font-semibold text-[#6B7280]">
                  {{ t('history.avgInferenceLabel') }}
                </p>
                <p class="mt-2 text-lg font-bold tabular-nums leading-tight text-[#111827]">
                  {{ breakdownTelemetry.avgInferenceMs }}
                  <span class="text-xs font-semibold text-[#8C93A0]">ms</span>
                </p>
              </div>
            </div>
          </div>
        </aside>
      </div>

      <section
        class="flex flex-1 flex-col rounded-2xl border border-[#ECEEF2] bg-white p-4 shadow-[0_2px_14px_rgba(16,24,40,0.03)] sm:p-5"
      >
        <div class="flex shrink-0 flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="text-base font-bold leading-tight tracking-tight text-[#111827] sm:text-lg">
              {{ t('history.heading') }}
            </h2>
            <p class="mt-0.5 text-xs text-[#8C93A0]">
              {{ t('history.subtitle') }}
            </p>
          </div>

          <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
            <SearchInputPill
              id="history-search-input"
              name="history_search"
              v-model="searchQuery"
              :aria-label="t('history.searchAria')"
              :placeholder="t('history.searchPlaceholder')"
            />

            <div class="flex w-full flex-nowrap items-center justify-between rounded-full bg-[#F5F6F8] p-1 sm:w-auto sm:justify-start">
              <div class="flex shrink-0 items-center gap-0.5 sm:gap-1">
                <button
                  type="button"
                  @click="exportPeriod = 'all'"
                  :class="[
                    'inline-flex h-7 items-center rounded-full px-2 text-[11px] font-semibold leading-none transition-colors duration-200 sm:px-3 sm:text-xs',
                    exportPeriod === 'all'
                      ? 'bg-[#111827] text-white shadow-xs'
                      : 'text-[#6B7280] hover:text-[#111827]'
                  ]"
                >
                  {{ t('history.allPeriod') }}
                </button>
                <button
                  type="button"
                  @click="exportPeriod = 'daily'"
                  :class="[
                    'inline-flex h-7 items-center rounded-full px-2 text-[11px] font-semibold leading-none transition-colors duration-200 sm:px-3 sm:text-xs',
                    exportPeriod === 'daily'
                      ? 'bg-[#111827] text-white shadow-xs'
                      : 'text-[#6B7280] hover:text-[#111827]'
                  ]"
                >
                  {{ t('history.daily') }}
                </button>
                <button
                  type="button"
                  @click="exportPeriod = 'monthly'"
                  :class="[
                    'inline-flex h-7 items-center rounded-full px-2 text-[11px] font-semibold leading-none transition-colors duration-200 sm:px-3 sm:text-xs',
                    exportPeriod === 'monthly'
                      ? 'bg-[#111827] text-white shadow-xs'
                      : 'text-[#6B7280] hover:text-[#111827]'
                  ]"
                >
                  {{ t('history.monthly') }}
                </button>
              </div>

              <div
                :class="[
                  'flex h-7 shrink-0 items-center transition-[width,opacity,margin] duration-200 ease-out',
                  exportPeriod === 'all'
                    ? 'pointer-events-none ml-0 w-0 overflow-hidden opacity-0'
                    : exportPeriod === 'monthly'
                      ? 'ml-1 w-[104px] overflow-visible opacity-100 sm:ml-1.5 sm:w-[144px]'
                      : 'ml-1 w-[114px] overflow-visible opacity-100 sm:ml-1.5 sm:w-[144px]'
                ]"
                :aria-hidden="exportPeriod === 'all'"
              >
                <input
                  v-if="exportPeriod !== 'monthly'"
                  id="export-date-input"
                  name="export_date"
                  v-model="exportDate"
                  type="date"
                  min="2024-01-01"
                  :max="`${new Date().getFullYear()}-12-31`"
                  :tabindex="exportPeriod === 'daily' ? 0 : -1"
                  :aria-label="t('history.pickExportDate')"
                  class="box-border h-7 w-[114px] rounded-full border border-[#E6E8EC] bg-white px-2 py-0 font-mono text-[11px] font-semibold leading-none text-[#111827] outline-none transition focus:border-[#FF5A1F] sm:w-[144px] sm:px-2.5 sm:text-xs"
                />
                <MonthPickerPopover
                  v-else
                  v-model="exportMonth"
                  :years="availableExportYears"
                  :aria-label="t('history.pickExportMonth')"
                />
              </div>
            </div>

            <div class="flex w-full items-center gap-2 sm:w-auto">
              <button
                type="button"
                :disabled="Boolean(exportingFormat)"
                :title="
                  exportPeriodSummary.hasData
                    ? t('history.exportReadyCount', { count: exportPeriodSummary.totalCount })
                    : t('history.exportNoData')
                "
                @click="downloadExport('excel')"
                :class="[
                  'flex flex-1 items-center justify-center gap-1.5 rounded-full bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-[0_3px_10px_rgba(5,150,105,0.22)] transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50 sm:flex-none',
                  !exportPeriodSummary.hasData ? 'opacity-65 hover:opacity-80' : ''
                ]"
              >
                <Loader2 v-if="exportingFormat === 'excel'" :size="14" class="animate-spin" />
                <FileSpreadsheet v-else :size="14" />
                <span>{{ exportingFormat === 'excel' ? t('history.exportDownloading') : 'Excel' }}</span>
              </button>

              <button
                type="button"
                :disabled="Boolean(exportingFormat)"
                :title="
                  exportPeriodSummary.hasData
                    ? t('history.exportReadyCount', { count: exportPeriodSummary.totalCount })
                    : t('history.exportNoData')
                "
                @click="downloadExport('pdf')"
                :class="[
                  'flex flex-1 items-center justify-center gap-1.5 rounded-full bg-[#FF5A1F] px-4 py-2 text-xs font-semibold text-white shadow-[0_3px_10px_rgba(255,90,31,0.24)] transition hover:bg-[#EA4D14] disabled:cursor-not-allowed disabled:opacity-50 sm:flex-none',
                  !exportPeriodSummary.hasData ? 'opacity-65 hover:opacity-80' : ''
                ]"
              >
                <Loader2 v-if="exportingFormat === 'pdf'" :size="14" class="animate-spin" />
                <FileText v-else :size="14" />
                <span>{{ exportingFormat === 'pdf' ? t('history.exportDownloading') : 'PDF' }}</span>
              </button>
            </div>
          </div>
        </div>

        <div class="mt-3.5 flex flex-wrap items-center justify-between gap-2.5 border-y border-[#ECEEF2] py-2.5">
          <div class="flex flex-wrap items-center gap-1.5">
            <button
              type="button"
              @click="resetStationFilters"
              :class="[
                'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold transition',
                activeStationFilterCount === 0
                  ? 'border-[#111827] bg-[#111827] text-white'
                  : 'border-[#E6E8EC] bg-[#FAFAFB] text-[#4B5563] hover:bg-[#F5F6F8] hover:text-[#111827]'
              ]"
            >
              <span>{{ t('history.quickFilterAll') }}</span>
            </button>

            <button
              v-for="st in stationDefectBreakdown"
              :key="`chip-st-${st.no}`"
              type="button"
              @click="toggleQuickStationFail(st.no)"
              :class="[
                'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold transition',
                columnFilters[`station_${st.no}`] === 'FAIL'
                  ? 'border-[#FF5A1F] bg-[#FF5A1F] text-white shadow-xs'
                  : 'border-[#E6E8EC] bg-white text-[#4B5563] hover:bg-[#F5F6F8] hover:text-[#111827]'
              ]"
            >
              <span class="font-mono text-[11px] font-bold">{{ st.code }}</span>
              <span class="hidden sm:inline">{{ st.short }}</span>
            </button>

            <button
              v-if="activeStationFilterCount > 0"
              type="button"
              @click="resetStationFilters"
              :aria-label="t('history.quickFilterReset')"
              :title="t('history.quickFilterReset')"
              class="inline-flex items-center justify-center gap-1 rounded-full p-1 text-xs font-semibold text-[#6B7280] transition hover:bg-[#F5F6F8] hover:text-[#111827] sm:px-2.5 sm:py-1"
            >
              <RotateCcw :size="13" />
              <span class="hidden sm:inline">{{ t('history.quickFilterReset') }}</span>
            </button>
          </div>

          <div class="inline-flex items-center rounded-full border border-[#E6E8EC] bg-[#F5F6F8] p-0.5">
            <button
              type="button"
              @click="viewMode = 'table'"
              :class="[
                'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold transition',
                viewMode === 'table'
                  ? 'bg-white text-[#111827] shadow-2xs'
                  : 'text-[#6B7280] hover:text-[#111827]'
              ]"
            >
              <Table2 :size="13" />
              <span>{{ t('history.viewTable') }}</span>
            </button>
            <button
              type="button"
              @click="viewMode = 'grid'"
              :class="[
                'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold transition',
                viewMode === 'grid'
                  ? 'bg-white text-[#111827] shadow-2xs'
                  : 'text-[#6B7280] hover:text-[#111827]'
              ]"
            >
              <LayoutGrid :size="13" />
              <span>{{ t('history.viewGrid') }}</span>
            </button>
          </div>
        </div>

        <div
          v-if="viewMode === 'table'"
          class="mt-3.5 overflow-x-auto rounded-xl border border-[#ECEEF2] bg-white"
        >
          <table class="w-full min-w-[920px] border-collapse text-left text-sm">
            <thead>
              <tr class="sticky top-0 z-10 divide-x divide-[#ECEEF2] border-b border-[#ECEEF2] bg-[#F5F6F8] text-xs font-semibold text-[#6B7280]">
                <th class="w-12 px-3 py-3 text-center">{{ t('history.colNo') }}</th>
                <th class="w-16 px-3 py-3 text-center">{{ t('history.colAction') }}</th>
                <th class="px-3.5 py-3 text-center">
                  <button
                    type="button"
                    @click="toggleSort('id')"
                    class="inline-flex items-center justify-center gap-1.5 font-semibold transition hover:text-[#111827]"
                  >
                    <span>{{ t('history.colCartonId') }}</span>
                    <ArrowUp v-if="sortState.key === 'id' && sortState.direction === 'asc'" :size="12" class="text-[#FF5A1F]" />
                    <ArrowDown v-else-if="sortState.key === 'id' && sortState.direction === 'desc'" :size="12" class="text-[#FF5A1F]" />
                    <ArrowUpDown v-else :size="12" class="opacity-50" />
                  </button>
                </th>
                <th class="px-3.5 py-3 text-center">
                  <button
                    type="button"
                    @click="toggleSort('inspected_at')"
                    class="inline-flex items-center justify-center gap-1.5 font-semibold transition hover:text-[#111827]"
                  >
                    <span>{{ t('history.colTime') }}</span>
                    <ArrowUp v-if="sortState.key === 'inspected_at' && sortState.direction === 'asc'" :size="12" class="text-[#FF5A1F]" />
                    <ArrowDown v-else-if="sortState.key === 'inspected_at' && sortState.direction === 'desc'" :size="12" class="text-[#FF5A1F]" />
                    <ArrowUpDown v-else :size="12" class="opacity-50" />
                  </button>
                </th>
                <th
                  v-for="stCol in stationColumnHeaders"
                  :key="`header-st-${stCol.no}`"
                  class="whitespace-nowrap px-3 py-3 text-center"
                >
                  <button
                    type="button"
                    @click="cycleStationFilter(stCol.no)"
                    :title="t('history.filterHint', { label: stCol.label })"
                    class="inline-flex items-center justify-center gap-1.5 font-semibold transition hover:text-[#111827]"
                  >
                    <span>{{ stCol.label }}</span>
                    <span
                      v-if="columnFilters[`station_${stCol.no}`] === 'FAIL'"
                      class="rounded-md bg-[#FFF0EA] px-1.5 py-0.5 text-[10px] font-semibold leading-none text-[#FF5A1F]"
                    >
                      FAIL
                    </span>
                    <span
                      v-else-if="columnFilters[`station_${stCol.no}`] === 'PASS'"
                      class="rounded-md bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-emerald-700"
                    >
                      PASS
                    </span>
                    <ArrowUpDown v-else :size="12" class="opacity-50" />
                  </button>
                </th>
                <th class="px-3.5 py-3 text-center">
                  <button
                    type="button"
                    @click="toggleSort('defects')"
                    class="inline-flex items-center justify-center gap-1.5 font-semibold transition hover:text-[#111827]"
                  >
                    <span>{{ t('history.colFindings') }}</span>
                    <ArrowUp v-if="sortState.key === 'defects' && sortState.direction === 'asc'" :size="12" class="text-[#FF5A1F]" />
                    <ArrowDown v-else-if="sortState.key === 'defects' && sortState.direction === 'desc'" :size="12" class="text-[#FF5A1F]" />
                    <ArrowUpDown v-else :size="12" class="opacity-50" />
                  </button>
                </th>
                <th class="px-3.5 py-3 text-center">
                  <button
                    type="button"
                    @click="toggleSort('inference_ms')"
                    class="inline-flex items-center justify-center gap-1.5 font-semibold transition hover:text-[#111827]"
                  >
                    <span>{{ t('history.colInference') }}</span>
                    <ArrowUp v-if="sortState.key === 'inference_ms' && sortState.direction === 'asc'" :size="12" class="text-[#FF5A1F]" />
                    <ArrowDown v-else-if="sortState.key === 'inference_ms' && sortState.direction === 'desc'" :size="12" class="text-[#FF5A1F]" />
                    <ArrowUpDown v-else :size="12" class="opacity-50" />
                  </button>
                </th>
              </tr>
            </thead>

            <tbody class="divide-y divide-[#ECEEF2] bg-white">
              <tr
                v-for="(carton, index) in paginatedHistory"
                :key="carton.id"
                class="divide-x divide-[#ECEEF2] transition-colors hover:bg-[#FAFAFB]"
              >
                <td class="px-3 py-1 text-center font-mono text-xs font-medium tabular-nums text-[#8C93A0]">
                  {{ (currentPage - 1) * itemsPerPage + index + 1 }}
                </td>

                <td class="whitespace-nowrap px-3 py-1">
                  <div class="flex items-center justify-center">
                    <div class="group relative inline-flex">
                      <button
                        type="button"
                        @click="openCartonDetail(carton)"
                        :aria-label="t('history.view')"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[#E6E8EC] bg-white text-[#4B5563] shadow-2xs transition hover:border-[#FF5A1F]/40 hover:bg-[#FFF0EA] hover:text-[#FF5A1F]"
                      >
                        <Eye :size="14" />
                      </button>
                      <span
                        class="pointer-events-none absolute left-0 top-full z-30 mt-1.5 hidden whitespace-nowrap rounded-md bg-[#111827] px-2 py-1 text-[11px] font-medium text-white shadow-md group-hover:block"
                      >
                        {{ t('history.view') }}
                      </span>
                    </div>
                  </div>
                </td>

                <td class="whitespace-nowrap px-3 py-1">
                  <span class="font-mono text-xs font-bold tabular-nums text-[#111827]">
                    {{ carton.id }}
                  </span>
                </td>

                <td class="whitespace-nowrap px-3 py-1 font-mono text-xs tabular-nums text-[#6B7280]">
                  <span class="font-semibold text-[#111827]">{{ formatDateLabel(carton.inspected_at || carton.date_label, carton.date_label) }}</span>
                  <span class="ml-1.5 text-[11px] text-[#8C93A0]">{{ carton.timestamp }}</span>
                </td>

                <td
                  v-for="stNo in [1, 2, 3, 4]"
                  :key="`${carton.id}-col-st-${stNo}`"
                  class="px-3 py-1 text-center"
                >
                  <span
                    v-if="carton[`station_${stNo}`] === 'FAIL'"
                    class="inline-flex items-center rounded-md bg-[#FFF0EA] px-2.5 py-1 text-xs font-medium text-[#FF5A1F]"
                  >
                    FAIL
                  </span>
                  <span
                    v-else-if="carton[`station_${stNo}`] === 'PASS'"
                    class="inline-flex items-center rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700"
                  >
                    PASS
                  </span>
                  <span v-else class="text-xs text-[#9CA3AF]">-</span>
                </td>

                <td class="px-3 py-1 text-center">
                  <span
                    class="inline-flex items-center rounded-md bg-[#FFF0EA] px-2.5 py-1 font-mono text-xs font-bold tabular-nums text-[#FF5A1F]"
                  >
                    {{ carton.defects.length }} FAIL
                  </span>
                </td>

                <td class="whitespace-nowrap px-3 py-1 text-center font-mono text-xs font-medium tabular-nums text-[#6B7280]">
                  {{ carton.inference_ms }} ms
                </td>
              </tr>

              <tr v-if="paginatedHistory.length === 0">
                <td colspan="10" class="px-4 py-12 text-center text-xs text-[#8C93A0]">
                  {{ t('history.empty') }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-else class="mt-3.5">
          <div
            v-if="paginatedHistory.length > 0"
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
          >
            <article
              v-for="carton in paginatedHistory"
              :key="`grid-${carton.id}`"
              @click="openCartonDetail(carton)"
              class="group flex cursor-pointer flex-col justify-between gap-3 rounded-2xl border border-[#E2E5E9] bg-[#F4F5F3] p-3.5 shadow-[0_2px_10px_rgba(16,24,40,0.04)] transition-shadow duration-200 hover:shadow-[0_10px_24px_rgba(16,24,40,0.1)] dark:border-[#2A3244] dark:bg-[#1A1F29] dark:hover:shadow-[0_12px_28px_rgba(0,0,0,0.45)]"
            >
              <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                  <h3 class="truncate font-mono text-xs font-extrabold tracking-tight text-[#111827]">
                    {{ carton.id }}
                  </h3>
                  <p class="mt-0.5 truncate text-[11px] font-medium text-[#8C93A0]">
                    {{ formatDateLabel(carton.inspected_at || carton.date_label, carton.date_label) }} · {{ carton.timestamp }}
                  </p>
                </div>
                <span class="shrink-0 rounded-full bg-[#FF5A1F] px-2.5 py-0.5 font-mono text-[10px] font-bold tabular-nums text-white">
                  {{ carton.defects.length }} FAIL
                </span>
              </div>

              <div class="vision-grid-bg relative aspect-[16/10] w-full overflow-hidden rounded-xl border border-black/5 dark:border-white/10">
                <img
                  v-if="getPrimaryPreviewPath(carton) && !brokenThumbIds.has(carton.id)"
                  :src="getPrimaryPreviewPath(carton)"
                  :alt="carton.id"
                  loading="lazy"
                  @error="markThumbBroken(carton.id)"
                  class="h-full w-full object-cover"
                />
                <div
                  v-else
                  class="flex h-full w-full flex-col items-center justify-center gap-1 text-slate-400"
                >
                  <CameraOff :size="20" class="text-slate-500" />
                  <span class="text-[11px]">{{ t('history.noPreview') }}</span>
                </div>

                <span class="pointer-events-none absolute bottom-2 right-2 rounded-full bg-black/65 px-2 py-0.5 font-mono text-[10px] font-semibold tabular-nums text-white backdrop-blur-xs">
                  {{ carton.inference_ms }} ms
                </span>
              </div>

              <div class="flex flex-col gap-2.5">
                <p
                  v-if="carton.defects?.[0]"
                  class="truncate font-mono text-[11px] font-medium text-[#4B5563]"
                >
                  <span class="font-bold text-[#FF5A1F]">[</span>
                  <span class="px-1">{{ carton.defects[0].defect_class }}</span>
                  <span class="font-bold text-[#FF5A1F]">]</span>
                </p>

                <div class="grid grid-cols-4 gap-1.5 border-t border-[#E2E5E9]/80 pt-2.5 dark:border-[#2A3244]">
                  <div
                    v-for="stCol in stationColumnHeaders"
                    :key="`grid-st-${carton.id}-${stCol.no}`"
                    :class="[
                      'flex items-center justify-center gap-0.5 rounded-full py-1 font-mono text-[10px] font-bold',
                      carton[`station_${stCol.no}`] === 'FAIL'
                        ? 'bg-[#FFF0EA] text-[#FF5A1F]'
                        : carton[`station_${stCol.no}`] === 'PASS'
                          ? 'bg-emerald-50 text-emerald-700'
                          : 'bg-white/80 text-[#9CA3AF] dark:bg-[#161A22]'
                    ]"
                  >
                    <span>{{ stCol.code }}</span>
                    <X v-if="carton[`station_${stCol.no}`] === 'FAIL'" :size="10" :stroke-width="2.6" />
                    <Check v-else-if="carton[`station_${stCol.no}`] === 'PASS'" :size="10" :stroke-width="2.6" />
                  </div>
                </div>
              </div>
            </article>
          </div>

          <div
            v-else
            class="rounded-xl border border-[#ECEEF2] bg-[#FAFAFB] px-4 py-12 text-center text-xs text-[#8C93A0]"
          >
            {{ t('history.empty') }}
          </div>
        </div>

        <TablePagination
          :current-page="currentPage"
          :total-pages="totalPages"
          :total-items="totalItems"
          :page-start="pageStart"
          :page-end="pageEnd"
          @go="goToPage"
          @prev="prevPage"
          @next="nextPage"
        />
      </section>

      <CartonDetailModal
        :carton="detailCarton"
        @close="closeCartonDetail"
      />
    </div>
  </InspectionLayout>
</template>
