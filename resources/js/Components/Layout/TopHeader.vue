<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import {
    Bell,
    HardDrive,
    AlertTriangle,
    CheckCircle2,
    Sun,
    Moon,
} from 'lucide-vue-next';
import { useInspectionData } from '../../composables/useInspectionData';
import { useNavigation } from '../../composables/useNavigation';
import { useTheme } from '../../composables/useTheme';
import { useLocale } from '../../composables/useLocale';
import LocaleSwitcher from '../Common/LocaleSwitcher.vue';

const {
    operatorName,
    operatorRole,
    operatorInitials,
    storageStatus,
    notifyStorageLow,
    notifications,
    lastScanNotice,
    selectCapture,
} = useInspectionData();

const { currentNavMeta, navigateTo } = useNavigation();
const { isDark, toggleTheme } = useTheme();
const { t } = useLocale();

const showNotifMenu = ref(false);
const notifContainerRef = ref(null);

function handleNotificationClick(item) {
    if (item.cartonId) {
        selectCapture(item.cartonId);
    }
    if (item.targetNav) {
        navigateTo(item.targetNav);
    }
    showNotifMenu.value = false;
}

function handleClickOutside(event) {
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
            <span class="block truncate text-sm font-medium tracking-tight text-[#9CA3AF] sm:text-2xl sm:font-normal">
                {{ currentNavMeta.subtitle }}
            </span>
        </div>

        <div class="flex shrink-0 items-center gap-2 sm:gap-3.5">
            <Transition name="iv-tab" mode="out-in">
                <button
                    v-if="lastScanNotice"
                    key="notice"
                    @click="navigateTo('home')"
                    class="hidden max-w-xs truncate rounded-full bg-[#FFF0EA] px-3.5 py-1.5 text-xs font-semibold text-[#FF5A1F] xl:inline-flex"
                >
                    {{ lastScanNotice }}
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
                        {{
                            t('header.storageWarn', {
                                percent: storageStatus.percent,
                                freeGb: storageStatus.freeGb,
                            })
                        }}
                    </span>
                </button>
            </Transition>

            <LocaleSwitcher mobile-class="shadow-xs" />

            <button
                type="button"
                @click="toggleTheme"
                :title="isDark ? t('header.switchToLight') : t('header.switchToDark')"
                :aria-label="isDark ? t('header.switchToLight') : t('header.switchToDark')"
                class="flex h-9 w-9 items-center justify-center rounded-full border border-[#ECEEF2] bg-white text-[#4B5563] transition hover:bg-[#F5F6F8] hover:text-[#111827] dark:border-[#262D3D] dark:bg-[#1E2430] dark:text-[#FBBF24] dark:hover:bg-[#252C3B] sm:h-10 sm:w-10"
            >
                <Sun v-if="isDark" :size="17" :stroke-width="1.9" />
                <Moon v-else :size="17" :stroke-width="1.9" />
            </button>

            <div ref="notifContainerRef" class="relative">
                <button
                    @click="showNotifMenu = !showNotifMenu"
                    :aria-label="t('header.notifications')"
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
                            <p class="text-sm font-semibold text-[#111827]">
                                {{ t('header.systemNotifications') }}
                            </p>
                            <button
                                @click="
                                    navigateTo('settings');
                                    showNotifMenu = false;
                                "
                                class="text-xs font-semibold text-[#FF5A1F] hover:underline"
                            >
                                {{ t('header.configure') }}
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
                                    {{ t('header.noNotifications') }}
                                </p>
                            </div>
                        </div>
                    </div>
                </Transition>
            </div>

            <button
                @click="navigateTo('settings')"
                :aria-label="t('header.profileSettings')"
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
