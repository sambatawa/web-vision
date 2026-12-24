<script setup>
import InspectionLayout from '@/Layouts/InspectionLayout.vue';
import {
  AlertTriangle,
  ArrowDown,
  ArrowRight,
  ArrowUp,
  ArrowUpDown,
  Bell,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  HardDrive,
  Lock,
  RotateCcw,
  Save,
  User,
  Volume2
} from 'lucide-vue-next';
import { useSettings } from '@/composables/useSettings';

const {
  operatorName,
  operatorRole,
  activeShift,
  operatorInitials,
  notifyOnFail,
  notifySound,
  notifyStorageLow,
  storageWarnThreshold,
  storageStatus,
  settingLogs,
  logCategoryFilter,
  logSortState,
  hasActiveLogFilters,
  paginatedSettingLogs,
  logsPerPage,
  logCurrentPage,
  logTotalItems,
  logTotalPages,
  logPageStart,
  logPageEnd,
  logVisiblePages,
  savedFeedback,
  getActorInitials,
  toggleLogSort,
  cycleLogCategoryFilter,
  resetLogFilters,
  goToLogPage,
  prevLogPage,
  nextLogPage,
  saveSettings,
  applyStoragePreset
} = useSettings();
</script>

<template>
    <InspectionLayout title="Pengaturan">
  <div class="custom-scrollbar flex min-h-0 min-w-0 flex-1 flex-col gap-4 overflow-x-hidden overflow-y-auto lg:gap-5 lg:pr-1">
    <div
      class="flex shrink-0 flex-wrap items-center justify-between gap-3 rounded-[20px] bg-white px-4 py-3.5 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:rounded-[24px] sm:px-6 sm:py-4"
    >
      <div class="min-w-0">
        <span
          v-if="savedFeedback"
          class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700"
        >
          <CheckCircle2 :size="14" />
          {{ savedFeedback }}
        </span>
        <div v-else>
          <p class="text-sm font-semibold text-[#111827]">Simpan Pengaturan</p>
          <p class="mt-0.5 text-xs text-[#8C93A0]">
            Berlaku untuk perubahan pada Notifikasi dan Penyimpanan Raspi.
          </p>
        </div>
      </div>

      <button
        type="button"
        @click="saveSettings"
        class="flex w-full shrink-0 items-center justify-center gap-2 rounded-full bg-[#FF5A1F] px-5 py-2.5 text-xs font-semibold text-white shadow-[0_6px_16px_rgba(255,90,31,0.28)] transition hover:bg-[#EA4D14] sm:w-auto"
      >
        <Save :size="14" />
        <span>Simpan Perubahan</span>
      </button>
    </div>

    <div class="grid shrink-0 grid-cols-1 gap-4 lg:grid-cols-12 lg:gap-5">
    <section
      class="flex min-h-0 flex-col gap-5 rounded-[22px] bg-white p-4 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:rounded-[26px] sm:p-6 lg:col-span-6"
    >
      <div class="custom-scrollbar flex-1 space-y-5 overflow-y-auto pr-1">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="text-xl font-semibold tracking-tight text-[#111827]">Profil</h2>
            <p class="mt-1 text-xs text-[#8C93A0]">
              Identitas pengguna dan shift waktu aktif-nya
            </p>
          </div>
          <div class="flex h-10 w-10 items-center justify-center rounded-full bg-[#F5F6F8] text-slate-700">
            <User :size="18" />
          </div>
        </div>

        <div class="flex items-center gap-4 rounded-[20px] bg-[#F5F6F8] p-4">
          <div
            class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#FFE8DE] to-[#FFD2BF] text-lg font-bold text-[#E04914]"
          >
            {{ operatorInitials }}
          </div>
          <div class="min-w-0">
            <p class="truncate text-base font-bold text-[#111827]">
              {{ operatorName || 'Operator' }}
            </p>
            <p class="truncate text-xs text-[#6B7280]">{{ operatorRole || 'Carton Vision Line' }}</p>
            <p class="mt-1 inline-flex rounded-full bg-white px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">
              {{ activeShift }}
            </p>
          </div>
        </div>

        <div class="space-y-4">
          <div>
            <div class="mb-1.5 flex items-center justify-between text-xs font-medium text-[#6B7280]">
              <span>Nama Lengkap</span>
              <Lock :size="12" class="opacity-60" />
            </div>
            <div
              class="w-full cursor-not-allowed select-none rounded-[16px] border border-[#E6E8EC] bg-[#F5F6F8] px-4 py-3 text-sm font-medium text-[#111827] opacity-85"
            >
              {{ operatorName || '-' }}
            </div>
          </div>

          <div>
            <div class="mb-1.5 flex items-center justify-between text-xs font-medium text-[#6B7280]">
              <span>Posisi</span>
              <Lock :size="12" class="opacity-60" />
            </div>
            <div
              class="w-full cursor-not-allowed select-none rounded-[16px] border border-[#E6E8EC] bg-[#F5F6F8] px-4 py-3 text-sm font-medium text-[#111827] opacity-85"
            >
              {{ operatorRole || '-' }}
            </div>
          </div>

          <div>
            <div class="mb-1.5 flex items-center justify-between text-xs font-medium text-[#6B7280]">
              <span>Shift Aktif</span>
              <Lock :size="12" class="opacity-60" />
            </div>
            <div
              class="w-full cursor-not-allowed select-none rounded-[16px] border border-[#E6E8EC] bg-[#F5F6F8] px-4 py-3 text-sm font-medium text-[#111827] opacity-85"
            >
              {{ activeShift || '-' }}
            </div>
          </div>
        </div>
      </div>
    </section>

    <section
      class="flex min-h-0 flex-col gap-5 rounded-[22px] bg-white p-4 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:rounded-[26px] sm:p-6 lg:col-span-6"
    >
      <div class="custom-scrollbar flex-1 space-y-5 overflow-y-auto px-1">
        <div class="flex items-center justify-between">
          <div>
            <h2 class="text-xl font-semibold tracking-tight text-[#111827]">
              Notifikasi dan Penyimpanan Raspi
            </h2>
            <p class="mt-1 text-xs text-[#8C93A0]">
              Atur peringatan kardus FAIL dan notifikasi ruang penyimpanan lokal Raspberry Pi.
            </p>
          </div>
          <div class="flex h-10 w-10 items-center justify-center rounded-full bg-[#F5F6F8] text-slate-700">
            <Bell :size="18" />
          </div>
        </div>

        <div
          :class="[
            'rounded-[22px] p-4 sm:p-5',
            storageStatus.isLow
              ? storageStatus.isCritical
                ? 'bg-red-50 ring-1 ring-red-200'
                : 'bg-[#FFF3EE] ring-1 ring-[#FF5A1F]/30'
              : 'bg-[#F5F6F8]'
          ]"
        >
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
              <div
                :class="[
                  'flex h-10 w-10 items-center justify-center rounded-full bg-white shadow-2xs',
                  storageStatus.isCritical
                    ? 'text-red-600'
                    : storageStatus.isLow
                      ? 'text-[#FF5A1F]'
                      : 'text-emerald-600'
                ]"
              >
                <HardDrive :size="18" />
              </div>
              <div>
                <p class="text-sm font-bold text-[#111827]">Penyimpanan Lokal Raspberry Pi</p>
                <p class="text-xs text-[#6B7280]">
                  Terpakai {{ storageStatus.usedGb }} GB dari {{ storageStatus.totalGb }} GB • Sisa
                  {{ storageStatus.freeGb }} GB
                </p>
              </div>
            </div>

            <span
              :class="[
                'rounded-full px-3 py-1 text-xs font-bold',
                storageStatus.isCritical
                  ? 'bg-red-600 text-white'
                  : storageStatus.isLow
                    ? 'bg-[#FF5A1F] text-white'
                    : 'bg-emerald-100 text-emerald-700'
              ]"
            >
              {{
                storageStatus.isCritical
                  ? `Kritis (${storageStatus.percent}%)`
                  : storageStatus.isLow
                    ? `Hampir Habis (${storageStatus.percent}%)`
                    : `Aman (${storageStatus.percent}%)`
              }}
            </span>
          </div>

          <div class="mt-4 h-3 w-full overflow-hidden rounded-full bg-white/90">
            <div
              :style="{ width: `${storageStatus.percent}%` }"
              :class="[
                'h-full rounded-full transition-all duration-300',
                storageStatus.isCritical
                  ? 'bg-red-600'
                  : storageStatus.isLow
                    ? 'bg-[#FF5A1F]'
                    : 'bg-emerald-500'
              ]"
            />
          </div>

          <div class="mt-4">
            <div class="mb-1 flex items-center justify-between text-xs">
              <label for="storage-warn-threshold" class="font-medium text-[#6B7280]">
                Ambang Batas Peringatan Storage
              </label>
              <span class="font-bold text-[#111827]">≥ {{ storageWarnThreshold }}%</span>
            </div>
            <input
              id="storage-warn-threshold"
              name="storage_warn_threshold"
              v-model.number="storageWarnThreshold"
              type="range"
              min="60"
              max="95"
              step="5"
              class="h-2 w-full accent-[#FF5A1F]"
            />
          </div>

          <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-black/5 pt-3">
            <span class="text-[11px] font-medium text-[#6B7280]">Uji Kondisi Storage:</span>
            <button
              @click="applyStoragePreset(17.6)"
              class="rounded-full bg-white px-3 py-1 text-[11px] font-semibold text-emerald-700 shadow-2xs transition hover:bg-emerald-50"
            >
              Aman (55%)
            </button>
            <button
              @click="applyStoragePreset(28.4)"
              class="rounded-full bg-white px-3 py-1 text-[11px] font-semibold text-[#FF5A1F] shadow-2xs transition hover:bg-orange-50"
            >
              Hampir Habis (89%)
            </button>
            <button
              @click="applyStoragePreset(30.8)"
              class="rounded-full bg-white px-3 py-1 text-[11px] font-semibold text-red-600 shadow-2xs transition hover:bg-red-50"
            >
              Kritis (96%)
            </button>
          </div>
        </div>

        <div class="space-y-3">
          <div class="flex items-center justify-between rounded-[18px] bg-[#F5F6F8] px-4 py-3.5">
            <div class="flex items-center gap-3">
              <div
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-[#FF5A1F] shadow-2xs"
              >
                <HardDrive :size="18" />
              </div>
              <div class="leading-tight">
                <p class="text-sm font-semibold text-[#111827]">
                  Notifikasi Storage Lokal Raspi Habis
                </p>
                <p class="mt-0.5 text-xs text-[#8C93A0]">
                  Tampilkan peringatan jika ruang SD Card Raspi ≥ {{ storageWarnThreshold }}%
                </p>
              </div>
            </div>

            <button
              type="button"
              role="switch"
              :aria-checked="notifyStorageLow"
              @click="notifyStorageLow = !notifyStorageLow"
              :class="[
                'flex h-6 w-11 shrink-0 items-center rounded-full p-0.5 transition-colors duration-200',
                notifyStorageLow ? 'bg-[#FF5A1F]' : 'bg-slate-300'
              ]"
            >
              <span
                :class="[
                  'h-5 w-5 rounded-full bg-white shadow-xs transition-transform duration-200',
                  notifyStorageLow ? 'translate-x-5' : 'translate-x-0'
                ]"
              />
            </button>
          </div>

          <div class="flex items-center justify-between rounded-[18px] bg-[#F5F6F8] px-4 py-3.5">
            <div class="flex items-center gap-3">
              <div
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-slate-700 shadow-2xs"
              >
                <AlertTriangle :size="18" />
              </div>
              <div class="leading-tight">
                <p class="text-sm font-semibold text-[#111827]">Notifikasi Kardus FAIL Baru</p>
                <p class="mt-0.5 text-xs text-[#8C93A0]">
                  Kirim alert ke lonceng notifikasi setiap ada kardus FAIL terdeteksi
                </p>
              </div>
            </div>

            <button
              type="button"
              role="switch"
              :aria-checked="notifyOnFail"
              @click="notifyOnFail = !notifyOnFail"
              :class="[
                'flex h-6 w-11 shrink-0 items-center rounded-full p-0.5 transition-colors duration-200',
                notifyOnFail ? 'bg-[#FF5A1F]' : 'bg-slate-300'
              ]"
            >
              <span
                :class="[
                  'h-5 w-5 rounded-full bg-white shadow-xs transition-transform duration-200',
                  notifyOnFail ? 'translate-x-5' : 'translate-x-0'
                ]"
              />
            </button>
          </div>

          <div class="flex items-center justify-between rounded-[18px] bg-[#F5F6F8] px-4 py-3.5">
            <div class="flex items-center gap-3">
              <div
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-slate-700 shadow-2xs"
              >
                <Volume2 :size="18" />
              </div>
              <div class="leading-tight">
                <p class="text-sm font-semibold text-[#111827]">Banner dan Suara Peringatan</p>
                <p class="mt-0.5 text-xs text-[#8C93A0]">
                  Aktifkan sorotan peringatan untuk alert prioritas tinggi
                </p>
              </div>
            </div>

            <button
              type="button"
              role="switch"
              :aria-checked="notifySound"
              @click="notifySound = !notifySound"
              :class="[
                'flex h-6 w-11 shrink-0 items-center rounded-full p-0.5 transition-colors duration-200',
                notifySound ? 'bg-[#FF5A1F]' : 'bg-slate-300'
              ]"
            >
              <span
                :class="[
                  'h-5 w-5 rounded-full bg-white shadow-xs transition-transform duration-200',
                  notifySound ? 'translate-x-5' : 'translate-x-0'
                ]"
              />
            </button>
          </div>
        </div>
      </div>
    </section>
    </div>

    <section
      class="flex shrink-0 flex-col rounded-[22px] bg-white p-4 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:rounded-[26px] sm:p-6"
    >
      <div class="flex shrink-0 flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-xl font-semibold tracking-tight text-[#111827]">
            Riwayat Perubahan Notifikasi dan Penyimpanan
          </h2>
          <p class="mt-0.5 text-xs text-[#8C93A0]">
            Mencatat siapa yang melakukan perubahan beserta detail pengaturan yang diubah setelah klik Simpan Perubahan, tidak termasuk perubahan profil.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
          <button
            v-if="hasActiveLogFilters"
            type="button"
            @click="resetLogFilters"
            class="flex items-center gap-1.5 rounded-full border border-[#FF5A1F]/25 bg-[#FFF0EA] px-4 py-2 text-xs font-semibold text-[#FF5A1F] transition hover:bg-[#FFE3D8]"
          >
            <RotateCcw :size="13" />
            <span>Reset Filter (1)</span>
          </button>
        </div>
      </div>

      <div class="mt-4 overflow-x-auto rounded-xl border border-[#ECEEF2] bg-white">
        <table class="w-full min-w-[780px] border-collapse text-left text-sm">
          <thead>
            <tr class="border-b border-[#ECEEF2] bg-[#F5F6F8] text-xs font-medium text-[#6B7280]">
              <th class="w-12 px-4 py-3.5 text-center font-medium">No</th>
              <th class="px-4 py-3.5 font-medium">
                <button
                  type="button"
                  @click="toggleLogSort('changedAt')"
                  class="inline-flex items-center gap-1.5 font-medium transition hover:text-[#111827]"
                >
                  <span>Waktu Perubahan</span>
                  <ArrowUp v-if="logSortState.key === 'changedAt' && logSortState.direction === 'asc'" :size="13" class="text-[#FF5A1F]" />
                  <ArrowDown v-else-if="logSortState.key === 'changedAt' && logSortState.direction === 'desc'" :size="13" class="text-[#FF5A1F]" />
                  <ArrowUpDown v-else :size="13" class="opacity-50" />
                </button>
              </th>
              <th class="px-4 py-3.5 font-medium">
                <button
                  type="button"
                  @click="toggleLogSort('actorName')"
                  class="inline-flex items-center gap-1.5 font-medium transition hover:text-[#111827]"
                >
                  <span>Diubah Oleh</span>
                  <ArrowUp v-if="logSortState.key === 'actorName' && logSortState.direction === 'asc'" :size="13" class="text-[#FF5A1F]" />
                  <ArrowDown v-else-if="logSortState.key === 'actorName' && logSortState.direction === 'desc'" :size="13" class="text-[#FF5A1F]" />
                  <ArrowUpDown v-else :size="13" class="opacity-50" />
                </button>
              </th>
              <th class="px-4 py-3.5 text-center font-medium">
                <button
                  type="button"
                  @click="cycleLogCategoryFilter"
                  title="Klik untuk filter Kategori (Semua / Notifikasi Penyimpanan / Notifikasi Kardus / Notifikasi)"
                  class="inline-flex items-center justify-center gap-1.5 font-medium transition hover:text-[#111827]"
                >
                  <span>Kategori</span>
                  <span
                    v-if="logCategoryFilter !== 'ALL'"
                    :class="[
                      'rounded-md px-1.5 py-0.5 text-[10px] font-semibold leading-none',
                      logCategoryFilter === 'Notifikasi Kardus'
                        ? 'bg-blue-50 text-blue-700'
                        : logCategoryFilter === 'Notifikasi Penyimpanan'
                          ? 'bg-[#FFF0EA] text-[#FF5A1F]'
                          : 'bg-purple-50 text-purple-700'
                    ]"
                  >
                    {{
                      logCategoryFilter === 'Notifikasi Penyimpanan'
                        ? 'PENYIMPANAN'
                        : logCategoryFilter === 'Notifikasi Kardus'
                          ? 'KARDUS'
                          : 'NOTIFIKASI'
                    }}
                  </span>
                  <ArrowUpDown v-else :size="13" class="opacity-50" />
                </button>
              </th>
              <th class="px-4 py-3.5 font-medium">
                <button
                  type="button"
                  @click="toggleLogSort('changes')"
                  class="inline-flex items-center gap-1.5 font-medium transition hover:text-[#111827]"
                >
                  <span>Detail Perubahan</span>
                  <ArrowUp v-if="logSortState.key === 'changes' && logSortState.direction === 'asc'" :size="13" class="text-[#FF5A1F]" />
                  <ArrowDown v-else-if="logSortState.key === 'changes' && logSortState.direction === 'desc'" :size="13" class="text-[#FF5A1F]" />
                  <ArrowUpDown v-else :size="13" class="opacity-50" />
                </button>
              </th>
            </tr>
          </thead>

          <tbody class="divide-y divide-[#ECEEF2] bg-white">
            <tr
              v-for="(log, index) in paginatedSettingLogs"
              :key="log.id"
              class="transition-colors hover:bg-[#FAFAFB]"
            >
              <td class="px-4 py-3.5 text-center text-xs font-medium text-[#8C93A0]">
                {{ (logCurrentPage - 1) * logsPerPage + index + 1 }}
              </td>

              <td class="whitespace-nowrap px-4 py-3.5 text-xs text-[#6B7280]">
                <span class="font-medium text-slate-700">{{ log.dateLabel }}</span>
                <span class="ml-1.5 text-[11px] text-[#8C93A0]">{{ log.timestamp }}</span>
              </td>

              <td class="whitespace-nowrap px-4 py-3.5">
                <div class="flex items-center gap-2.5">
                  <div
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#FFE8DE] to-[#FFD2BF] text-[11px] font-bold text-[#E04914]"
                  >
                    {{ getActorInitials(log.actorName) }}
                  </div>
                  <div class="leading-tight">
                    <p class="text-xs font-semibold text-[#111827]">{{ log.actorName }}</p>
                    <p v-if="log.actorRole" class="mt-0.5 text-[11px] text-[#8C93A0]">
                      {{ log.actorRole }}
                    </p>
                  </div>
                </div>
              </td>

              <td class="whitespace-nowrap px-4 py-3.5 text-center">
                <span
                  :class="[
                    'inline-flex items-center rounded-md px-2.5 py-1 text-xs font-medium',
                    log.category === 'Notifikasi Kardus'
                      ? 'bg-blue-50 text-blue-700'
                      : log.category === 'Notifikasi Penyimpanan'
                        ? 'bg-[#FFF0EA] text-[#FF5A1F]'
                        : 'bg-purple-50 text-purple-700'
                  ]"
                >
                  {{ log.category }}
                </span>
              </td>

              <td class="px-4 py-3.5">
                <div class="space-y-1.5">
                  <div
                    v-for="(change, cIdx) in log.changes"
                    :key="`${log.id}-change-${cIdx}`"
                    class="flex flex-wrap items-center gap-1.5 text-xs"
                  >
                    <span class="font-medium text-[#111827]">{{ change.label }}:</span>
                    <span class="rounded-md bg-[#F5F6F8] px-2 py-0.5 font-mono text-[11px] text-[#6B7280] line-through">
                      {{ change.before }}
                    </span>
                    <ArrowRight :size="12" class="text-[#9CA3AF]" />
                    <span class="rounded-md bg-[#FFF0EA] px-2 py-0.5 font-mono text-[11px] font-medium text-[#FF5A1F]">
                      {{ change.after }}
                    </span>
                  </div>
                </div>
              </td>
            </tr>

            <tr v-if="paginatedSettingLogs.length === 0">
              <td colspan="5" class="px-4 py-12 text-center text-xs text-[#8C93A0]">
                {{
                  settingLogs.length === 0
                    ? 'Belum ada riwayat perubahan pada Notifikasi atau Penyimpanan Raspi.'
                    : 'Tidak ada riwayat perubahan yang cocok dengan filter.'
                }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div
        v-if="logTotalItems > 0"
        class="mt-4 flex flex-wrap items-center justify-between gap-3 pt-1"
      >
        <p class="text-xs text-[#8C93A0]">
          Menampilkan
          <span class="font-semibold text-[#111827]">{{ logPageStart }}-{{ logPageEnd }}</span>
          dari
          <span class="font-semibold text-[#111827]">{{ logTotalItems }}</span>
          data
        </p>

        <div class="flex flex-nowrap items-center gap-1 sm:flex-wrap sm:gap-1.5">
          <button
            type="button"
            @click="prevLogPage"
            :disabled="logCurrentPage === 1"
            aria-label="Halaman sebelumnya"
            class="inline-flex h-8 w-8 items-center justify-center gap-1 rounded-full border border-[#ECEEF2] bg-white text-xs font-semibold text-[#4B5563] transition hover:bg-[#F5F6F8] hover:text-[#111827] disabled:cursor-not-allowed disabled:opacity-45 sm:h-auto sm:w-auto sm:px-3 sm:py-1.5"
          >
            <ChevronLeft :size="14" />
            <span class="hidden sm:inline">Sebelumnya</span>
          </button>

          <template v-for="(page, idx) in logVisiblePages" :key="`log-page-${idx}-${page}`">
            <span
              v-if="page === '...'"
              class="px-1 text-xs font-medium text-[#9CA3AF] sm:px-1.5"
            >
              ...
            </span>
            <button
              v-else
              type="button"
              @click="goToLogPage(page)"
              :class="[
                'flex h-8 min-w-[32px] items-center justify-center rounded-full px-2 text-xs font-semibold transition sm:px-2.5',
                page === logCurrentPage
                  ? 'bg-[#FF5A1F] text-white shadow-[0_4px_12px_rgba(255,90,31,0.28)]'
                  : 'border border-[#ECEEF2] bg-white text-[#4B5563] hover:bg-[#F5F6F8] hover:text-[#111827]'
              ]"
            >
              {{ page }}
            </button>
          </template>

          <button
            type="button"
            @click="nextLogPage"
            :disabled="logCurrentPage === logTotalPages"
            aria-label="Halaman berikutnya"
            class="inline-flex h-8 w-8 items-center justify-center gap-1 rounded-full border border-[#ECEEF2] bg-white text-xs font-semibold text-[#4B5563] transition hover:bg-[#F5F6F8] hover:text-[#111827] disabled:cursor-not-allowed disabled:opacity-45 sm:h-auto sm:w-auto sm:px-3 sm:py-1.5"
          >
            <span class="hidden sm:inline">Berikutnya</span>
            <ChevronRight :size="14" />
          </button>
        </div>
      </div>
    </section>
  </div>
    </InspectionLayout>
</template>
