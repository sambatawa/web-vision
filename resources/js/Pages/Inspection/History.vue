<script setup>
import InspectionLayout from '@/Layouts/InspectionLayout.vue';
import {
  AlertTriangle,
  ArrowDown,
  ArrowUp,
  ArrowUpDown,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  Eye,
  FileSpreadsheet,
  FileText,
  Package,
  RotateCcw
} from 'lucide-vue-next';
import { useHistory } from '@/composables/useHistory';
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
</script>

<template>
    <InspectionLayout title="Riwayat">
  <div class="custom-scrollbar flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto pr-1 lg:gap-5">
    <div class="grid shrink-0 grid-cols-1 gap-4 sm:grid-cols-3 lg:gap-5">
      <div
        class="flex items-center justify-between rounded-[24px] bg-white px-6 py-4 shadow-[0_1px_2px_rgba(16,24,40,0.03)]"
      >
        <div>
          <p class="text-xs font-medium text-[#8C93A0]">Total Kardus Diinspeksi</p>
          <p class="mt-1 text-2xl font-bold text-[#111827]">
            {{ summaryStats.totalCartons }}
            <span class="text-xs font-medium text-[#8C93A0]">kardus</span>
          </p>
        </div>
        <div class="flex h-11 w-11 items-center justify-center rounded-full bg-[#F5F6F8] text-slate-700">
          <Package :size="20" />
        </div>
      </div>

      <div
        class="flex items-center justify-between rounded-[24px] bg-white px-6 py-4 shadow-[0_1px_2px_rgba(16,24,40,0.03)]"
      >
        <div>
          <p class="text-xs font-medium text-[#8C93A0]">
            Kardus PASS
          </p>
          <p class="mt-1 text-2xl font-bold text-emerald-600">
            {{ summaryStats.passCartons }}
            <span class="text-xs font-medium text-emerald-600/80">kardus</span>
          </p>
        </div>
        <div class="flex h-11 w-11 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
          <CheckCircle2 :size="20" />
        </div>
      </div>

      <div
        class="flex items-center justify-between rounded-[24px] bg-white px-6 py-4 shadow-[0_1px_2px_rgba(16,24,40,0.03)]"
      >
        <div>
          <p class="text-xs font-medium text-[#8C93A0]">Kardus FAIL</p>
          <p class="mt-1 text-2xl font-bold text-[#FF5A1F]">
            {{ summaryStats.failCartons }}
            <span class="text-xs font-medium text-[#FF5A1F]/80">kardus</span>
          </p>
        </div>
        <div class="flex h-11 w-11 items-center justify-center rounded-full bg-[#FFF0EA] text-[#FF5A1F]">
          <AlertTriangle :size="20" />
        </div>
      </div>
    </div>

    <InspectionTrendChart
      :records="filteredHistory"
      :daily-pass-stats="dailyPassStats"
      :active-filter-label="hasActiveFilters ? `Terfilter (${activeFilterCount} kolom)` : 'FAIL'"
    />

    <section
      class="flex flex-1 flex-col rounded-[26px] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:p-6"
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

        <div class="flex flex-wrap items-center gap-2">
          <button
            v-if="hasActiveFilters"
            type="button"
            @click="resetColumnFilters"
            class="flex items-center gap-1.5 rounded-full border border-[#FF5A1F]/25 bg-[#FFF0EA] px-3.5 py-2 text-xs font-semibold text-[#FF5A1F] transition hover:bg-[#FFE3D8]"
          >
            <RotateCcw :size="13" />
            <span>Reset Filter ({{ activeFilterCount }})</span>
          </button>

          <div class="flex flex-wrap items-center gap-1.5 rounded-full bg-[#F5F6F8] p-1">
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

            <input
              v-if="exportPeriod === 'daily'"
              v-model="exportDate"
              type="date"
              aria-label="Pilih tanggal export"
              class="rounded-full border border-[#E6E8EC] bg-white px-3 py-1 text-xs font-semibold text-[#111827] outline-none transition focus:border-[#FF5A1F]"
            />
            <input
              v-else
              v-model="exportMonth"
              type="month"
              aria-label="Pilih bulan export"
              class="rounded-full border border-[#E6E8EC] bg-white px-3 py-1 text-xs font-semibold text-[#111827] outline-none transition focus:border-[#FF5A1F]"
            />
          </div>

          <button
            type="button"
            @click="downloadExport('excel')"
            class="flex items-center gap-1.5 rounded-full bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-[0_4px_12px_rgba(5,150,105,0.25)] transition hover:bg-emerald-700"
          >
            <FileSpreadsheet :size="14" />
            <span>Excel</span>
          </button>

          <button
            type="button"
            @click="downloadExport('pdf')"
            class="flex items-center gap-1.5 rounded-full bg-[#FF5A1F] px-4 py-2 text-xs font-semibold text-white shadow-[0_4px_12px_rgba(255,90,31,0.28)] transition hover:bg-[#EA4D14]"
          >
            <FileText :size="14" />
            <span>PDF</span>
          </button>
        </div>
      </div>

      <div class="mt-4 overflow-x-auto rounded-[20px] border border-[#ECEEF2]">
        <table class="w-full min-w-[860px] border-collapse text-left text-sm">
          <thead>
            <tr class="border-b border-[#ECEEF2] bg-[#F5F6F8] text-[11px] font-semibold uppercase tracking-wider text-[#6B7280]">
              <th class="w-12 px-4 py-3.5 text-center">No</th>
              <th class="px-4 py-3.5">
                <button
                  type="button"
                  @click="toggleSort('id')"
                  class="inline-flex items-center gap-1 uppercase tracking-wider transition hover:text-[#111827]"
                >
                  <span>ID Kardus</span>
                  <ArrowUp v-if="sortState.key === 'id' && sortState.direction === 'asc'" :size="12" class="text-[#FF5A1F]" />
                  <ArrowDown v-else-if="sortState.key === 'id' && sortState.direction === 'desc'" :size="12" class="text-[#FF5A1F]" />
                  <ArrowUpDown v-else :size="12" class="opacity-45" />
                </button>
              </th>
              <th class="px-4 py-3.5">
                <button
                  type="button"
                  @click="toggleSort('inspected_at')"
                  class="inline-flex items-center gap-1 uppercase tracking-wider transition hover:text-[#111827]"
                >
                  <span>Waktu Inspeksi</span>
                  <ArrowUp v-if="sortState.key === 'inspected_at' && sortState.direction === 'asc'" :size="12" class="text-[#FF5A1F]" />
                  <ArrowDown v-else-if="sortState.key === 'inspected_at' && sortState.direction === 'desc'" :size="12" class="text-[#FF5A1F]" />
                  <ArrowUpDown v-else :size="12" class="opacity-45" />
                </button>
              </th>
              <th
                v-for="stNo in [1, 2, 3, 4]"
                :key="`header-st-${stNo}`"
                class="px-3 py-3.5 text-center"
              >
                <button
                  type="button"
                  @click="cycleStationFilter(stNo)"
                  :title="`Klik untuk filter ST ${stNo} (Semua / FAIL)`"
                  class="inline-flex items-center justify-center gap-1 uppercase tracking-wider transition hover:text-[#111827]"
                >
                  <span>ST {{ stNo }}</span>
                  <span
                    v-if="columnFilters[`station_${stNo}`] === 'FAIL'"
                    class="rounded-full bg-[#FFF0EA] px-1.5 py-0.2 text-[9px] font-bold leading-4 text-[#FF5A1F]"
                  >
                    FAIL
                  </span>
                  <ArrowUpDown v-else :size="12" class="opacity-45" />
                </button>
              </th>
              <th class="px-4 py-3.5 text-center">
                <button
                  type="button"
                  @click="toggleSort('defects')"
                  class="inline-flex items-center justify-center gap-1 uppercase tracking-wider transition hover:text-[#111827]"
                >
                  <span>Temuan</span>
                  <ArrowUp v-if="sortState.key === 'defects' && sortState.direction === 'asc'" :size="12" class="text-[#FF5A1F]" />
                  <ArrowDown v-else-if="sortState.key === 'defects' && sortState.direction === 'desc'" :size="12" class="text-[#FF5A1F]" />
                  <ArrowUpDown v-else :size="12" class="opacity-45" />
                </button>
              </th>
              <th class="px-4 py-3.5 text-right">
                <button
                  type="button"
                  @click="toggleSort('inference_ms')"
                  class="inline-flex items-center justify-end gap-1 uppercase tracking-wider transition hover:text-[#111827]"
                >
                  <span>Inferensi</span>
                  <ArrowUp v-if="sortState.key === 'inference_ms' && sortState.direction === 'asc'" :size="12" class="text-[#FF5A1F]" />
                  <ArrowDown v-else-if="sortState.key === 'inference_ms' && sortState.direction === 'desc'" :size="12" class="text-[#FF5A1F]" />
                  <ArrowUpDown v-else :size="12" class="opacity-45" />
                </button>
              </th>
              <th class="px-4 py-3.5 text-right">Aksi</th>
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
                <span class="font-mono text-xs font-bold text-[#111827]">
                  {{ carton.id }}
                </span>
              </td>

              <td class="px-4 py-3.5 text-xs text-[#6B7280]">
                <p class="font-medium text-slate-700">{{ carton.date_label }}</p>
                <p class="text-[11px] text-[#8C93A0]">{{ carton.timestamp }}</p>
              </td>

              <td
                v-for="stNo in [1, 2, 3, 4]"
                :key="`${carton.id}-col-st-${stNo}`"
                class="px-3 py-3.5 text-center"
              >
                <span
                  :class="[
                    'inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold',
                    carton[`station_${stNo}`] === 'FAIL'
                      ? 'bg-[#FFF0EA] text-[#FF5A1F]'
                      : 'bg-emerald-50 text-emerald-700'
                  ]"
                >
                  {{ carton[`station_${stNo}`] }}
                </span>
              </td>

              <td class="px-4 py-3.5 text-center">
                <span
                  class="inline-flex rounded-full bg-[#FFF0EA] px-2.5 py-0.5 text-xs font-semibold text-[#FF5A1F]"
                >
                  {{ carton.defects.length }} FAIL
                </span>
              </td>

              <td class="px-4 py-3.5 text-right font-mono text-xs font-medium text-slate-600">
                {{ carton.inference_ms }} ms
              </td>

              <td class="px-4 py-3.5">
                <div class="flex items-center justify-end gap-2">
                  <button
                    @click="openCartonDetail(carton)"
                    class="flex items-center gap-1.5 rounded-full bg-[#F5F6F8] px-3.5 py-1.5 text-xs font-semibold text-[#111827] transition hover:bg-[#111827] hover:text-white"
                  >
                    <Eye :size="14" />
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

        <div class="flex flex-wrap items-center gap-1.5">
          <button
            type="button"
            @click="prevPage"
            :disabled="currentPage === 1"
            class="inline-flex items-center gap-1 rounded-full border border-[#ECEEF2] bg-white px-3 py-1.5 text-xs font-semibold text-[#4B5563] transition hover:bg-[#F5F6F8] hover:text-[#111827] disabled:cursor-not-allowed disabled:opacity-45"
          >
            <ChevronLeft :size="14" />
            <span>Sebelumnya</span>
          </button>

          <template v-for="(page, idx) in visiblePages" :key="`page-${idx}-${page}`">
            <span
              v-if="page === '...'"
              class="px-1.5 text-xs font-medium text-[#9CA3AF]"
            >
              ...
            </span>
            <button
              v-else
              type="button"
              @click="goToPage(page)"
              :class="[
                'flex h-8 min-w-[32px] items-center justify-center rounded-full px-2.5 text-xs font-semibold transition',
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
            class="inline-flex items-center gap-1 rounded-full border border-[#ECEEF2] bg-white px-3 py-1.5 text-xs font-semibold text-[#4B5563] transition hover:bg-[#F5F6F8] hover:text-[#111827] disabled:cursor-not-allowed disabled:opacity-45"
          >
            <span>Berikutnya</span>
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
