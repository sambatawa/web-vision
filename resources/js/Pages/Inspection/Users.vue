<script>
import { ref as vueRef } from 'vue';

const cachedUsers = vueRef([]);
let hasLoadedUsers = false;
</script>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import InspectionLayout from '@/Layouts/InspectionLayout.vue';
import {
    ArrowUpDown,
    CreditCard,
    KeyRound,
    Pencil,
    Table2,
    Trash2,
    UserPlus,
    X,
} from 'lucide-vue-next';
import MetricSparkCard from '@/Components/Common/MetricSparkCard.vue';
import SearchInputPill from '@/Components/Common/SearchInputPill.vue';
import TablePagination from '@/Components/Common/TablePagination.vue';
import {
    fetchUsersList,
    createUserAccount,
    updateUserAccount,
    deleteUserAccount,
    generateUserResetCode,
} from '@/services/inspectionApi';
import { useLocale } from '@/composables/useLocale';
import { useTheme } from '@/composables/useTheme';
import { buildDonutMetrics } from '@/utils/donutHelpers';
import { registerPendingData } from '@/composables/usePageTransition';
import { showAlertModal, showConfirmModal } from '@/composables/useAlertModal';

const page = usePage();
const currentUserId = computed(() => page.props.auth?.user?.id ?? null);
const { t } = useLocale();
const { isDark } = useTheme();

const users = cachedUsers;
const isLoading = ref(!hasLoadedUsers);
const searchText = ref('');
const roleFilter = ref('ALL');
const viewMode = ref('table');
const USERS_PER_PAGE = 16;
const currentPage = ref(1);

function cycleRoleFilter() {
    const order = ['ALL', 'admin', 'operator'];
    const nextIdx = (order.indexOf(roleFilter.value) + 1) % order.length;
    roleFilter.value = order[nextIdx];
    currentPage.value = 1;
}

const showModal = ref(false);
const isEditing = ref(false);
const editingId = ref(null);
const isSubmitting = ref(false);

const form = reactive({
    name: '',
    nik: '',
    position: '',
    role: 'operator',
    password: '',
});

const stats = computed(() => {
    const total = users.value.length;
    const admins = users.value.filter((u) => u.role === 'admin').length;
    const operators = users.value.filter((u) => u.role !== 'admin').length;
    const adminPct = total > 0 ? Math.round((admins / total) * 100) : 0;
    const operatorPct = total > 0 ? 100 - adminPct : 0;
    return { total, admins, operators, adminPct, operatorPct };
});

const roleDonutMetrics = computed(() =>
    buildDonutMetrics(
        [
            {
                key: 'admin',
                label: t('users.admins'),
                count: stats.value.admins,
                sharePct: stats.value.adminPct,
                color: '#F59E0B',
            },
            {
                key: 'operator',
                label: t('users.operators'),
                count: stats.value.operators,
                sharePct: stats.value.operatorPct,
                color: '#E11D48',
            },
        ],
        {
            radius: 44,
            strokeWidth: 11,
            gapPadding: 6,
        },
    ),
);

const filteredUsers = computed(() => {
    const query = searchText.value.trim().toLowerCase();
    return users.value.filter((u) => {
        if (roleFilter.value !== 'ALL' && u.role !== roleFilter.value) {
            return false;
        }
        if (!query) return true;
        return [u.name, u.nik, u.position, u.role]
            .join(' ')
            .toLowerCase()
            .includes(query);
    });
});

const totalUserItems = computed(() => filteredUsers.value.length);
const totalUserPages = computed(() => Math.max(1, Math.ceil(totalUserItems.value / USERS_PER_PAGE)));

watch([searchText, roleFilter], () => {
    currentPage.value = 1;
});

watch(totalUserPages, (nextTotal) => {
    if (currentPage.value > nextTotal) {
        currentPage.value = nextTotal;
    }
});

const paginatedUsers = computed(() => {
    const start = (currentPage.value - 1) * USERS_PER_PAGE;
    return filteredUsers.value.slice(start, start + USERS_PER_PAGE);
});

const userPageStart = computed(() =>
    totalUserItems.value === 0 ? 0 : (currentPage.value - 1) * USERS_PER_PAGE + 1,
);

const userPageEnd = computed(() =>
    totalUserItems.value === 0 ? 0 : Math.min(currentPage.value * USERS_PER_PAGE, totalUserItems.value),
);

function goToUserPage(pageNo) {
    if (typeof pageNo !== 'number') return;
    currentPage.value = Math.min(Math.max(1, pageNo), totalUserPages.value);
}

function prevUserPage() {
    if (currentPage.value > 1) currentPage.value -= 1;
}

function nextUserPage() {
    if (currentPage.value < totalUserPages.value) currentPage.value += 1;
}

function getInitials(name) {
    const parts = String(name || '')
        .trim()
        .split(/\s+/)
        .filter(Boolean);
    if (parts.length === 0) return '?';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase();
}

function notify(message, isError = false, title = '') {
    showAlertModal({
        variant: isError ? 'error' : 'success',
        title: title || (isError ? t('alerts.userErrorTitle') : t('alerts.userSavedTitle')),
        message,
    });
}

async function loadUsers(silent = false) {
    if (!silent && !hasLoadedUsers) {
        isLoading.value = true;
    }
    try {
        const res = await fetchUsersList();
        users.value = Array.isArray(res?.users) ? res.users : [];
        hasLoadedUsers = true;
    } catch (err) {
        notify(err.message || t('users.loadError'), true);
    } finally {
        isLoading.value = false;
    }
}

async function handleGenerateResetCode(user) {
    try {
        const res = await generateUserResetCode(user.id);
        if (res?.code && navigator?.clipboard?.writeText) {
            navigator.clipboard.writeText(res.code).catch(() => {});
        }
        notify(
            t('users.resetCodeSuccessMsg', {
                name: res?.name || user.name,
                nik: res?.nik || user.nik,
                code: res?.code || '-',
                minutes: res?.expires_in_minutes ?? 15,
            }),
            false,
            t('users.resetCodeSuccessTitle')
        );
    } catch (err) {
        notify(err.message || t('users.loadError'), true);
    }
}

function openCreateModal() {
    isEditing.value = false;
    editingId.value = null;
    form.name = '';
    form.nik = '';
    form.position = 'Operator Line 1';
    form.role = 'operator';
    form.password = '';
    showModal.value = true;
}

function openEditModal(user) {
    isEditing.value = true;
    editingId.value = user.id;
    form.name = user.name;
    form.nik = user.nik || '';
    form.position = user.position || 'Operator Line';
    form.role = user.role || 'operator';
    form.password = '';
    showModal.value = true;
}

function closeModal() {
    showModal.value = false;
}

async function handleSubmit() {
    isSubmitting.value = true;
    try {
        const payload = {
            name: form.name,
            nik: form.nik,
            position: form.position,
            role: form.role,
        };
        if (form.password.trim()) {
            payload.password = form.password;
        }

        const res = isEditing.value
            ? await updateUserAccount(editingId.value, payload)
            : await createUserAccount({ ...payload, password: form.password });

        if (Array.isArray(res?.users)) {
            users.value = res.users;
        }
        const demotedSelf =
            isEditing.value &&
            editingId.value === currentUserId.value &&
            form.role !== 'admin';
        closeModal();
        if (demotedSelf) {
            router.visit('/dashboard', { replace: true });
            return;
        }
        notify(res?.message || 'Data pengguna tersimpan.');
    } catch (err) {
        notify(err.message || t('users.saveError'), true);
    } finally {
        isSubmitting.value = false;
    }
}

async function handleDelete(user) {
    const confirmed = await showConfirmModal({
        dangerConfirm: true,
        title: t('alerts.userDeleteTitle'),
        message: t('users.confirmDelete', { name: user.name, nik: user.nik }),
        details: [
            { label: t('alerts.userDeleteDetailName'), value: user.name },
            { label: t('alerts.userDeleteDetailNik'), value: user.nik },
        ],
        confirmText: t('alerts.deleteConfirmBtn'),
        cancelText: t('users.cancel'),
    });
    if (!confirmed) return;

    try {
        const res = await deleteUserAccount(user.id);
        if (Array.isArray(res?.users)) {
            users.value = res.users;
        }
        notify(res?.message || 'OK', false, t('alerts.userDeletedTitle'));
    } catch (err) {
        notify(err.message || t('users.deleteError'), true);
    }
}

if (!hasLoadedUsers) {
    registerPendingData(loadUsers(false));
}

onMounted(() => {
    if (hasLoadedUsers) {
        loadUsers(true);
    }
});
</script>

<template>
    <InspectionLayout :title="t('users.title')">
        <div
            class="custom-scrollbar flex min-h-0 min-w-0 flex-1 flex-col gap-4 overflow-x-hidden overflow-y-auto lg:gap-5 lg:pr-1"
            style="scrollbar-gutter: stable;"
        >
            <div class="shrink-0 rounded-2xl border border-[#ECEEF2] bg-white p-4 shadow-[0_2px_12px_rgba(16,24,40,0.03)] sm:p-5">
                <div>
                    <h2 class="text-sm font-bold tracking-tight text-[#111827] sm:text-base">
                        {{ t('users.rosterSummaryTitle') }}
                    </h2>
                    <p class="mt-0.5 text-[11px] text-[#8C93A0]">
                        {{ t('users.rosterSummarySubtitle') }}
                    </p>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-12 lg:items-center lg:gap-5">
                    <div class="flex flex-col justify-between lg:col-span-8">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <MetricSparkCard
                                compact
                                :label="t('users.totalUsers')"
                                :value="stats.total"
                                :unit="t('users.chartUnit')"
                                tone="gray"
                            />

                            <MetricSparkCard
                                compact
                                :label="t('users.admins')"
                                :value="stats.admins"
                                :unit="t('users.admins')"
                                :delta="`${stats.adminPct}%`"
                                delta-tone="amber"
                                tone="amber"
                            />

                            <MetricSparkCard
                                compact
                                :label="t('users.operators')"
                                :value="stats.operators"
                                :unit="t('users.operators')"
                                :delta="`${stats.operatorPct}%`"
                                delta-tone="red"
                                tone="red"
                            />
                        </div>

                        <div class="mt-4">
                            <div class="flex h-2.5 w-full overflow-hidden rounded-full bg-[#ECEEF2]">
                                <div
                                    class="h-full bg-[#F59E0B] transition-all duration-500"
                                    :style="{ width: `${stats.adminPct}%` }"
                                />
                                <div
                                    class="h-full bg-[#E11D48] transition-all duration-500"
                                    :style="{ width: `${stats.operatorPct}%` }"
                                />
                            </div>
                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#6B7280]">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="h-2 w-2 rounded-full bg-[#F59E0B]" />
                                    {{ t('users.admins') }} ({{ stats.adminPct }}%)
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="h-2 w-2 rounded-full bg-[#E11D48]" />
                                    {{ t('users.operators') }} ({{ stats.operatorPct }}%)
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col items-center gap-4 rounded-2xl bg-[#FAF7F5] p-4 dark:bg-[#FF5A1F]/[0.07] sm:flex-row sm:gap-5 lg:col-span-4">
                        <div class="relative flex h-32 w-32 shrink-0 items-center justify-center">
                            <svg class="h-full w-full -rotate-90 overflow-visible" viewBox="0 0 110 110">
                                <circle
                                    cx="55"
                                    cy="55"
                                    :r="roleDonutMetrics.radius"
                                    fill="none"
                                    :stroke="isDark ? '#262D3D' : '#EDEAE7'"
                                    :stroke-width="roleDonutMetrics.strokeWidth"
                                />
                                <circle
                                    v-for="seg in roleDonutMetrics.segments"
                                    :key="`role-donut-${seg.key}`"
                                    cx="55"
                                    cy="55"
                                    :r="roleDonutMetrics.radius"
                                    fill="none"
                                    :stroke="seg.color"
                                    :stroke-width="roleDonutMetrics.strokeWidth"
                                    stroke-linecap="round"
                                    :stroke-dasharray="`${seg.dash} ${roleDonutMetrics.circumference}`"
                                    :stroke-dashoffset="seg.offset"
                                    class="transition-all duration-500"
                                />
                            </svg>

                            <div class="absolute text-center leading-tight">
                                <p class="font-mono text-2xl font-extrabold tabular-nums tracking-tight text-[#111827]">
                                    {{ roleDonutMetrics.total }}
                                </p>
                                <p class="mt-0.5 text-[11px] font-medium text-[#8C93A0]">
                                    {{ t('users.chartUnit') }}
                                </p>
                            </div>
                        </div>

                        <div class="w-full min-w-0 flex-1 divide-y divide-[#ECEEF2]">
                            <div
                                v-for="item in roleDonutMetrics.items"
                                :key="`role-legend-${item.key}`"
                                class="flex items-center justify-between gap-2 py-2.5 first:pt-0 last:pb-0"
                            >
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span
                                        class="h-2.5 w-2.5 shrink-0 rounded-full shadow-2xs"
                                        :style="{ backgroundColor: item.color }"
                                    />
                                    <span class="truncate text-xs font-semibold text-[#111827]">
                                        {{ item.label }}
                                    </span>
                                </div>
                                <div class="flex shrink-0 items-baseline gap-1 font-mono tabular-nums">
                                    <span class="text-sm font-bold text-[#111827]">{{ item.count }}</span>
                                    <span class="text-[11px] text-[#8C93A0]">({{ item.sharePct }}%)</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <section class="flex flex-1 flex-col rounded-2xl border border-[#ECEEF2] bg-white p-4 shadow-[0_2px_14px_rgba(16,24,40,0.03)] sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold tracking-tight text-[#111827] sm:text-lg">
                            {{ t('users.heading') }}
                        </h2>
                        <p class="mt-0.5 text-xs text-[#8C93A0]">
                            {{ t('users.subtitle') }}
                        </p>
                    </div>

                    <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                        <SearchInputPill
                            id="users-search-input"
                            name="users_search"
                            v-model="searchText"
                            :aria-label="t('users.searchAria')"
                            :placeholder="t('users.searchPlaceholder')"
                            wrapper-class="relative flex-1 sm:w-64 sm:flex-none"
                        />

                        <button
                            type="button"
                            @click="openCreateModal"
                            class="inline-flex items-center gap-1.5 rounded-full bg-[#FF5A1F] px-4 py-2 text-xs font-semibold text-white shadow-[0_4px_12px_rgba(255,90,31,0.26)] transition hover:bg-[#EA4D14]"
                        >
                            <UserPlus :size="14" />
                            <span>{{ t('users.addUser') }}</span>
                        </button>
                    </div>
                </div>

                <div class="mt-3.5 flex flex-wrap items-center justify-between gap-2.5 border-y border-[#ECEEF2] py-2.5">
                    <div class="flex items-center rounded-full bg-[#F5F6F8] p-1">
                        <button
                            v-for="opt in [
                                { key: 'ALL', label: t('users.filterAll') },
                                { key: 'admin', label: t('users.filterAdmin') },
                                { key: 'operator', label: t('users.filterOperator') },
                            ]"
                            :key="opt.key"
                            type="button"
                            @click="roleFilter = opt.key"
                            :class="[
                                'rounded-full px-2.5 py-1 text-xs font-semibold transition',
                                roleFilter === opt.key
                                    ? 'bg-[#111827] text-white shadow-xs'
                                    : 'text-[#6B7280] hover:text-[#111827]',
                            ]"
                        >
                            {{ opt.label }}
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
                                    : 'text-[#6B7280] hover:text-[#111827]',
                            ]"
                        >
                            <Table2 :size="13" />
                            <span>{{ t('users.viewTable') }}</span>
                        </button>
                        <button
                            type="button"
                            @click="viewMode = 'cards'"
                            :class="[
                                'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold transition',
                                viewMode === 'cards'
                                    ? 'bg-white text-[#111827] shadow-2xs'
                                    : 'text-[#6B7280] hover:text-[#111827]',
                            ]"
                        >
                            <CreditCard :size="13" />
                            <span>{{ t('users.viewCards') }}</span>
                        </button>
                    </div>
                </div>

                <div
                    v-if="viewMode === 'table'"
                    class="mt-4 overflow-x-auto rounded-xl border border-[#ECEEF2] bg-white lg:overflow-visible"
                >
                    <table class="w-full min-w-[680px] border-collapse text-left text-sm lg:min-w-0">
                        <thead>
                            <tr class="sticky top-0 z-10 divide-x divide-[#ECEEF2] border-b border-[#ECEEF2] bg-[#F5F6F8] text-xs font-semibold text-[#6B7280]">
                                <th class="w-12 px-3.5 py-3 text-center">{{ t('users.colNo') }}</th>
                                <th class="w-36 px-4 py-3 text-center">{{ t('users.colAction') }}</th>
                                <th class="px-4 py-3 text-center">{{ t('users.nik') }}</th>
                                <th class="px-4 py-3 text-center">{{ t('users.colUser') }}</th>
                                <th class="px-4 py-3 text-center">
                                    <button
                                        type="button"
                                        @click="cycleRoleFilter"
                                        :title="t('users.colRole')"
                                        class="inline-flex items-center justify-center gap-1.5 font-semibold transition hover:text-[#111827]"
                                    >
                                        <span>{{ t('users.colRole') }}</span>
                                        <span
                                            v-if="roleFilter === 'admin'"
                                            class="rounded-md bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-amber-700"
                                        >
                                            {{ t('users.roleAdmin') }}
                                        </span>
                                        <span
                                            v-else-if="roleFilter === 'operator'"
                                            class="rounded-md bg-rose-50 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-rose-700"
                                        >
                                            {{ t('users.roleOperator') }}
                                        </span>
                                        <ArrowUpDown v-else :size="12" class="opacity-50" />
                                    </button>
                                </th>
                                <th class="px-4 py-3 text-center">{{ t('users.colPosition') }}</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-[#ECEEF2] bg-white">
                            <tr v-if="isLoading">
                                <td colspan="6" class="px-4 py-12 text-center text-xs text-[#8C93A0]">
                                    {{ t('users.loading') }}
                                </td>
                            </tr>

                            <tr
                                v-for="(user, idx) in paginatedUsers"
                                :key="user.id"
                                class="divide-x divide-[#ECEEF2] transition-colors hover:bg-[#FAFAFB]"
                            >
                                <td class="px-3 py-1 text-center font-mono text-xs font-medium tabular-nums text-[#8C93A0]">
                                    {{ (currentPage - 1) * USERS_PER_PAGE + idx + 1 }}
                                </td>

                                <td class="whitespace-nowrap px-3 py-1">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <div class="group relative inline-flex">
                                            <button
                                                type="button"
                                                @click="handleGenerateResetCode(user)"
                                                :aria-label="t('users.resetCodeTitle')"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[#E6E8EC] bg-white text-[#4B5563] transition hover:border-[#FF5A1F]/40 hover:bg-[#FFF0EA] hover:text-[#FF5A1F]"
                                            >
                                                <KeyRound :size="14" />
                                            </button>
                                            <span
                                                class="pointer-events-none absolute left-0 top-full z-30 mt-1.5 hidden whitespace-nowrap rounded-md bg-[#111827] px-2 py-1 text-[11px] font-medium text-white shadow-md group-hover:block"
                                            >
                                                {{ t('users.resetCodeTitle') }}
                                            </span>
                                        </div>

                                        <div class="group relative inline-flex">
                                            <button
                                                type="button"
                                                @click="openEditModal(user)"
                                                :aria-label="t('users.editTitle')"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[#E6E8EC] bg-white text-[#4B5563] transition hover:border-[#FF5A1F]/40 hover:bg-[#FFF0EA] hover:text-[#FF5A1F]"
                                            >
                                                <Pencil :size="14" />
                                            </button>
                                            <span
                                                class="pointer-events-none absolute left-0 top-full z-30 mt-1.5 hidden whitespace-nowrap rounded-md bg-[#111827] px-2 py-1 text-[11px] font-medium text-white shadow-md group-hover:block"
                                            >
                                                {{ t('users.editTitle') }}
                                            </span>
                                        </div>

                                        <div
                                            v-if="user.id !== currentUserId"
                                            class="group relative inline-flex"
                                        >
                                            <button
                                                type="button"
                                                @click="handleDelete(user)"
                                                :aria-label="t('users.deleteTitle')"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[#E6E8EC] bg-white text-[#4B5563] transition hover:border-[#FF5A1F]/40 hover:bg-[#FFF0EA] hover:text-[#FF5A1F]"
                                            >
                                                <Trash2 :size="14" />
                                            </button>
                                            <span
                                                class="pointer-events-none absolute left-0 top-full z-30 mt-1.5 hidden whitespace-nowrap rounded-md bg-[#111827] px-2 py-1 text-[11px] font-medium text-white shadow-md group-hover:block"
                                            >
                                                {{ t('users.deleteTitle') }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-3 py-1 text-center">
                                    <span class="inline-flex items-center rounded-md border border-[#E6E8EC] bg-[#FAFAFB] px-2 py-0.5 font-mono text-xs font-semibold tabular-nums text-[#111827]">
                                        {{ user.nik }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-3 py-1">
                                    <div class="flex items-center gap-3">
                                        <div
                                            :class="[
                                                'flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                                                user.role === 'admin'
                                                    ? 'bg-amber-50 text-amber-700'
                                                    : 'bg-rose-50 text-rose-700',
                                            ]"
                                        >
                                            {{ getInitials(user.name) }}
                                        </div>
                                        <div class="flex items-center gap-1.5 leading-tight">
                                            <p class="text-xs font-bold text-[#111827]">
                                                {{ user.name }}
                                            </p>
                                            <span
                                                v-if="user.id === currentUserId"
                                                class="rounded-md bg-[#111827] px-1.5 py-0.5 text-[10px] font-semibold text-white"
                                            >
                                                {{ t('users.you') }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-3 py-1 text-center">
                                    <span
                                        v-if="user.role === 'admin'"
                                        class="inline-flex items-center rounded-md bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700"
                                    >
                                        Admin
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center rounded-md bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700"
                                    >
                                        Operator
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-3 py-1 text-xs font-medium text-[#4B5563]">
                                    {{ user.position }}
                                </td>
                            </tr>

                            <tr v-if="!isLoading && filteredUsers.length === 0">
                                <td colspan="6" class="px-4 py-12 text-center text-xs text-[#8C93A0]">
                                    {{ t('users.empty') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="mt-4">
                    <div
                        v-if="isLoading"
                        class="rounded-xl border border-[#ECEEF2] bg-[#FAFAFB] px-4 py-12 text-center text-xs text-[#8C93A0]"
                    >
                        {{ t('users.loading') }}
                    </div>

                    <div
                        v-else-if="paginatedUsers.length > 0"
                        class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <article
                            v-for="user in paginatedUsers"
                            :key="`card-${user.id}`"
                            class="group relative flex min-h-[196px] flex-col justify-between rounded-2xl border border-[#E2E5E9] bg-[#F4F5F3] p-5 shadow-[0_2px_10px_rgba(16,24,40,0.04)] transition-shadow duration-200 hover:shadow-[0_10px_24px_rgba(16,24,40,0.1)] dark:border-[#2A3244] dark:bg-[#1A1F29] dark:hover:shadow-[0_12px_28px_rgba(0,0,0,0.45)]"
                        >
                            <div class="pointer-events-none absolute inset-0 overflow-hidden rounded-2xl">
                                <span
                                    :class="[
                                        'absolute -bottom-4 -left-4 h-10 w-10 rotate-45',
                                        user.role === 'admin' ? 'bg-[#F59E0B]' : 'bg-[#E11D48]',
                                    ]"
                                />
                            </div>

                            <div class="relative z-10 flex items-start justify-between gap-3">
                                <div class="flex items-center gap-2.5">
                                    <div
                                        :class="[
                                            'flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                                            user.role === 'admin'
                                                ? 'bg-amber-50 text-amber-700'
                                                : 'bg-rose-50 text-rose-700',
                                        ]"
                                    >
                                        {{ getInitials(user.name) }}
                                    </div>
                                    <div class="flex flex-col gap-1">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#111827]/25" />
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#111827]/45" />
                                        <span
                                            :class="[
                                                'h-1.5 w-1.5 rounded-full',
                                                user.role === 'admin' ? 'bg-[#F59E0B]' : 'bg-[#E11D48]',
                                            ]"
                                        />
                                    </div>
                                </div>

                                <div class="text-right font-mono leading-tight">
                                    <p class="text-xs font-bold tracking-wider text-[#111827]">
                                        {{ user.nik }}
                                    </p>
                                    <p
                                        :class="[
                                            'mt-0.5 text-[11px] font-semibold',
                                            user.role === 'admin' ? 'text-amber-700' : 'text-rose-700',
                                        ]"
                                    >
                                        {{ user.role === 'admin' ? 'Admin' : 'Operator' }}
                                    </p>
                                </div>
                            </div>

                            <div class="relative z-10 my-4 text-right">
                                <div class="inline-flex max-w-full items-center justify-end gap-1.5">
                                    <span
                                        v-if="user.id === currentUserId"
                                        class="shrink-0 rounded-full bg-[#111827] px-2 py-0.5 text-[9px] font-bold text-white"
                                    >
                                        {{ t('users.you') }}
                                    </span>
                                    <h3 class="truncate text-base font-extrabold tracking-tight text-[#111827]">
                                        {{ user.name }}
                                    </h3>
                                </div>
                                <p class="mt-1 truncate font-mono text-xs font-medium text-[#4B5563]">
                                    <span :class="user.role === 'admin' ? 'font-bold text-[#F59E0B]' : 'font-bold text-[#E11D48]'">[</span>
                                    <span class="px-1">{{ user.position }}</span>
                                    <span :class="user.role === 'admin' ? 'font-bold text-[#F59E0B]' : 'font-bold text-[#E11D48]'">]</span>
                                </p>
                            </div>

                            <div class="relative z-10 flex items-end justify-between gap-2 border-t border-[#E2E5E9]/80 pt-3 dark:border-[#2A3244]">
                                <div class="pl-2 leading-tight">
                                    <p class="iv-wordmark text-[11px] font-extrabold tracking-widest text-[#FF5A1F]">
                                        VISION QC
                                    </p>
                                    <p class="font-mono text-[9px] font-semibold tracking-wider text-[#8C93A0]">
                                        {{ t('users.employeeIdBadge') }}
                                    </p>
                                </div>

                                <div class="flex items-center gap-1.5">
                                    <div class="group/btn relative inline-flex">
                                        <button
                                            type="button"
                                            @click="handleGenerateResetCode(user)"
                                            :aria-label="t('users.resetCodeTitle')"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-[#E2E5E9] bg-white text-[#4B5563] transition hover:border-[#FF5A1F]/40 hover:bg-[#FFF0EA] hover:text-[#FF5A1F]"
                                        >
                                            <KeyRound :size="13" />
                                        </button>
                                        <span class="pointer-events-none absolute right-0 top-full z-30 mt-1.5 whitespace-nowrap rounded-md bg-[#111827] px-2 py-1 text-[11px] font-medium text-white opacity-0 shadow-md transition-opacity duration-150 group-hover/btn:opacity-100">
                                            {{ t('users.resetCodeTitle') }}
                                        </span>
                                    </div>

                                    <div class="group/btn relative inline-flex">
                                        <button
                                            type="button"
                                            @click="openEditModal(user)"
                                            :aria-label="t('users.editTitle')"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-[#E2E5E9] bg-white text-[#4B5563] transition hover:border-[#FF5A1F]/40 hover:bg-[#FFF0EA] hover:text-[#FF5A1F]"
                                        >
                                            <Pencil :size="13" />
                                        </button>
                                        <span class="pointer-events-none absolute right-0 top-full z-30 mt-1.5 whitespace-nowrap rounded-md bg-[#111827] px-2 py-1 text-[11px] font-medium text-white opacity-0 shadow-md transition-opacity duration-150 group-hover/btn:opacity-100">
                                            {{ t('users.editTitle') }}
                                        </span>
                                    </div>

                                    <div
                                        v-if="user.id !== currentUserId"
                                        class="group/btn relative inline-flex"
                                    >
                                        <button
                                            type="button"
                                            @click="handleDelete(user)"
                                            :aria-label="t('users.deleteTitle')"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-[#E2E5E9] bg-white text-[#4B5563] transition hover:border-[#FF5A1F]/40 hover:bg-[#FFF0EA] hover:text-[#FF5A1F]"
                                        >
                                            <Trash2 :size="13" />
                                        </button>
                                        <span class="pointer-events-none absolute right-0 top-full z-30 mt-1.5 whitespace-nowrap rounded-md bg-[#111827] px-2 py-1 text-[11px] font-medium text-white opacity-0 shadow-md transition-opacity duration-150 group-hover/btn:opacity-100">
                                            {{ t('users.deleteTitle') }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>

                    <div
                        v-else
                        class="rounded-xl border border-[#ECEEF2] bg-[#FAFAFB] px-4 py-12 text-center text-xs text-[#8C93A0]"
                    >
                        {{ t('users.empty') }}
                    </div>
                </div>

                <TablePagination
                    v-if="!isLoading && totalUserItems > 0"
                    :current-page="currentPage"
                    :total-pages="totalUserPages"
                    :total-items="totalUserItems"
                    :page-start="userPageStart"
                    :page-end="userPageEnd"
                    @go="goToUserPage"
                    @prev="prevUserPage"
                    @next="nextUserPage"
                />
            </section>

            <Transition name="iv-modal">
                <div
                    v-if="showModal"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-3 backdrop-blur-sm sm:p-4"
                    @click.self="closeModal"
                >
                    <div class="iv-modal-panel relative w-full max-w-lg rounded-2xl border border-[#ECEEF2] bg-white p-5 shadow-2xl dark:bg-[#161A22] sm:p-6">
                        <div class="flex items-center justify-between gap-3 border-b border-[#ECEEF2] pb-3.5 dark:border-[#242B38]">
                            <div>
                                <h3 class="text-lg font-bold text-[#111827]">
                                    {{ isEditing ? t('users.modalEditTitle') : t('users.modalCreateTitle') }}
                                </h3>
                                <p class="mt-0.5 text-xs text-[#8C93A0]">
                                    {{ t('users.modalSubtitle') }}
                                </p>
                            </div>
                            <button
                                type="button"
                                @click="closeModal"
                                :aria-label="t('users.closeModalAria')"
                                class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#F5F6F8] text-[#4B5563] transition hover:bg-[#ECEEF2]"
                            >
                                <X :size="15" />
                            </button>
                        </div>

                        <form @submit.prevent="handleSubmit" class="mt-4 space-y-3.5">
                            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                                <div>
                                    <label for="user-name-input" class="mb-1 block text-xs font-semibold text-[#6B7280]">
                                        {{ t('users.fullName') }}
                                    </label>
                                    <input
                                        id="user-name-input"
                                        name="name"
                                        v-model="form.name"
                                        type="text"
                                        required
                                        :placeholder="t('users.fullNamePlaceholder')"
                                        class="w-full rounded-xl border border-[#E6E8EC] bg-[#FAFAFB] px-3.5 py-2.5 text-xs font-medium text-[#111827] outline-none transition focus:border-[#FF5A1F] focus:bg-white"
                                    />
                                </div>

                                <div>
                                    <label for="user-nik-input" class="mb-1 block text-xs font-semibold text-[#6B7280]">
                                        {{ t('users.nik') }}
                                    </label>
                                    <input
                                        id="user-nik-input"
                                        name="nik"
                                        v-model="form.nik"
                                        type="text"
                                        required
                                        :placeholder="t('users.nikPlaceholder')"
                                        class="w-full rounded-xl border border-[#E6E8EC] bg-[#FAFAFB] px-3.5 py-2.5 font-mono text-xs font-medium text-[#111827] outline-none transition focus:border-[#FF5A1F] focus:bg-white"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                                <div>
                                    <label for="user-position-input" class="mb-1 block text-xs font-semibold text-[#6B7280]">
                                        {{ t('users.position') }}
                                    </label>
                                    <input
                                        id="user-position-input"
                                        name="position"
                                        v-model="form.position"
                                        type="text"
                                        required
                                        :placeholder="t('users.positionPlaceholder')"
                                        class="w-full rounded-xl border border-[#E6E8EC] bg-[#FAFAFB] px-3.5 py-2.5 text-xs font-medium text-[#111827] outline-none transition focus:border-[#FF5A1F] focus:bg-white"
                                    />
                                </div>

                                <div>
                                    <label for="user-role-select" class="mb-1 block text-xs font-semibold text-[#6B7280]">
                                        {{ t('users.role') }}
                                    </label>
                                    <select
                                        id="user-role-select"
                                        name="role"
                                        v-model="form.role"
                                        class="w-full rounded-xl border border-[#E6E8EC] bg-[#FAFAFB] px-3.5 py-2.5 text-xs font-medium text-[#111827] outline-none transition focus:border-[#FF5A1F] focus:bg-white"
                                    >
                                        <option value="operator">{{ t('users.roleOperator') }}</option>
                                        <option value="admin">{{ t('users.roleAdmin') }}</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label for="user-password-input" class="mb-1 block text-xs font-semibold text-[#6B7280]">
                                    {{ isEditing ? t('users.passwordOptional') : t('users.password') }}
                                </label>
                                <input
                                    id="user-password-input"
                                    name="password"
                                    v-model="form.password"
                                    type="password"
                                    :required="!isEditing"
                                    autocomplete="new-password"
                                    :placeholder="isEditing ? t('users.passwordOptionalPlaceholder') : t('users.passwordPlaceholder')"
                                    class="w-full rounded-xl border border-[#E6E8EC] bg-[#FAFAFB] px-3.5 py-2.5 text-xs font-medium text-[#111827] outline-none transition focus:border-[#FF5A1F] focus:bg-white"
                                />
                            </div>

                            <div class="flex items-center justify-end gap-2 border-t border-[#ECEEF2] pt-4 dark:border-[#242B38]">
                                <button
                                    type="button"
                                    @click="closeModal"
                                    class="rounded-xl border border-[#E6E8EC] bg-white px-4 py-2 text-xs font-semibold text-[#4B5563] transition hover:bg-[#F5F6F8]"
                                >
                                    {{ t('users.cancel') }}
                                </button>
                                <button
                                    type="submit"
                                    :disabled="isSubmitting"
                                    class="rounded-xl bg-[#FF5A1F] px-5 py-2 text-xs font-semibold text-white shadow-[0_6px_16px_rgba(255,90,31,0.28)] transition hover:bg-[#EA4D14] disabled:opacity-60"
                                >
                                    {{ isSubmitting ? t('users.saving') : isEditing ? t('users.saveChanges') : t('users.createAccount') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </Transition>
        </div>
    </InspectionLayout>
</template>
