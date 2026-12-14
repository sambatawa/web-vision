<script setup>
import { ref } from 'vue';
import {
    Search,
    Bell,
    HardDrive,
    AlertTriangle,
    CheckCircle2,
} from 'lucide-vue-next';
import { useInspectionData } from '../../composables/useInspectionData';
import { useNavigation } from '../../composables/useNavigation';

const {
    searchQuery,
    operatorName,
    operatorRole,
    operatorInitials,
    storageStatus,
    notifyStorageLow,
    notifications,
    lastScanNotice,
    selectCapture,
} = useInspectionData();

const { currentNavMeta, logoutNotice, navigateTo } = useNavigation();

const showNotifMenu = ref(false);

function handleNotificationClick(item) {
    if (item.cartonId) {
        selectCapture(item.cartonId);
    }
    if (item.targetNav) {
        navigateTo(item.targetNav);
    }
    showNotifMenu.value = false;
}
</script>

<template>
    <header class="relative z-20 flex shrink-0 flex-wrap items-center justify-between gap-4 rounded-[24px] bg-white px-5 py-3.5 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:px-7">
        <div class="min-w-0">
            <span class="font-normal text-[#9CA3AF] tracking-tight text-xl sm:text-2xl">{{ currentNavMeta.subtitle }}</span>
        </div>

        <div class="flex items-center gap-3 sm:gap-4">
            <Transition name="iv-tab" mode="out-in">
                <button
                    v-if="lastScanNotice || logoutNotice"
                    key="notice"
                    @click="navigateTo('home')"
                    class="hidden max-w-xs truncate rounded-full bg-[#FFF0EA] px-3.5 py-1.5 text-xs font-semibold text-[#FF5A1F] xl:inline-flex"
                >
                    {{ lastScanNotice || logoutNotice }}
                </button>
                <button
                    v-else-if="notifyStorageLow && storageStatus.isLow"
                    key="storage-warn"
                    @click="navigateTo('settings')"
                    :class="[
                        'hidden items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold transition xl:inline-flex',
                        storageStatus.isCritical
                            ? 'bg-red-50 text-red-600 hover:bg-red-100'
                            : 'bg-[#FFF0EA] text-[#FF5A1F] hover:bg-orange-100',
                    ]"
                >
                    <HardDrive :size="14" />
                    <span>
                        Storage Raspi {{ storageStatus.percent }}% ({{ storageStatus.freeGb }} GB
                        tersisa)
                    </span>
                </button>
            </Transition>

            <div class="relative hidden sm:block">
                <Search
                    class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-[#9CA3AF]"
                    :size="16"
                />
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari kardus, stasiun, atau fail..."
                    class="w-56 rounded-full border border-[#E6E8EC] bg-[#FAFAFB] py-2.5 pl-10 pr-4 text-sm text-slate-800 placeholder:text-[#9CA3AF] outline-none transition focus:border-[#FF5A1F] focus:bg-white focus:ring-0 md:w-64 xl:w-72"
                />
            </div>

            <div class="relative">
                <button
                    @click="showNotifMenu = !showNotifMenu"
                    aria-label="Notifikasi"
                    class="relative flex h-10 w-10 items-center justify-center rounded-full border border-[#ECEEF2] bg-white text-slate-700 transition hover:bg-slate-50"
                >
                    <Bell :size="18" :stroke-width="1.9" />
                    <span
                        v-if="notifications.length > 0"
                        class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#FF5A1F] px-1 text-[10px] font-bold text-white ring-2 ring-white"
                    >
                        {{ notifications.length }}
                    </span>
                </button>

                <Transition name="iv-dropdown">
                    <div
                        v-if="showNotifMenu"
                        class="absolute right-0 top-12 z-40 w-80 rounded-[22px] border border-[#ECEEF2] bg-white p-4 shadow-xl sm:w-96"
                    >
                    <div class="flex items-center justify-between border-b border-[#ECEEF2] pb-2.5">
                        <p class="text-sm font-semibold text-[#111827]">Notifikasi Sistem</p>
                        <button
                            @click="
                                navigateTo('settings');
                                showNotifMenu = false;
                            "
                            class="text-xs font-semibold text-[#FF5A1F] hover:underline"
                        >
                            Atur
                        </button>
                    </div>

                    <div class="custom-scrollbar mt-3 max-h-72 space-y-2 overflow-y-auto">
                        <button
                            v-for="notif in notifications"
                            :key="notif.id"
                            @click="handleNotificationClick(notif)"
                            :class="[
                                'flex w-full items-start gap-3 rounded-[16px] p-3 text-left transition',
                                notif.type === 'storage'
                                    ? notif.severity === 'critical'
                                        ? 'bg-red-50 hover:bg-red-100/80'
                                        : 'bg-[#FFF3EE] hover:bg-[#FFE6DC]'
                                    : 'bg-[#F5F6F8] hover:bg-[#ECEEF2]',
                            ]"
                        >
                            <div
                                :class="[
                                    'mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white shadow-sm',
                                    notif.severity === 'critical'
                                        ? 'text-red-600'
                                        : 'text-[#FF5A1F]',
                                ]"
                            >
                                <HardDrive v-if="notif.type === 'storage'" :size="17" />
                                <AlertTriangle v-else :size="17" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-bold text-[#111827]">{{ notif.title }}</p>
                                <p class="mt-0.5 text-[11px] leading-snug text-slate-600">
                                    {{ notif.detail }}
                                </p>
                            </div>
                        </button>

                        <div
                            v-if="notifications.length === 0"
                            class="flex flex-col items-center justify-center rounded-[16px] bg-[#F5F6F8] p-5 text-center"
                        >
                            <CheckCircle2 :size="20" class="mb-1 text-emerald-600" />
                            <p class="text-xs font-medium text-slate-600">
                                Semua sistem normal. Tidak ada notifikasi baru.
                            </p>
                        </div>
                    </div>
                </div>
                </Transition>
            </div>

            <button
                @click="navigateTo('settings')"
                aria-label="Pengaturan Profil"
                class="flex items-center gap-3 border-l border-[#ECEEF2] pl-3 text-left transition hover:opacity-85 sm:pl-4"
            >
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#FFE8DE] to-[#FFD2BF] text-sm font-bold text-[#E04914]">
                    {{ operatorInitials }}
                </div>
                <div class="hidden leading-tight md:block">
                    <p class="text-sm font-semibold text-[#111827]">{{ operatorName }}</p>
                    <p class="mt-0.5 text-xs text-[#9CA3AF]">{{ operatorRole }}</p>
                </div>
            </button>
        </div>
    </header>
</template>
