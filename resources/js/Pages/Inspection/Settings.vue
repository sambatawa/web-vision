<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import InspectionLayout from '@/Layouts/InspectionLayout.vue';
import {
  AlertTriangle,
  ArrowDown,
  ArrowRight,
  ArrowUp,
  ArrowUpDown,
  Bell,
  HardDrive,
  RotateCcw,
  Save,
  Volume2
} from 'lucide-vue-next';
import { useSettings } from '@/composables/useSettings';
import { useLocale } from '@/composables/useLocale';
import TablePagination from '@/Components/Common/TablePagination.vue';

const {
  operatorName,
  operatorRole,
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
  toggleLogSort,
  cycleLogCategoryFilter,
  resetLogFilters,
  goToLogPage,
  prevLogPage,
  nextLogPage,
  saveSettings
} = useSettings();

const page = usePage();
const authUser = computed(() => page.props.auth?.user || {});
const isAdmin = computed(() => Boolean(authUser.value.is_admin));
const { t, locale, formatDateLabel } = useLocale();

const profileInitials = computed(() => {
  const parts = String(operatorName.value || 'OP').trim().split(/\s+/).filter(Boolean);
  if (parts.length === 0) return 'OP';
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase();
});
</script>

<template>
    <InspectionLayout :title="t('settings.title')">
  <div class="custom-scrollbar flex min-h-0 min-w-0 flex-1 flex-col gap-4 overflow-x-hidden overflow-y-auto lg:gap-5 lg:pr-1">
    <div class="grid shrink-0 grid-cols-1 gap-4 lg:grid-cols-12 lg:gap-5">
    <section
      class="flex min-h-0 flex-col gap-5 rounded-[22px] bg-white p-4 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:rounded-[26px] sm:p-6 lg:col-span-6"
    >
      <div class="custom-scrollbar flex flex-1 flex-col gap-5 overflow-y-auto pr-1">
        <div>
          <h2 class="text-base font-semibold tracking-tight text-[#111827] sm:text-xl">{{ t('settings.profileTitle') }}</h2>
          <p class="mt-0.5 text-[11px] text-[#8C93A0] sm:mt-1 sm:text-xs">
            {{ t('settings.profileSubtitle') }}
          </p>
        </div>

        <div class="relative overflow-hidden rounded-2xl border border-[#E5E7EB] bg-[#F4F5F3] p-5 shadow-[0_4px_16px_rgba(15,23,42,0.04)] dark:border-[#262D3D] dark:bg-[#1A1F29]">
          <div
            class="pointer-events-none absolute -bottom-7 -left-7 h-16 w-16 rotate-45 bg-[#FF5A1F]"
            aria-hidden="true"
          />

          <div class="relative z-10 flex items-start justify-between gap-4">
            <div
              :class="[
                'flex h-12 w-12 shrink-0 items-center justify-center rounded-full text-sm font-bold tracking-tight shadow-2xs sm:h-14 sm:w-14 sm:text-base',
                isAdmin
                  ? 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300'
                  : 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300'
              ]"
            >
              {{ profileInitials }}
            </div>

            <div class="flex flex-col items-end gap-1.5 text-right">
              <span class="font-mono text-xs font-bold tracking-wide text-[#111827] dark:text-[#F3F4F6] sm:text-sm">
                {{ authUser.nik || '-' }}
              </span>
              <span
                :class="[
                  'inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold',
                  isAdmin
                    ? 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300'
                    : 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300'
                ]"
              >
                {{ isAdmin ? t('users.roleAdmin') : t('users.roleOperator') }}
              </span>
            </div>
          </div>

          <div class="relative z-10 my-5 text-right">
            <p class="truncate text-lg font-extrabold tracking-tight text-[#111827] dark:text-[#F9FAFB] sm:text-xl">
              {{ operatorName || 'Operator' }}
            </p>
            <p class="mt-1 truncate font-mono text-xs text-[#6B7280] dark:text-[#9CA3AF]">
              <span class="font-bold text-[#FF5A1F]">[</span>
              <span class="mx-1">{{ operatorRole || 'Carton Vision Line' }}</span>
              <span class="font-bold text-[#FF5A1F]">]</span>
            </p>
          </div>

          <div class="relative z-10 flex items-end justify-between gap-2 pt-1">
            <span class="pl-4 font-mono text-[11px] font-extrabold tracking-[0.22em] text-[#FF5A1F]">
              VISION QC
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
              <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" />
              {{ t('users.active') }}
            </span>
          </div>
        </div>

        <dl class="flex flex-1 flex-col justify-center divide-y divide-[#ECEEF2] overflow-hidden rounded-2xl bg-[#FAF7F5] px-4 dark:divide-[#FF5A1F]/15 dark:bg-[#FF5A1F]/[0.07] sm:px-5">
          <div class="flex flex-wrap items-center justify-between gap-2 py-3.5">
            <dt class="text-xs font-medium text-[#6B7280] dark:text-[#9CA3AF]">
              {{ t('users.nik') }}
            </dt>
            <dd class="font-mono text-sm font-semibold text-[#111827] dark:text-[#F3F4F6]">
              {{ authUser.nik || '-' }}
            </dd>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-2 py-3.5">
            <dt class="text-xs font-medium text-[#6B7280] dark:text-[#9CA3AF]">
              {{ t('settings.fullName') }}
            </dt>
            <dd class="text-right text-sm font-semibold text-[#111827] dark:text-[#F3F4F6]">
              {{ operatorName || '-' }}
            </dd>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-2 py-3.5">
            <dt class="text-xs font-medium text-[#6B7280] dark:text-[#9CA3AF]">
              {{ t('users.colRole') }}
            </dt>
            <dd class="text-right text-sm font-semibold text-[#111827] dark:text-[#F3F4F6]">
              {{ isAdmin ? t('users.roleAdmin') : t('users.roleOperator') }}
            </dd>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-2 py-3.5">
            <dt class="text-xs font-medium text-[#6B7280] dark:text-[#9CA3AF]">
              {{ t('settings.position') }}
            </dt>
            <dd class="text-right text-sm font-semibold text-[#111827] dark:text-[#F3F4F6]">
              {{ operatorRole || '-' }}
            </dd>
          </div>
        </dl>
      </div>
    </section>

    <section
      class="flex min-h-0 flex-col gap-5 rounded-[22px] bg-white p-4 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:rounded-[26px] sm:p-6 lg:col-span-6"
    >
      <div class="custom-scrollbar flex-1 space-y-5 overflow-y-auto px-1">
        <div class="flex items-center justify-between gap-2">
          <div>
            <h2 class="text-base font-semibold tracking-tight text-[#111827] sm:text-xl">
              {{ t('settings.notifStorageTitle') }}
            </h2>
            <p class="mt-0.5 text-[11px] text-[#8C93A0] sm:mt-1 sm:text-xs">
              {{
                isAdmin
                  ? t('settings.notifStorageAdminDesc')
                  : t('settings.notifStorageOperatorDesc')
              }}
            </p>
          </div>
          <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#F5F6F8] text-slate-700 sm:h-10 sm:w-10">
            <Bell :size="16" class="sm:h-[18px] sm:w-[18px]" />
          </div>
        </div>

        <div
          :class="[
            'rounded-[18px] p-3.5 sm:rounded-[22px] sm:p-5',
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
                  'flex h-8 w-8 items-center justify-center rounded-full bg-white shadow-2xs sm:h-10 sm:w-10',
                  storageStatus.isCritical
                    ? 'text-red-600'
                    : storageStatus.isLow
                      ? 'text-[#FF5A1F]'
                      : 'text-emerald-600'
                ]"
              >
                <HardDrive :size="16" class="sm:h-[18px] sm:w-[18px]" />
              </div>
              <div>
                <p class="text-xs font-bold text-[#111827] sm:text-sm">{{ t('settings.raspiStorageTitle') }}</p>
                <p class="text-[11px] text-[#6B7280] sm:text-xs">
                  {{
                    t('settings.raspiStorageUsage', {
                      used: storageStatus.usedGb,
                      total: storageStatus.totalGb,
                      free: storageStatus.freeGb,
                    })
                  }}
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
                  ? t('settings.statusCritical', { percent: storageStatus.percent })
                  : storageStatus.isLow
                    ? t('settings.statusLow', { percent: storageStatus.percent })
                    : t('settings.statusSafe', { percent: storageStatus.percent })
              }}
            </span>
          </div>

          <div class="relative mt-4 h-3 w-full overflow-hidden rounded-full bg-white/90">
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
            <div
              v-if="storageStatus.threshold > 0 && storageStatus.threshold < 100"
              :style="{ left: `${storageStatus.threshold}%` }"
              class="pointer-events-none absolute inset-y-0 w-0.5 bg-[#FF5A1F]"
            />
            <div
              v-if="storageStatus.criticalThreshold > storageStatus.threshold && storageStatus.criticalThreshold < 100"
              :style="{ left: `${storageStatus.criticalThreshold}%` }"
              class="pointer-events-none absolute inset-y-0 w-0.5 bg-red-600"
            />
          </div>

          <div v-if="isAdmin" class="mt-4">
            <div class="mb-1 flex items-center justify-between text-xs">
              <label for="storage-warn-threshold" class="font-medium text-[#6B7280]">
                {{ t('settings.thresholdLabel') }}
              </label>
              <span class="font-bold text-[#111827]">
                {{ locale === 'en' ? 'At least' : 'Minimal' }} {{ storageWarnThreshold }}%
              </span>
            </div>
            <input
              id="storage-warn-threshold"
              name="storage_warn_threshold"
              v-model.number="storageWarnThreshold"
              type="range"
              min="0"
              max="100"
              step="1"
              class="h-2 w-full accent-[#FF5A1F]"
            />
            <div class="mt-1 flex justify-between font-mono text-[10px] text-[#8C93A0]">
              <span>0%</span>
              <span>50%</span>
              <span>100%</span>
            </div>
          </div>

          <div
            v-else
            class="mt-3.5 flex items-center justify-between border-t border-black/5 pt-3 text-xs"
          >
            <span class="font-medium text-[#6B7280]">
              {{ t('settings.thresholdLabel') }}
            </span>
            <span class="font-bold text-[#111827]">
              {{ locale === 'en' ? 'At least' : 'Minimal' }} {{ storageWarnThreshold }}%
            </span>
          </div>

          <div class="mt-3 grid grid-cols-3 gap-2 text-[11px]">
            <div class="rounded-xl bg-white/85 px-2.5 py-1.5">
              <p class="font-semibold text-emerald-700">{{ t('settings.rangeSafeLabel') }}</p>
              <p class="mt-0.5 text-[10px] text-[#6B7280]">
                {{
                  storageStatus.threshold === 0
                    ? '-'
                    : t('settings.rangeSafeValue', { threshold: storageStatus.threshold })
                }}
              </p>
            </div>
            <div class="rounded-xl bg-white/85 px-2.5 py-1.5">
              <p class="font-semibold text-[#FF5A1F]">{{ t('settings.rangeLowLabel') }}</p>
              <p class="mt-0.5 text-[10px] text-[#6B7280]">
                {{
                  storageStatus.threshold >= 100
                    ? '-'
                    : t('settings.rangeLowValue', {
                        min: storageStatus.threshold,
                        max: Math.max(storageStatus.threshold, storageStatus.criticalThreshold - 1),
                      })
                }}
              </p>
            </div>
            <div class="rounded-xl bg-white/85 px-2.5 py-1.5">
              <p class="font-semibold text-red-600">{{ t('settings.rangeCriticalLabel') }}</p>
              <p class="mt-0.5 text-[10px] text-[#6B7280]">
                {{ t('settings.rangeCriticalValue', { critical: storageStatus.criticalThreshold }) }}
              </p>
            </div>
          </div>
        </div>

        <div v-if="isAdmin" class="space-y-3">
          <div class="flex items-center justify-between rounded-[18px] bg-[#F5F6F8] px-4 py-3.5">
            <div class="flex items-center gap-3">
              <div
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-[#FF5A1F] shadow-2xs"
              >
                <HardDrive :size="18" />
              </div>
              <div class="leading-tight">
                <p class="text-sm font-semibold text-[#111827]">
                  {{ t('settings.toggleStorageTitle') }}
                </p>
                <p class="mt-0.5 text-xs text-[#8C93A0]">
                  {{ t('settings.toggleStorageDesc', { threshold: storageWarnThreshold }) }}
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
                <p class="text-sm font-semibold text-[#111827]">{{ t('settings.toggleFailTitle') }}</p>
                <p class="mt-0.5 text-xs text-[#8C93A0]">
                  {{ t('settings.toggleFailDesc') }}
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
                <p class="text-sm font-semibold text-[#111827]">{{ t('settings.toggleSoundTitle') }}</p>
                <p class="mt-0.5 text-xs text-[#8C93A0]">
                  {{ t('settings.toggleSoundDesc') }}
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

        <dl
          v-else
          class="divide-y divide-[#ECEEF2] rounded-[20px] border border-[#ECEEF2] bg-white px-4 sm:px-5"
        >
          <div class="flex items-center justify-between gap-3 py-3.5">
            <dt class="flex min-w-0 items-center gap-3">
              <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#FFF0EA] text-[#FF5A1F]">
                <HardDrive :size="15" />
              </span>
              <div class="min-w-0 leading-tight">
                <p class="text-sm font-semibold text-[#111827]">
                  {{ t('settings.toggleStorageTitle') }}
                </p>
                <p class="mt-0.5 text-xs text-[#8C93A0]">
                  {{ t('settings.toggleStorageDesc', { threshold: storageWarnThreshold }) }}
                </p>
              </div>
            </dt>
            <dd class="shrink-0">
              <span
                :class="[
                  'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold',
                  notifyStorageLow
                    ? 'bg-emerald-50 text-emerald-700'
                    : 'bg-[#F5F6F8] text-[#6B7280]'
                ]"
              >
                {{ notifyStorageLow ? t('users.active') : t('users.inactive') }}
              </span>
            </dd>
          </div>

          <div class="flex items-center justify-between gap-3 py-3.5">
            <dt class="flex min-w-0 items-center gap-3">
              <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#F5F6F8] text-[#4B5563]">
                <AlertTriangle :size="15" />
              </span>
              <div class="min-w-0 leading-tight">
                <p class="text-sm font-semibold text-[#111827]">
                  {{ t('settings.toggleFailTitle') }}
                </p>
                <p class="mt-0.5 text-xs text-[#8C93A0]">
                  {{ t('settings.toggleFailDesc') }}
                </p>
              </div>
            </dt>
            <dd class="shrink-0">
              <span
                :class="[
                  'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold',
                  notifyOnFail
                    ? 'bg-emerald-50 text-emerald-700'
                    : 'bg-[#F5F6F8] text-[#6B7280]'
                ]"
              >
                {{ notifyOnFail ? t('users.active') : t('users.inactive') }}
              </span>
            </dd>
          </div>

          <div class="flex items-center justify-between gap-3 py-3.5">
            <dt class="flex min-w-0 items-center gap-3">
              <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#F5F6F8] text-[#4B5563]">
                <Volume2 :size="15" />
              </span>
              <div class="min-w-0 leading-tight">
                <p class="text-sm font-semibold text-[#111827]">
                  {{ t('settings.toggleSoundTitle') }}
                </p>
                <p class="mt-0.5 text-xs text-[#8C93A0]">
                  {{ t('settings.toggleSoundDesc') }}
                </p>
              </div>
            </dt>
            <dd class="shrink-0">
              <span
                :class="[
                  'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold',
                  notifySound
                    ? 'bg-emerald-50 text-emerald-700'
                    : 'bg-[#F5F6F8] text-[#6B7280]'
                ]"
              >
                {{ notifySound ? t('users.active') : t('users.inactive') }}
              </span>
            </dd>
          </div>
        </dl>
      </div>

      <div
        v-if="isAdmin"
        class="flex flex-wrap items-center justify-end gap-3 border-t border-[#ECEEF2] pt-4"
      >
        <button
          type="button"
          @click="saveSettings"
          class="flex w-full shrink-0 items-center justify-center gap-2 rounded-full bg-[#FF5A1F] px-5 py-2.5 text-xs font-semibold text-white shadow-[0_6px_16px_rgba(255,90,31,0.28)] transition hover:bg-[#EA4D14] sm:w-auto"
        >
          <Save :size="14" />
          <span>{{ t('settings.saveChanges') }}</span>
        </button>
      </div>
    </section>
    </div>

    <section
      class="flex shrink-0 flex-col rounded-[22px] bg-white p-4 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:rounded-[26px] sm:p-6"
    >
      <div class="flex shrink-0 flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-base font-semibold tracking-tight text-[#111827] sm:text-xl">
            {{ t('settings.historyTitle') }}
          </h2>
          <p class="mt-0.5 text-[11px] text-[#8C93A0] sm:text-xs">
            {{ t('settings.historySubtitle') }}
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
            <span>{{ t('settings.resetFilter') }}</span>
          </button>
        </div>
      </div>

      <div class="mt-4 overflow-hidden rounded-xl border border-[#ECEEF2] bg-white">
        <div class="custom-scrollbar overflow-x-auto">
        <table class="w-full min-w-[780px] border-collapse text-left text-sm">
          <thead>
            <tr class="divide-x divide-[#ECEEF2] border-b border-[#ECEEF2] bg-[#F5F6F8] text-xs font-semibold text-[#6B7280]">
              <th class="w-12 px-3 py-3 text-center">{{ t('settings.colNo') }}</th>
              <th class="px-3.5 py-3 text-center">
                <button
                  type="button"
                  @click="toggleLogSort('changedAt')"
                  class="inline-flex items-center justify-center gap-1.5 font-semibold transition hover:text-[#111827]"
                >
                  <span>{{ t('settings.colChangedAt') }}</span>
                  <ArrowUp v-if="logSortState.key === 'changedAt' && logSortState.direction === 'asc'" :size="12" class="text-[#FF5A1F]" />
                  <ArrowDown v-else-if="logSortState.key === 'changedAt' && logSortState.direction === 'desc'" :size="12" class="text-[#FF5A1F]" />
                  <ArrowUpDown v-else :size="12" class="opacity-50" />
                </button>
              </th>
              <th class="px-3.5 py-3 text-center">
                <button
                  type="button"
                  @click="toggleLogSort('actorName')"
                  class="inline-flex items-center justify-center gap-1.5 font-semibold transition hover:text-[#111827]"
                >
                  <span>{{ t('settings.colActor') }}</span>
                  <ArrowUp v-if="logSortState.key === 'actorName' && logSortState.direction === 'asc'" :size="12" class="text-[#FF5A1F]" />
                  <ArrowDown v-else-if="logSortState.key === 'actorName' && logSortState.direction === 'desc'" :size="12" class="text-[#FF5A1F]" />
                  <ArrowUpDown v-else :size="12" class="opacity-50" />
                </button>
              </th>
              <th class="px-3.5 py-3 text-center">
                <button
                  type="button"
                  @click="cycleLogCategoryFilter"
                  :title="t('settings.categoryFilterHint')"
                  class="inline-flex items-center justify-center gap-1.5 font-semibold transition hover:text-[#111827]"
                >
                  <span>{{ t('settings.colCategory') }}</span>
                  <span
                    v-if="logCategoryFilter !== 'ALL'"
                    :class="[
                      'rounded-md px-1.5 py-0.5 text-[10px] font-semibold leading-none',
                      logCategoryFilter === 'Notifikasi Kardus'
                        ? 'bg-amber-50 text-amber-700'
                        : logCategoryFilter === 'Notifikasi Penyimpanan'
                          ? 'bg-[#FFF0EA] text-[#FF5A1F]'
                          : 'bg-[#F5F6F8] text-[#4B5563]'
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
                  <ArrowUpDown v-else :size="12" class="opacity-50" />
                </button>
              </th>
              <th class="px-3.5 py-3 text-center">
                <button
                  type="button"
                  @click="toggleLogSort('changes')"
                  class="inline-flex items-center justify-center gap-1.5 font-semibold transition hover:text-[#111827]"
                >
                  <span>{{ t('settings.colDetails') }}</span>
                  <ArrowUp v-if="logSortState.key === 'changes' && logSortState.direction === 'asc'" :size="12" class="text-[#FF5A1F]" />
                  <ArrowDown v-else-if="logSortState.key === 'changes' && logSortState.direction === 'desc'" :size="12" class="text-[#FF5A1F]" />
                  <ArrowUpDown v-else :size="12" class="opacity-50" />
                </button>
              </th>
            </tr>
          </thead>

          <tbody class="divide-y divide-[#ECEEF2] bg-white">
            <tr
              v-for="(log, index) in paginatedSettingLogs"
              :key="log.id"
              class="divide-x divide-[#ECEEF2] transition-colors hover:bg-[#FAFAFB]"
            >
              <td class="px-3 py-1 text-center font-mono text-xs font-medium tabular-nums text-[#8C93A0]">
                {{ (logCurrentPage - 1) * logsPerPage + index + 1 }}
              </td>

              <td class="whitespace-nowrap px-3 py-1 text-xs text-[#6B7280]">
                <span class="font-medium text-slate-700">{{ formatDateLabel(log.dateLabel) }}</span>
                <span class="ml-1.5 font-mono text-[11px] tabular-nums text-[#8C93A0]">{{ log.timestamp }}</span>
              </td>

              <td class="whitespace-nowrap px-3 py-1">
                <div class="leading-tight">
                  <p class="text-xs font-semibold text-[#111827]">{{ log.actorName }}</p>
                  <p v-if="log.actorRole" class="mt-0.5 text-[11px] text-[#8C93A0]">
                    {{ log.actorRole }}
                  </p>
                </div>
              </td>

              <td class="whitespace-nowrap px-3 py-1 text-center">
                <span
                  :class="[
                    'inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold',
                    log.category === 'Notifikasi Kardus'
                      ? 'bg-amber-50 text-amber-700'
                      : log.category === 'Notifikasi Penyimpanan'
                        ? 'bg-[#FFF0EA] text-[#FF5A1F]'
                        : 'bg-[#F5F6F8] text-[#4B5563]'
                  ]"
                >
                  {{ log.category }}
                </span>
              </td>

              <td class="px-3 py-1">
                <div class="space-y-1">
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
              <td colspan="5" class="px-3 py-12 text-center text-xs text-[#8C93A0]">
                {{
                  settingLogs.length === 0
                    ? t('settings.emptyLogs')
                    : t('settings.emptyFilteredLogs')
                }}
              </td>
            </tr>
          </tbody>
        </table>
        </div>
      </div>

      <TablePagination
        :current-page="logCurrentPage"
        :total-pages="logTotalPages"
        :total-items="logTotalItems"
        :page-start="logPageStart"
        :page-end="logPageEnd"
        @go="goToLogPage"
        @prev="prevLogPage"
        @next="nextLogPage"
      />
    </section>
  </div>
    </InspectionLayout>
</template>
