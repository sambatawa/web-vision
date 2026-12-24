<script setup>
import InspectionLayout from '@/Layouts/InspectionLayout.vue';
import {
  ArrowDown,
  ArrowUp,
  ArrowUpDown,
  ChevronLeft,
  ChevronRight,
  Eye,
  FileSpreadsheet,
  FileText,
  RotateCcw
} from 'lucide-vue-next';
import { useHistory } from '@/composables/useHistory';
import MetricSparkCard from '@/Components/Common/MetricSparkCard.vue';
import InspectionTrendChart from '@/Components/History/InspectionTrendChart.vue';
import CartonDetailModal from '@/Components/Modals/CartonDetailModal.vue';

const {
  detailCarton,
  exportPeriod,
  exportDate,
  exportMonth,
  columnFilters,
  sortState,
  activeFilterCount,
  hasActiveFilters,
  filteredHistory,
  paginatedHistory,
  itemsPerPage,
  currentPage,
  totalItems,
  totalPages,
  pageStart,
  pageEnd,
  visiblePages,
  dailyPassStats,
  sparklineSeries,
  summaryStats,
  goToPage,
  prevPage,
  nextPage,
  toggleSort,
  cycleStationFilter,
  resetColumnFilters,
  openCartonDetail,
  closeCartonDetail,
  inspectInDashboard,
  downloadExport
} = useHistory();

const stationColumnHeaders = [
  { no: 1, label: 'Biru Anomali' },
  { no: 2, label: 'Segel Cacat' },
  { no: 3, label: 'Sobek' },
  { no: 4, label: 'Bocor' }
];
</script>

<template>
    <InspectionLayout title="Riwayat">
  <div class="custom-scrollbar flex min-h-0 min-w-0 flex-1 flex-col gap-4 overflow-x-hidden overflow-y-auto lg:gap-5 lg:pr-1">
    <div class="grid shrink-0 grid-cols-1 gap-4 sm:grid-cols-3 lg:gap-5">
      <MetricSparkCard
        label="Total Kardus Diinspeksi"
        :value="summaryStats.totalCartons"
        :delta="sparklineSeries.totalDeltaLabel"
        :delta-tone="sparklineSeries.totalDeltaTone"
        tone="green"
        :points="sparklineSeries.total"
      />

      <MetricSparkCard
        label="Kardus PASS"
        :value="summaryStats.passCartons"
        :delta="sparklineSeries.passDeltaLabel"
        delta-tone="emerald"
        tone="emerald"
        :points="sparklineSeries.pass"
      />

      <MetricSparkCard
        label="Kardus FAIL"
        :value="summaryStats.failCartons"
        :delta="sparklineSeries.failDeltaLabel"
        delta-tone="red"
        tone="red"
        :points="sparklineSeries.fail"
      />
    </div>

    <InspectionTrendChart
      :records="filteredHistory"
      :daily-pass-stats="dailyPassStats"
      :active-filter-label="hasActiveFilters ? `Terfilter (${activeFilterCount} kolom)` : 'FAIL'"
    />

    <section
      class="flex flex-1 flex-col rounded-[22px] border border-[#ECEEF2] bg-white p-4 shadow-[0_4px_18px_rgba(16,24,40,0.03)] sm:rounded-[26px] sm:p-6"
    >
      <div class="flex shrink-0 flex-wrap items-center justify-between gap-3">
        <div>
          <div class="flex flex-wrap items-center gap-2">
            <h2 class="text-xl font-semibold tracking-tight text-[#111827]">
              Riwayat Inspeksi
            </h2>
            <span
              class="inline-flex rounded-full bg-[#FFF0EA] px-2.5 py-0.5 text-xs font-bold text-[#FF5A1F]"
            >
              FAIL
            </span>
          </div>
          <p class="mt-0.5 text-xs text-[#8C93A0]">
            Hanya kardus dengan temuan FAIL yang tercatat di riwayat.
          </p>
        </div>

        <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
          <button
            v-if="hasActiveFilters"
            type="button"
            @click="resetColumnFilters"
            class="flex items-center gap-1.5 rounded-full border border-[#FF5A1F]/25 bg-[#FFF0EA] px-3.5 py-2 text-xs font-semibold text-[#FF5A1F] transition hover:bg-[#FFE3D8]"
          >
            <RotateCcw :size="13" />
            <span>Reset Filter ({{ activeFilterCount }})</span>
          </button>

          <div class="flex w-full flex-wrap items-center justify-between sm:gap-1.5 rounded-2xl bg-[#F5F6F8] p-1 sm:w-auto sm:justify-start sm:rounded-full">
            <div class="flex items-center gap-1">
              <button
                type="button"
                @click="exportPeriod = 'daily'"
                :class="[
                  'rounded-full px-3 py-1 text-xs font-semibold transition',
                  exportPeriod === 'daily'
                    ? 'bg-[#111827] text-white shadow-xs'
                    : 'text-[#6B7280] hover:text-[#111827]'
                ]"
              >
                Harian
              </button>
              <button
                type="button"
                @click="exportPeriod = 'monthly'"
                :class="[
                  'rounded-full px-3 py-1 text-xs font-semibold transition',
                  exportPeriod === 'monthly'
                    ? 'bg-[#111827] text-white shadow-xs'
                    : 'text-[#6B7280] hover:text-[#111827]'
                ]"
              >
                Bulanan
              </button>
            </div>

            <input
              v-if="exportPeriod === 'daily'"
              id="export-date-input"
              name="export_date"
              v-model="exportDate"
              type="date"
              min="2024-01-01"
              :max="`${new Date().getFullYear()}-12-31`"
              aria-label="Pilih tanggal export"
              class="rounded-full border border-[#E6E8EC] bg-white px-3 py-1 text-xs font-semibold text-[#111827] outline-none transition focus:border-[#FF5A1F]"
            />
            <input
              v-else
              id="export-month-input"
              name="export_month"
              v-model="exportMonth"
              type="month"
              min="2024-01"
              :max="`${new Date().getFullYear()}-12`"
              aria-label="Pilih bulan export"
              class="rounded-full border border-[#E6E8EC] bg-white px-3 py-1 text-xs font-semibold text-[#111827] outline-none transition focus:border-[#FF5A1F]"
            />
          </div>

          <div class="flex w-full items-center gap-2 sm:w-auto">
            <button
              type="button"
              @click="downloadExport('excel')"
              class="flex flex-1 items-center justify-center gap-1.5 rounded-full bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-[0_4px_12px_rgba(5,150,105,0.25)] transition hover:bg-emerald-700 sm:flex-none"
            >
              <FileSpreadsheet :size="14" />
              <span>Excel</span>
            </button>

            <button
              type="button"
              @click="downloadExport('pdf')"
              class="flex flex-1 items-center justify-center gap-1.5 rounded-full bg-[#FF5A1F] px-4 py-2 text-xs font-semibold text-white shadow-[0_4px_12px_rgba(255,90,31,0.28)] transition hover:bg-[#EA4D14] sm:flex-none"
            >
              <FileText :size="14" />
              <span>PDF</span>
            </button>
          </div>
        </div>
      </div>

      <div class="mt-4 overflow-x-auto rounded-xl border border-[#ECEEF2] bg-white">
        <table class="w-full min-w-[920px] border-collapse text-left text-sm">
          <thead>
            <tr class="border-b border-[#ECEEF2] bg-[#F5F6F8] text-xs font-medium text-[#6B7280]">
              <th class="w-12 px-4 py-3.5 text-center font-medium">No</th>
              <th class="px-4 py-3.5 font-medium">
                <button
                  type="button"
                  @click="toggleSort('id')"
                  class="inline-flex items-center gap-1.5 font-medium transition hover:text-[#111827]"
                >
                  <span>ID Kardus</span>
                  <ArrowUp v-if="sortState.key === 'id' && sortState.direction === 'asc'" :size="13" class="text-[#FF5A1F]" />
                  <ArrowDown v-else-if="sortState.key === 'id' && sortState.direction === 'desc'" :size="13" class="text-[#FF5A1F]" />
                  <ArrowUpDown v-else :size="13" class="opacity-50" />
                </button>
              </th>
              <th class="px-4 py-3.5 font-medium">
                <button
                  type="button"
                  @click="toggleSort('inspected_at')"
                  class="inline-flex items-center gap-1.5 font-medium transition hover:text-[#111827]"
                >
                  <span>Waktu Inspeksi</span>
                  <ArrowUp v-if="sortState.key === 'inspected_at' && sortState.direction === 'asc'" :size="13" class="text-[#FF5A1F]" />
                  <ArrowDown v-else-if="sortState.key === 'inspected_at' && sortState.direction === 'desc'" :size="13" class="text-[#FF5A1F]" />
                  <ArrowUpDown v-else :size="13" class="opacity-50" />
                </button>
              </th>
              <th
                v-for="stCol in stationColumnHeaders"
                :key="`header-st-${stCol.no}`"
                class="whitespace-nowrap px-3 py-3.5 text-center font-medium"
              >
                <button
                  type="button"
                  @click="cycleStationFilter(stCol.no)"
                  :title="`Klik untuk filter ${stCol.label} (Semua / FAIL)`"
                  class="inline-flex items-center justify-center gap-1.5 font-medium transition hover:text-[#111827]"
                >
                  <span>{{ stCol.label }}</span>
                  <span
                    v-if="columnFilters[`station_${stCol.no}`] === 'FAIL'"
                    class="rounded-md bg-[#FFF0EA] px-1.5 py-0.5 text-[10px] font-semibold leading-none text-[#FF5A1F]"
                  >
                    FAIL
                  </span>
                  <ArrowUpDown v-else :size="13" class="opacity-50" />
                </button>
              </th>
              <th class="px-4 py-3.5 text-center font-medium">
                <button
                  type="button"
                  @click="toggleSort('defects')"
                  class="inline-flex items-center justify-center gap-1.5 font-medium transition hover:text-[#111827]"
                >
                  <span>Temuan</span>
                  <ArrowUp v-if="sortState.key === 'defects' && sortState.direction === 'asc'" :size="13" class="text-[#FF5A1F]" />
                  <ArrowDown v-else-if="sortState.key === 'defects' && sortState.direction === 'desc'" :size="13" class="text-[#FF5A1F]" />
                  <ArrowUpDown v-else :size="13" class="opacity-50" />
                </button>
              </th>
              <th class="px-4 py-3.5 text-right font-medium">
                <button
                  type="button"
                  @click="toggleSort('inference_ms')"
                  class="inline-flex items-center justify-end gap-1.5 font-medium transition hover:text-[#111827]"
                >
                  <span>Inferensi</span>
                  <ArrowUp v-if="sortState.key === 'inference_ms' && sortState.direction === 'asc'" :size="13" class="text-[#FF5A1F]" />
                  <ArrowDown v-else-if="sortState.key === 'inference_ms' && sortState.direction === 'desc'" :size="13" class="text-[#FF5A1F]" />
                  <ArrowUpDown v-else :size="13" class="opacity-50" />
                </button>
              </th>
              <th class="px-4 py-3.5 text-right font-medium">Aksi</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-[#ECEEF2] bg-white">
            <tr
              v-for="(carton, index) in paginatedHistory"
              :key="carton.id"
              class="transition-colors hover:bg-[#FAFAFB]"
            >
              <td class="px-4 py-3.5 text-center text-xs font-medium text-[#8C93A0]">
                {{ (currentPage - 1) * itemsPerPage + index + 1 }}
              </td>

              <td class="whitespace-nowrap px-4 py-3.5">
                <span class="font-mono text-xs font-semibold text-[#111827]">
                  {{ carton.id }}
                </span>
              </td>

              <td class="whitespace-nowrap px-4 py-3.5 text-xs text-[#6B7280]">
                <span class="font-medium text-slate-700">{{ carton.date_label }}</span>
                <span class="ml-1.5 text-[11px] text-[#8C93A0]">{{ carton.timestamp }}</span>
              </td>

              <td
                v-for="stNo in [1, 2, 3, 4]"
                :key="`${carton.id}-col-st-${stNo}`"
                class="px-3 py-3.5 text-center"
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

              <td class="px-4 py-3.5 text-center">
                <span
                  class="inline-flex items-center rounded-md bg-[#FFF0EA] px-2.5 py-1 text-xs font-medium text-[#FF5A1F]"
                >
                  {{ carton.defects.length }} FAIL
                </span>
              </td>

              <td class="whitespace-nowrap px-4 py-3.5 text-right font-mono text-xs font-medium text-[#6B7280]">
                {{ carton.inference_ms }} ms
              </td>

              <td class="whitespace-nowrap px-4 py-3.5">
                <div class="flex items-center justify-end gap-2">
                  <button
                    type="button"
                    @click="openCartonDetail(carton)"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-[#E6E8EC] bg-white px-3 py-1.5 text-xs font-medium text-slate-700 shadow-2xs transition hover:bg-[#F5F6F8] hover:text-[#111827]"
                  >
                    <Eye :size="13" />
                    <span>Lihat</span>
                  </button>
                </div>
              </td>
            </tr>

            <tr v-if="paginatedHistory.length === 0">
              <td colspan="10" class="px-4 py-12 text-center text-xs text-[#8C93A0]">
                Tidak ada data kardus FAIL yang cocok dengan filter atau pencarian.
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div
        v-if="totalItems > 0"
        class="mt-4 flex flex-wrap items-center justify-between gap-3 pt-1"
      >
        <p class="text-xs text-[#8C93A0]">
          Menampilkan
          <span class="font-semibold text-[#111827]">{{ pageStart }}-{{ pageEnd }}</span>
          dari
          <span class="font-semibold text-[#111827]">{{ totalItems }}</span>
          data
        </p>

        <div class="flex flex-nowrap items-center gap-1 sm:flex-wrap sm:gap-1.5">
          <button
            type="button"
            @click="prevPage"
            :disabled="currentPage === 1"
            aria-label="Halaman sebelumnya"
            class="inline-flex h-8 w-8 items-center justify-center gap-1 rounded-full border border-[#ECEEF2] bg-white text-xs font-semibold text-[#4B5563] transition hover:bg-[#F5F6F8] hover:text-[#111827] disabled:cursor-not-allowed disabled:opacity-45 sm:h-auto sm:w-auto sm:px-3 sm:py-1.5"
          >
            <ChevronLeft :size="14" />
            <span class="hidden sm:inline">Sebelumnya</span>
          </button>

          <template v-for="(page, idx) in visiblePages" :key="`page-${idx}-${page}`">
            <span
              v-if="page === '...'"
              class="px-1 text-xs font-medium text-[#9CA3AF] sm:px-1.5"
            >
              ...
            </span>
            <button
              v-else
              type="button"
              @click="goToPage(page)"
              :class="[
                'flex h-8 min-w-[32px] items-center justify-center rounded-full px-2 text-xs font-semibold transition sm:px-2.5',
                page === currentPage
                  ? 'bg-[#FF5A1F] text-white shadow-[0_4px_12px_rgba(255,90,31,0.28)]'
                  : 'border border-[#ECEEF2] bg-white text-[#4B5563] hover:bg-[#F5F6F8] hover:text-[#111827]'
              ]"
            >
              {{ page }}
            </button>
          </template>

          <button
            type="button"
            @click="nextPage"
            :disabled="currentPage === totalPages"
            aria-label="Halaman berikutnya"
            class="inline-flex h-8 w-8 items-center justify-center gap-1 rounded-full border border-[#ECEEF2] bg-white text-xs font-semibold text-[#4B5563] transition hover:bg-[#F5F6F8] hover:text-[#111827] disabled:cursor-not-allowed disabled:opacity-45 sm:h-auto sm:w-auto sm:px-3 sm:py-1.5"
          >
            <span class="hidden sm:inline">Berikutnya</span>
            <ChevronRight :size="14" />
          </button>
        </div>
      </div>
    </section>

    <CartonDetailModal
      :carton="detailCarton"
      @close="closeCartonDetail"
      @open-dashboard="inspectInDashboard"
    />
  </div>
    </InspectionLayout>
</template>
