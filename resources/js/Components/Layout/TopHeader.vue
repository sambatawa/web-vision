<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import {
    Search,
    Bell,
    HardDrive,
    AlertTriangle,
    CheckCircle2,
    X,
    ArrowRight,
    Sun,
    Moon,
} from 'lucide-vue-next';
import { useInspectionData } from '../../composables/useInspectionData';
import { useNavigation } from '../../composables/useNavigation';
import { useTheme } from '../../composables/useTheme';

const {
    searchQuery,
    filteredFailCartons,
    operatorName,
    operatorRole,
    operatorInitials,
    storageStatus,
    notifyStorageLow,
    notifications,
    lastScanNotice,
    selectCapture,
} = useInspectionData();

const { activeNav, currentNavMeta, logoutNotice, navigateTo } = useNavigation();
const { isDark, toggleTheme } = useTheme();

const showNotifMenu = ref(false);
const showSearchDropdown = ref(false);
const searchContainerRef = ref(null);
const notifContainerRef = ref(null);

const hasSearchQuery = computed(() => searchQuery.value.trim().length > 0);
const searchPreviewResults = computed(() => filteredFailCartons.value.slice(0, 6));

function handleNotificationClick(item) {
    if (item.cartonId) {
        selectCapture(item.cartonId);
    }
    if (item.targetNav) {
        navigateTo(item.targetNav);
    }
    showNotifMenu.value = false;
}

function handleSearchFocus() {
    showNotifMenu.value = false;
    showSearchDropdown.value = true;
}

function clearSearch() {
    searchQuery.value = '';
    showSearchDropdown.value = false;
}

function handleSearchEnter() {
    if (!hasSearchQuery.value) return;
    showSearchDropdown.value = false;
    if (activeNav.value !== 'history') {
        navigateTo('history');
    }
}

function handleSelectSearchResult(carton) {
    selectCapture(carton.id);
    showSearchDropdown.value = false;
    if (activeNav.value !== 'home') {
        navigateTo('home');
    }
}

function viewAllSearchResults() {
    showSearchDropdown.value = false;
    if (activeNav.value !== 'history') {
        navigateTo('history');
    }
}

function handleClickOutside(event) {
    if (searchContainerRef.value && !searchContainerRef.value.contains(event.target)) {
        showSearchDropdown.value = false;
    }
    if (notifContainerRef.value && !notifContainerRef.value.contains(event.target)) {
        showNotifMenu.value = false;
    }
}

onMounted(() => {
    document.addEventListener('mousedown', handleClickOutside);
});

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', handleClickOutside);
});
</script>

<template>
    <header class="relative z-40 flex shrink-0 flex-nowrap items-center justify-between gap-2 rounded-[20px] bg-white px-3.5 py-2.5 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:gap-4 sm:rounded-[24px] sm:px-7 sm:py-3.5">
        <div class="min-w-0 flex-1">
            <span class="block truncate text-sm font-medium tracking-tight text-[#9CA3AF] sm:text-2xl sm:font-normal">{{ currentNavMeta.subtitle }}</span>
        </div>

        <div class="flex shrink-0 items-center gap-2 sm:gap-4">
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

            <div ref="searchContainerRef" class="relative hidden sm:block">
                <Search
                    class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-[#9CA3AF]"
                    :size="16"
                />
                <input
                    id="global-search-input"
                    name="search"
                    v-model="searchQuery"
                    type="text"
                    autocomplete="off"
                    aria-label="Cari kardus, stasiun, atau fail"
                    placeholder="Cari kardus, stasiun, atau fail..."
                    @focus="handleSearchFocus"
                    @input="showSearchDropdown = true"
                    @keydown.enter.prevent="handleSearchEnter"
                    @keydown.esc="showSearchDropdown = false"
                    class="w-56 rounded-full border border-[#E6E8EC] bg-[#FAFAFB] py-2.5 pl-10 pr-9 text-sm text-slate-800 placeholder:text-[#9CA3AF] outline-none transition focus:border-[#FF5A1F] focus:bg-white focus:ring-0 md:w-64 xl:w-72"
                />
                <button
                    v-if="hasSearchQuery"
                    type="button"
                    @click="clearSearch"
                    aria-label="Hapus pencarian"
                    class="absolute right-3 top-1/2 flex h-5 w-5 -translate-y-1/2 items-center justify-center rounded-full bg-[#ECEEF2] text-slate-600 transition hover:bg-slate-300 hover:text-slate-900"
                >
                    <X :size="12" />
                </button>

                <Transition name="iv-dropdown">
                    <div
                        v-if="showSearchDropdown && hasSearchQuery"
                        class="absolute right-0 top-12 z-50 w-80 overflow-hidden rounded-[22px] border border-[#ECEEF2] bg-white p-3 shadow-xl sm:w-96"
                    >
                        <div class="flex items-center justify-between border-b border-[#ECEEF2] px-1.5 pb-2">
                            <p class="text-xs font-semibold text-[#111827]">
                                Hasil Pencarian ({{ filteredFailCartons.length }})
                            </p>
                            <button
                                type="button"
                                @click="clearSearch"
                                class="text-[11px] font-semibold text-[#8C93A0] transition hover:text-[#FF5A1F]"
                            >
                                Bersihkan
                            </button>
                        </div>

                        <div
                            v-if="searchPreviewResults.length > 0"
                            class="custom-scrollbar mt-2 max-h-72 space-y-1.5 overflow-y-auto"
                        >
                            <button
                                v-for="carton in searchPreviewResults"
                                :key="`search-${carton.id}`"
                                type="button"
                                @click="handleSelectSearchResult(carton)"
                                class="flex w-full items-center justify-between gap-3 rounded-[14px] px-3 py-2.5 text-left transition hover:bg-[#F5F6F8]"
                            >
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="h-2 w-2 shrink-0 rounded-full bg-[#FF5A1F]" />
                                        <span class="truncate font-mono text-xs font-bold text-[#111827]">
                                            {{ carton.id }}
                                        </span>
                                    </div>
                                    <p class="mt-0.5 truncate text-[11px] text-[#8C93A0]">
                                        {{ carton.date_label }} • {{ carton.timestamp }}
                                        <template v-if="carton.defects?.length">
                                            • {{ carton.defects[0].defect_class }}
                                        </template>
                                    </p>
                                </div>

                                <div class="flex shrink-0 items-center gap-1">
                                    <span
                                        v-for="stNo in [1, 2, 3, 4].filter((n) => carton[`station_${n}`] === 'FAIL')"
                                        :key="`search-${carton.id}-st-${stNo}`"
                                        class="rounded-full bg-[#FFF0EA] px-2 py-0.5 text-[10px] font-bold text-[#FF5A1F]"
                                    >
                                        ST {{ stNo }}
                                    </span>
                                </div>
                            </button>
                        </div>

                        <div
                            v-else
                            class="mt-2 rounded-[14px] bg-[#F5F6F8] px-4 py-5 text-center text-xs text-[#8C93A0]"
                        >
                            Tidak ada kardus yang cocok dengan "<span class="font-semibold text-[#111827]">{{ searchQuery }}</span>".
                        </div>

                        <div
                            v-if="filteredFailCartons.length > 0"
                            class="mt-2 border-t border-[#ECEEF2] pt-2"
                        >
                            <button
                                type="button"
                                @click="viewAllSearchResults"
                                class="flex w-full items-center justify-center gap-1.5 rounded-[12px] bg-[#FFF0EA] px-3 py-2 text-xs font-semibold text-[#FF5A1F] transition hover:bg-[#FFE3D8]"
                            >
                                <span>Lihat semua {{ filteredFailCartons.length }} hasil di Riwayat</span>
                                <ArrowRight :size="13" />
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>

            <button
                type="button"
                @click="toggleTheme"
                :title="isDark ? 'Ganti ke Light Mode' : 'Ganti ke Dark Mode'"
                :aria-label="isDark ? 'Ganti ke Light Mode' : 'Ganti ke Dark Mode'"
                class="flex h-9 w-9 items-center justify-center rounded-full border border-[#ECEEF2] bg-white text-[#4B5563] transition hover:bg-[#F5F6F8] hover:text-[#111827] dark:border-[#262D3D] dark:bg-[#1E2430] dark:text-[#FBBF24] dark:hover:bg-[#252C3B] sm:h-10 sm:w-10"
            >
                <Sun v-if="isDark" :size="17" :stroke-width="1.9" />
                <Moon v-else :size="17" :stroke-width="1.9" />
            </button>

            <div ref="notifContainerRef" class="relative">
                <button
                    @click="
                        showNotifMenu = !showNotifMenu;
                        showSearchDropdown = false;
                    "
                    aria-label="Notifikasi"
                    class="relative flex h-9 w-9 items-center justify-center rounded-full border border-[#ECEEF2] bg-white text-slate-700 transition hover:bg-slate-50 sm:h-10 sm:w-10"
                >
                    <Bell :size="17" :stroke-width="1.9" />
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
                        class="fixed left-3 right-3 top-[70px] z-50 w-auto rounded-[22px] border border-[#ECEEF2] bg-white p-4 shadow-xl sm:absolute sm:left-auto sm:right-0 sm:top-12 sm:w-96"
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
                class="flex items-center gap-2.5 border-l border-[#ECEEF2] pl-2 text-left transition hover:opacity-85 sm:gap-3 sm:pl-4"
            >
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#FFE8DE] to-[#FFD2BF] text-xs font-bold text-[#E04914] sm:h-10 sm:w-10 sm:text-sm">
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
