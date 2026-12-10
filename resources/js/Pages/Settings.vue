<script setup>
import {
    AlertTriangle,
    Bell,
    CheckCircle2,
    ChevronDown,
    HardDrive,
    RotateCcw,
    Save,
    User,
    Volume2,
} from 'lucide-vue-next';
import InspectionLayout from '../Layouts/InspectionLayout.vue';
import { useSettings } from '../composables/useSettings';

const {
    operatorName,
    operatorRole,
    activeShift,
    operatorInitials,
    shiftOptions,
    notifyOnFail,
    notifySound,
    notifyStorageLow,
    storageWarnThreshold,
    storageStatus,
    savedFeedback,
    saveSettings,
    applyStoragePreset,
    toggleNotification,
    saveThreshold,
    resetDefaults,
} = useSettings();
</script>

<template>
    <InspectionLayout title="Pengaturan">
        <div class="grid min-h-0 flex-1 grid-cols-1 gap-4 lg:grid-cols-12 lg:gap-5">
            <section class="iv-fade-up flex min-h-0 flex-col justify-between gap-5 rounded-[26px] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:p-6 lg:col-span-6">
                <div class="custom-scrollbar flex-1 space-y-5 overflow-y-auto px-1">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-xl font-semibold tracking-tight text-[#111827]">
                                Profil Operator
                            </h2>
                            <p class="mt-1 text-xs text-[#8C93A0]">
                                Identitas operator dan shift aktif yang tampil pada header
                                dashboard.
                            </p>
                        </div>
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-full bg-[#F5F6F8] text-slate-700"
                        >
                            <User :size="18" />
                        </div>
                    </div>

                    <div class="flex items-center gap-4 rounded-[20px] bg-[#F5F6F8] p-4">
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#FFE8DE] to-[#FFD2BF] text-lg font-bold text-[#E04914]">
                            {{ operatorInitials }}
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-base font-bold text-[#111827]">
                                {{ operatorName || 'Operator' }}
                            </p>
                            <p class="truncate text-xs text-[#6B7280]">
                                {{ operatorRole || 'Carton Vision Line' }}
                            </p>
                            <p
                                class="mt-1 inline-flex rounded-full bg-white px-2.5 py-0.5 text-[11px] font-semibold text-slate-700"
                            >
                                {{ activeShift }}
                            </p>
                        </div>
                    </div>

                    <!-- Profile Form Fields -->
                    <div class="space-y-4">
                        <div>
                            <label class="mb-1.5 block text-xs font-medium text-[#6B7280]">
                                Nama Operator
                            </label>
                            <input
                                v-model="operatorName"
                                type="text"
                                placeholder="Contoh: Inas Samara"
                                class="w-full rounded-[16px] border border-[#E6E8EC] bg-[#FAFAFB] px-4 py-3 text-sm font-medium text-[#111827] outline-none transition focus:border-[#FF5A1F] focus:bg-white focus:ring-0"
                            />
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-medium text-[#6B7280]">
                                Line / Jabatan
                            </label>
                            <input
                                v-model="operatorRole"
                                type="text"
                                placeholder="Contoh: Carton Vision Line"
                                class="w-full rounded-[16px] border border-[#E6E8EC] bg-[#FAFAFB] px-4 py-3 text-sm font-medium text-[#111827] outline-none transition focus:border-[#FF5A1F] focus:bg-white focus:ring-0"
                            />
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-medium text-[#6B7280]">
                                Shift Aktif
                            </label>
                            <div class="relative">
                                <select
                                    v-model="activeShift"
                                    class="no-native-arrow w-full appearance-none rounded-[16px] border border-[#E6E8EC] bg-white px-4 py-3 pr-10 text-sm font-medium text-[#111827] outline-none transition focus:border-[#FF5A1F] focus:ring-0"
                                >
                                    <option v-for="shift in shiftOptions" :key="shift" :value="shift">
                                        {{ shift }}
                                    </option>
                                </select>
                                <ChevronDown
                                    :size="16"
                                    class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-500"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Save Buttons -->
                <div
                    class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-[#ECEEF2] pt-4"
                >
                    <Transition name="iv-tab" mode="out-in">
                        <span
                            v-if="savedFeedback"
                            :key="savedFeedback"
                            class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700"
                        >
                            <CheckCircle2 :size="14" />
                            {{ savedFeedback }}
                        </span>
                        <div v-else key="empty-feedback" />
                    </Transition>

                    <div class="flex items-center gap-2.5">
                        <button
                            @click="resetDefaults"
                            class="flex items-center gap-2 rounded-full border border-[#E6E8EC] bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                        >
                            <RotateCcw :size="14" />
                            <span>Reset</span>
                        </button>

                        <button
                            @click="saveSettings"
                            class="flex items-center gap-2 rounded-full bg-[#FF5A1F] px-5 py-2.5 text-xs font-semibold text-white shadow-[0_6px_16px_rgba(255,90,31,0.28)] transition hover:bg-[#EA4D14]"
                        >
                            <Save :size="14" />
                            <span>Simpan Pengaturan</span>
                        </button>
                    </div>
                </div>
            </section>

            <section
                class="iv-fade-up iv-delay-1 flex min-h-0 flex-col gap-5 rounded-[26px] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:p-6 lg:col-span-6"
            >
                <div class="custom-scrollbar flex-1 space-y-5 overflow-y-auto px-1">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-xl font-semibold tracking-tight text-[#111827]">
                                Notifikasi dan Penyimpanan Raspberry Pi
                            </h2>
                            <p class="mt-1 text-xs text-[#8C93A0]">
                                Atur peringatan kardus FAIL dan notifikasi ruang penyimpanan lokal
                                Raspberry Pi.
                            </p>
                        </div>
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-full bg-[#F5F6F8] text-slate-700"
                        >
                            <Bell :size="18" />
                        </div>
                    </div>

                    <div
                        :class="[
                            'rounded-[22px] p-4 sm:p-5',
                            storageStatus.isLow
                                ? storageStatus.isCritical
                                    ? 'bg-red-50 ring-2 ring-red-200'
                                    : 'bg-[#FFF3EE] ring-1 ring-[#FF5A1F]/30'
                                : 'bg-[#F5F6F8]',
                        ]"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <div
                                    :class="[
                                        'flex h-10 w-10 items-center justify-center rounded-full bg-white shadow-sm',
                                        storageStatus.isCritical
                                            ? 'text-red-600'
                                            : storageStatus.isLow
                                              ? 'text-[#FF5A1F]'
                                              : 'text-emerald-600',
                                    ]"
                                >
                                    <HardDrive :size="18" />
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-[#111827]">
                                        Penyimpanan Lokal Raspberry Pi
                                    </p>
                                    <p class="text-xs text-[#6B7280]">
                                        Terpakai {{ storageStatus.usedGb }} GB dari
                                        {{ storageStatus.totalGb }} GB • Sisa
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
                                          : 'bg-emerald-100 text-emerald-700',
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

                        <!-- Progress Bar -->
                        <div class="mt-4 h-3 w-full overflow-hidden rounded-full bg-white/90">
                            <div
                                :style="{ width: `${storageStatus.percent}%` }"
                                :class="[
                                    'h-full rounded-full transition-all duration-300',
                                    storageStatus.isCritical
                                        ? 'bg-red-600'
                                        : storageStatus.isLow
                                          ? 'bg-[#FF5A1F]'
                                          : 'bg-emerald-500',
                                ]"
                            />
                        </div>

                        <!-- Threshold Slider -->
                        <div class="mt-4">
                            <div class="mb-1 flex items-center justify-between text-xs">
                                <span class="font-medium text-[#6B7280]">
                                    Ambang Batas Peringatan Storage
                                </span>
                                <span class="font-bold text-[#111827]">
                                    ≥ {{ storageWarnThreshold }}%
                                </span>
                            </div>
                            <input
                                v-model.number="storageWarnThreshold"
                                @change="saveThreshold"
                                type="range"
                                min="60"
                                max="95"
                                step="5"
                                class="h-2 w-full cursor-pointer accent-[#FF5A1F]"
                            />
                        </div>

                        <!-- Quick Simulation Presets -->
                        <div
                            class="mt-3 flex flex-wrap items-center gap-2 border-t border-black/5 pt-3"
                        >
                            <span class="text-[11px] font-medium text-[#6B7280]">
                                Uji Kondisi Storage:
                            </span>
                            <button
                                @click="applyStoragePreset(17.6)"
                                class="rounded-full bg-white px-3 py-1 text-[11px] font-semibold text-emerald-700 shadow-sm transition hover:bg-emerald-50"
                            >
                                Aman (55%)
                            </button>
                            <button
                                @click="applyStoragePreset(28.4)"
                                class="rounded-full bg-white px-3 py-1 text-[11px] font-semibold text-[#FF5A1F] shadow-sm transition hover:bg-orange-50"
                            >
                                Hampir Habis (89%)
                            </button>
                            <button
                                @click="applyStoragePreset(30.8)"
                                class="rounded-full bg-white px-3 py-1 text-[11px] font-semibold text-red-600 shadow-sm transition hover:bg-red-50"
                            >
                                Kritis (96%)
                            </button>
                        </div>
                    </div>

                    <!-- Notification Toggles -->
                    <div class="space-y-3">
                        <div
                            class="flex items-center justify-between rounded-[18px] bg-[#F5F6F8] px-4 py-3.5"
                        >
                            <div class="flex items-center gap-3">
                                <div
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-[#FF5A1F] shadow-sm"
                                >
                                    <HardDrive :size="18" />
                                </div>
                                <div class="leading-tight">
                                    <p class="text-sm font-semibold text-[#111827]">
                                        Notifikasi Storage Lokal Raspi Habis
                                    </p>
                                    <p class="mt-0.5 text-xs text-[#8C93A0]">
                                        Tampilkan peringatan jika ruang SD Card Raspi ≥
                                        {{ storageWarnThreshold }}%
                                    </p>
                                </div>
                            </div>

                            <button
                                type="button"
                                role="switch"
                                :aria-checked="notifyStorageLow"
                                @click="toggleNotification('storage')"
                                :class="[
                                    'flex h-6 w-11 shrink-0 items-center rounded-full p-0.5 transition-colors duration-200',
                                    notifyStorageLow ? 'bg-[#FF5A1F]' : 'bg-slate-300',
                                ]"
                            >
                                <span
                                    :class="[
                                        'h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-200',
                                        notifyStorageLow ? 'translate-x-5' : 'translate-x-0',
                                    ]"
                                />
                            </button>
                        </div>

                        <div
                            class="flex items-center justify-between rounded-[18px] bg-[#F5F6F8] px-4 py-3.5"
                        >
                            <div class="flex items-center gap-3">
                                <div
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-slate-700 shadow-sm"
                                >
                                    <AlertTriangle :size="18" />
                                </div>
                                <div class="leading-tight">
                                    <p class="text-sm font-semibold text-[#111827]">
                                        Notifikasi Kardus FAIL Baru
                                    </p>
                                    <p class="mt-0.5 text-xs text-[#8C93A0]">
                                        Kirim alert ke lonceng notifikasi setiap ada kardus FAIL
                                        terdeteksi
                                    </p>
                                </div>
                            </div>

                            <button
                                type="button"
                                role="switch"
                                :aria-checked="notifyOnFail"
                                @click="toggleNotification('fail')"
                                :class="[
                                    'flex h-6 w-11 shrink-0 items-center rounded-full p-0.5 transition-colors duration-200',
                                    notifyOnFail ? 'bg-[#FF5A1F]' : 'bg-slate-300',
                                ]"
                            >
                                <span
                                    :class="[
                                        'h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-200',
                                        notifyOnFail ? 'translate-x-5' : 'translate-x-0',
                                    ]"
                                />
                            </button>
                        </div>

                        <div
                            class="flex items-center justify-between rounded-[18px] bg-[#F5F6F8] px-4 py-3.5"
                        >
                            <div class="flex items-center gap-3">
                                <div
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-slate-700 shadow-sm"
                                >
                                    <Volume2 :size="18" />
                                </div>
                                <div class="leading-tight">
                                    <p class="text-sm font-semibold text-[#111827]">
                                        Banner & Suara Peringatan
                                    </p>
                                    <p class="mt-0.5 text-xs text-[#8C93A0]">
                                        Aktifkan sorotan peringatan untuk alert prioritas tinggi
                                    </p>
                                </div>
                            </div>

                            <button
                                type="button"
                                role="switch"
                                :aria-checked="notifySound"
                                @click="toggleNotification('sound')"
                                :class="[
                                    'flex h-6 w-11 shrink-0 items-center rounded-full p-0.5 transition-colors duration-200',
                                    notifySound ? 'bg-[#FF5A1F]' : 'bg-slate-300',
                                ]"
                            >
                                <span
                                    :class="[
                                        'h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-200',
                                        notifySound ? 'translate-x-5' : 'translate-x-0',
                                    ]"
                                />
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </InspectionLayout>
</template>
