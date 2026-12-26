<script setup>
import { ref, reactive, computed, watch, onMounted, onUnmounted } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { initTheme } from '@/composables/useTheme';
import { initLocale, useLocale } from '@/composables/useLocale';
import { hydrateInspectionState, stopRealtimeSync } from '@/composables/useInspectionData';
import { skipNextPageLoading } from '@/composables/usePageTransition';
import { showAlertModal } from '@/composables/useAlertModal';
import { ArrowLeft, Eye, EyeOff } from 'lucide-vue-next';
import CapsuleLoadingBar from '@/Components/Common/CapsuleLoadingBar.vue';
import DiagonalWaveBackdrop from '@/Components/Common/DiagonalWaveBackdrop.vue';
import LocaleSwitcher from '@/Components/Common/LocaleSwitcher.vue';
import AlertModal from '@/Components/Modals/AlertModal.vue';

const props = defineProps({
    status: {
        type: String,
        default: '',
    },
    initialMode: {
        type: String,
        default: 'login',
    },
});

initTheme();
initLocale();
const { t } = useLocale();
stopRealtimeSync();

const nik = ref('');
const password = ref('');
const remember = ref(false);
const showPassword = ref(false);
const processing = ref(false);
const errorState = ref({ nikKey: '', nikRaw: '', passwordRaw: '' });

const nikErrorText = computed(() => {
    if (errorState.value.nikKey) return t(errorState.value.nikKey);
    return errorState.value.nikRaw;
});

const passwordErrorText = computed(() => errorState.value.passwordRaw);

const isTransitioning = ref(false);
const loadProgress = ref(0);
const isSlowNetwork = ref(false);

const CP_NIK_STORAGE_KEY = 'iv-change-password-nik';

const activeMode = ref(props.initialMode === 'change-password' ? 'change-password' : 'login');

watch(
    () => props.initialMode,
    (nextMode) => {
        if (nextMode === 'change-password') {
            const storedNik =
                cpForm.nik.trim() ||
                nik.value.trim() ||
                (typeof window !== 'undefined' ? (sessionStorage.getItem(CP_NIK_STORAGE_KEY) || '').trim() : '');
            if (!storedNik) {
                activeMode.value = 'login';
                errorState.value = { nikKey: 'login.nikRequiredForChangePassword', nikRaw: '', passwordRaw: '' };
                const loginUrl =
                    typeof window !== 'undefined' && typeof window.route === 'function'
                        ? window.route('login')
                        : '/login';
                if (typeof window !== 'undefined' && window.location.pathname !== '/login') {
                    router.visit(loginUrl, {
                        replace: true,
                        preserveState: true,
                        preserveScroll: true,
                    });
                }
                return;
            }
            cpForm.nik = storedNik;
            activeMode.value = 'change-password';
            return;
        }
        activeMode.value = 'login';
    }
);

onMounted(() => {
    if (activeMode.value === 'change-password') {
        const storedNik =
            cpForm.nik.trim() ||
            nik.value.trim() ||
            (typeof window !== 'undefined' ? (sessionStorage.getItem(CP_NIK_STORAGE_KEY) || '').trim() : '');
        if (!storedNik) {
            activeMode.value = 'login';
            errorState.value = { nikKey: 'login.nikRequiredForChangePassword', nikRaw: '', passwordRaw: '' };
            const loginUrl =
                typeof window !== 'undefined' && typeof window.route === 'function'
                    ? window.route('login')
                    : '/login';
            if (typeof window !== 'undefined' && window.location.pathname !== '/login') {
                router.visit(loginUrl, {
                    replace: true,
                    preserveState: true,
                    preserveScroll: true,
                });
            }
        } else {
            cpForm.nik = storedNik;
        }
    }
});
const cpProcessing = ref(false);
const showNewPassword = ref(false);
const showConfirmPassword = ref(false);
const cpForm = reactive({
    nik: '',
    reset_code: '',
    new_password: '',
    new_password_confirmation: '',
});
const cpErrors = reactive({
    nik: '',
    reset_code: '',
    new_password: '',
});

function openChangePasswordMode() {
    const trimmedNik = nik.value.trim();
    if (!trimmedNik) {
        errorState.value = { nikKey: 'login.nikRequiredForChangePassword', nikRaw: '', passwordRaw: '' };
        if (typeof document !== 'undefined') {
            document.getElementById('login-nik')?.focus();
        }
        return;
    }

    errorState.value = { nikKey: '', nikRaw: '', passwordRaw: '' };
    cpForm.nik = trimmedNik;
    if (typeof window !== 'undefined') {
        sessionStorage.setItem(CP_NIK_STORAGE_KEY, trimmedNik);
    }
    cpForm.reset_code = '';
    cpForm.new_password = '';
    cpForm.new_password_confirmation = '';
    cpErrors.nik = '';
    cpErrors.reset_code = '';
    cpErrors.new_password = '';
    showNewPassword.value = false;
    showConfirmPassword.value = false;
    activeMode.value = 'change-password';

    const passwordUrl =
        typeof window !== 'undefined' && typeof window.route === 'function'
            ? window.route('password.change')
            : '/password';

    if (typeof window !== 'undefined' && window.location.pathname !== '/password') {
        router.visit(passwordUrl, {
            preserveState: true,
            preserveScroll: true,
        });
    }
}

function backToLoginMode() {
    if (cpForm.nik.trim()) {
        nik.value = cpForm.nik.trim();
    }
    if (typeof window !== 'undefined') {
        sessionStorage.removeItem(CP_NIK_STORAGE_KEY);
    }
    password.value = '';
    errorState.value = { nikKey: '', nikRaw: '', passwordRaw: '' };
    activeMode.value = 'login';

    const loginUrl =
        typeof window !== 'undefined' && typeof window.route === 'function'
            ? window.route('login')
            : '/login';

    if (typeof window !== 'undefined' && window.location.pathname !== '/login') {
        router.visit(loginUrl, {
            preserveState: true,
            preserveScroll: true,
        });
    }
}

async function submitChangePassword() {
    if (cpProcessing.value) return;

    cpErrors.nik = '';
    cpErrors.reset_code = '';
    cpErrors.new_password = '';

    if (!/^\d{6}$/.test(cpForm.reset_code.trim())) {
        cpErrors.reset_code = t('login.resetCodeInvalid');
        return;
    }

    if (cpForm.new_password.length < 8 || !/[a-zA-Z]/.test(cpForm.new_password) || !/\d/.test(cpForm.new_password)) {
        cpErrors.new_password = t('login.changePasswordTooShort');
        return;
    }
    if (cpForm.new_password !== cpForm.new_password_confirmation) {
        cpErrors.new_password = t('login.changePasswordMismatch');
        return;
    }

    cpProcessing.value = true;

    try {
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
        const changeUrl =
            typeof window !== 'undefined' && typeof window.route === 'function'
                ? window.route('login.password.change')
                : '/password';

        const response = await fetch(changeUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                nik: cpForm.nik.trim(),
                reset_code: cpForm.reset_code.trim(),
                new_password: cpForm.new_password,
                new_password_confirmation: cpForm.new_password_confirmation,
            }),
        });

        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            if (response.status === 422 && data?.errors) {
                cpErrors.nik = Array.isArray(data.errors.nik) ? String(data.errors.nik[0] || '') : '';
                cpErrors.reset_code = Array.isArray(data.errors.reset_code)
                    ? String(data.errors.reset_code[0] || '')
                    : '';
                cpErrors.new_password = Array.isArray(data.errors.new_password)
                    ? String(data.errors.new_password[0] || '')
                    : '';
            } else {
                showAlertModal({
                    variant: 'error',
                    title: t('login.changePasswordErrorTitle'),
                    message: data?.message || t('login.networkError'),
                });
            }
            return;
        }

        const savedNik = cpForm.nik.trim();
        backToLoginMode();
        if (savedNik) {
            nik.value = savedNik;
        }

        showAlertModal({
            variant: 'success',
            title: t('login.changePasswordSuccessTitle'),
            message: t('login.changePasswordSuccessMsg'),
        });
    } catch {
        showAlertModal({
            variant: 'error',
            title: t('login.changePasswordErrorTitle'),
            message: t('login.networkError'),
        });
    } finally {
        cpProcessing.value = false;
    }
}

let progressTimer = null;
let slowTimer = null;
let navTimer = null;

function clearTimers(resetOverlay = false) {
    if (progressTimer) clearInterval(progressTimer);
    if (slowTimer) clearTimeout(slowTimer);
    if (navTimer) clearTimeout(navTimer);
    progressTimer = slowTimer = navTimer = null;
    if (resetOverlay) {
        isTransitioning.value = false;
        loadProgress.value = 0;
        isSlowNetwork.value = false;
    }
}

function startLoadingAnimation() {
    clearTimers();
    isTransitioning.value = true;
    loadProgress.value = 12;
    isSlowNetwork.value = false;

    progressTimer = setInterval(() => {
        if (loadProgress.value < 88) {
            const step = loadProgress.value < 55 ? 6 : 2.5;
            loadProgress.value = Math.min(88, Number((loadProgress.value + step).toFixed(1)));
        }
    }, 110);

    slowTimer = setTimeout(() => {
        isSlowNetwork.value = true;
    }, 3200);
}

async function submit() {
    if (processing.value || isTransitioning.value) return;

    processing.value = true;
    errorState.value = { nikKey: '', nikRaw: '', passwordRaw: '' };
    const startedAt = Date.now();
    startLoadingAnimation();

    try {
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
        const loginUrl =
            typeof window !== 'undefined' && typeof window.route === 'function'
                ? window.route('login')
                : '/login';

        const response = await fetch(loginUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                nik: nik.value.trim(),
                password: password.value,
                remember: remember.value,
            }),
        });

        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            clearTimers(true);
            if (response.status === 422 && data?.errors) {
                const rawNik = Array.isArray(data.errors.nik) ? String(data.errors.nik[0] || '') : '';
                const rawPass = Array.isArray(data.errors.password) ? String(data.errors.password[0] || '') : '';
                const isCredentialErr =
                    rawNik.toLowerCase().includes('nik') ||
                    rawNik.toLowerCase().includes('credential') ||
                    rawNik.toLowerCase().includes('sesuai') ||
                    rawNik.toLowerCase().includes('match');
                errorState.value = {
                    nikKey: isCredentialErr || (!rawNik && !rawPass) ? 'login.invalidCredentials' : '',
                    nikRaw: isCredentialErr ? '' : rawNik,
                    passwordRaw: rawPass,
                };
            } else {
                errorState.value = {
                    nikKey: 'login.invalidCredentials',
                    nikRaw: '',
                    passwordRaw: '',
                };
            }
            password.value = '';
            processing.value = false;
            return;
        }

        if (data?.csrf_token && csrfMeta) {
            csrfMeta.setAttribute('content', data.csrf_token);
        }

        const preloadReq = hydrateInspectionState();
        const remainingMs = Math.max(0, 750 - (Date.now() - startedAt));
        await Promise.allSettled([
            preloadReq,
            new Promise((resolve) => {
                navTimer = setTimeout(resolve, remainingMs);
            }),
        ]);

        loadProgress.value = 100;
        skipNextPageLoading();

        router.visit(data?.redirect || '/dashboard', {
            replace: true,
            onFinish: () => {
                clearTimers();
            },
        });
    } catch {
        clearTimers(true);
        errorState.value = { nikKey: 'login.networkError', nikRaw: '', passwordRaw: '' };
        processing.value = false;
    }
}

onUnmounted(() => {
    clearTimers();
});
</script>

<template>
    <Head :title="activeMode === 'change-password' ? t('login.changePasswordTitle') : t('login.title')" />

    <div class="relative flex min-h-[100dvh] w-full overflow-hidden bg-white dark:bg-[#161A22]">
        <LocaleSwitcher
            mobile-class="absolute right-4 top-4 z-30 shadow-md"
            desktop-class="absolute right-4 top-4 z-30 border-white/60 bg-white/70 shadow-md backdrop-blur-md dark:border-white/10 dark:bg-[#161A22]/75 sm:right-6 sm:top-6 lg:left-6 lg:right-auto lg:border-[#ECEEF2] lg:bg-[#F5F6F8] lg:shadow-none lg:backdrop-blur-none lg:dark:border-[#242B38] lg:dark:bg-[#1E2430]"
        />
        <img
            src="/images/login-hero.jpg"
            alt="Inspection Vision"
            :class="[
                'absolute inset-0 h-full w-full object-cover object-center transition-all duration-[900ms] ease-out lg:left-[42%] lg:w-[58%]',
                isTransitioning ? 'scale-105 opacity-20' : 'scale-100 opacity-100',
            ]"
        />
        <div
            :class="[
                'pointer-events-none absolute inset-0 bg-gradient-to-l from-black/10 via-transparent to-black/15 transition-opacity duration-700 lg:left-[42%] lg:w-[58%]',
                isTransitioning ? 'opacity-0' : 'opacity-100',
            ]"
            aria-hidden="true"
        />

        <DiagonalWaveBackdrop
            id-prefix="login-wave"
            :active="isTransitioning"
            :progress="loadProgress"
        />

        <div
            class="relative z-20 flex w-full flex-col items-center justify-center gap-3.5 p-6 sm:p-8 lg:static lg:w-[44%] lg:px-14 lg:py-12"
        >
            <div
                class="flex w-full max-w-[330px] items-center justify-center gap-2.5 rounded-[22px] border border-white/60 bg-white/50 px-4 py-2.5 shadow-[0_12px_32px_rgba(16,24,40,0.12)] backdrop-blur-md dark:border-white/10 dark:bg-[#161A22]/55 lg:absolute lg:right-6 lg:top-6 lg:z-30 lg:w-auto lg:max-w-none lg:justify-start lg:rounded-2xl lg:bg-white/75 lg:px-3.5 lg:py-2 lg:shadow-md lg:dark:bg-[#161A22]/75"
            >
                <div class="flex shrink-0 select-none flex-col items-center justify-center">
                    <span class="flex items-baseline text-[20px] font-extrabold leading-none tracking-[-0.04em]">
                        <span class="text-[#111827] dark:text-[#FFFDF5]">I</span>
                        <span class="bg-gradient-to-br from-[#F59E0B] via-[#FF6A1F] to-[#FF5A1F] bg-clip-text text-transparent">
                            V
                        </span>
                    </span>
                    <span class="mt-0.5 h-[2.5px] w-5 rounded-full bg-gradient-to-r from-[#FDE047] via-[#F59E0B] to-[#FF5A1F]" />
                </div>

                <p class="truncate text-xs font-semibold text-[#111827] dark:text-[#F3F4F6]">
                    Inspection Vision - <span class="font-medium text-[#6B7280] dark:text-[#9CA3AF]">Sinar Meadow</span>
                </p>
            </div>

            <Transition name="iv-tab" mode="out-in">
                <div
                    v-if="!isTransitioning && activeMode === 'login'"
                    key="login-form"
                    class="w-full max-w-[330px] rounded-[28px] border border-white/60 bg-white/50 p-6 shadow-[0_20px_50px_rgba(16,24,40,0.16)] backdrop-blur-md dark:border-white/10 dark:bg-[#161A22]/55 lg:max-w-[360px] lg:rounded-none lg:border-0 lg:bg-transparent lg:p-0 lg:shadow-none lg:backdrop-blur-none lg:dark:bg-transparent"
                >
                    <div class="text-center">
                        <h1 class="text-2xl font-bold tracking-tight text-[#111827] dark:text-[#F3F4F6]">
                            {{ t('login.heading') }}
                        </h1>
                    </div>

                    <div
                        v-if="status"
                        class="mt-4 rounded-2xl bg-emerald-50 px-3.5 py-2.5 text-center text-xs font-medium text-emerald-700"
                    >
                        {{ status }}
                    </div>

                    <form @submit.prevent="submit" class="mt-5 space-y-4">
                        <div>
                            <label
                                for="login-nik"
                                class="mb-1.5 ml-3 block text-[11px] font-medium text-[#4B5563] dark:text-[#CBD5E1]"
                            >
                                {{ t('login.nik') }}
                            </label>
                            <input
                                id="login-nik"
                                name="nik"
                                v-model="nik"
                                type="text"
                                required
                                autofocus
                                autocomplete="username"
                                :placeholder="t('login.nikPlaceholder')"
                                class="w-full rounded-full border border-[#CBD5E1]/90 bg-white/70 px-4 py-2.5 text-sm text-[#111827] placeholder:text-[#6B7280] outline-none transition focus:border-[#FF5A1F] focus:bg-white/95 focus:ring-2 focus:ring-[#FF5A1F]/15 dark:border-[#2E374B] dark:bg-[#1A1F29]/70 dark:text-[#F3F4F6] dark:placeholder:text-[#9CA3AF]"
                            />
                            <p v-if="nikErrorText" class="mt-1.5 ml-3 text-xs font-medium text-[#FF5A1F]">
                                {{ nikErrorText }}
                            </p>
                        </div>

                        <div>
                            <label
                                for="login-password"
                                class="mb-1.5 ml-3 block text-[11px] font-medium text-[#4B5563] dark:text-[#CBD5E1]"
                            >
                                {{ t('login.password') }}
                            </label>
                            <div class="relative">
                                <input
                                    id="login-password"
                                    name="password"
                                    v-model="password"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    autocomplete="current-password"
                                    :placeholder="t('login.passwordPlaceholder')"
                                    class="w-full rounded-full border border-[#CBD5E1]/90 bg-white/70 py-2.5 pl-4 pr-11 text-sm text-[#111827] placeholder:text-[#6B7280] outline-none transition focus:border-[#FF5A1F] focus:bg-white/95 focus:ring-2 focus:ring-[#FF5A1F]/15 dark:border-[#2E374B] dark:bg-[#1A1F29]/70 dark:text-[#F3F4F6] dark:placeholder:text-[#9CA3AF]"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    :aria-label="showPassword ? t('login.hidePassword') : t('login.showPassword')"
                                    class="absolute right-3 top-1/2 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-full text-[#4B5563] transition hover:text-[#111827] dark:text-[#9CA3AF] dark:hover:text-white"
                                >
                                    <EyeOff v-if="showPassword" :size="15" />
                                    <Eye v-else :size="15" />
                                </button>
                            </div>
                            <p v-if="passwordErrorText" class="mt-1.5 ml-3 text-xs font-medium text-[#FF5A1F]">
                                {{ passwordErrorText }}
                            </p>
                        </div>

                        <div class="flex items-center justify-between gap-2 px-1">
                            <label for="login-remember" class="flex cursor-pointer items-center gap-2">
                                <input
                                    id="login-remember"
                                    name="remember"
                                    v-model="remember"
                                    type="checkbox"
                                    class="h-3.5 w-3.5 rounded border-[#CBD5E1] accent-[#FF5A1F]"
                                />
                                <span class="text-xs font-medium text-[#4B5563] dark:text-[#CBD5E1]">
                                    {{ t('login.remember') }}
                                </span>
                            </label>

                            <button
                                type="button"
                                @click="openChangePasswordMode"
                                class="text-xs font-semibold text-[#FF5A1F] transition hover:text-[#EA4D14] hover:underline"
                            >
                                {{ t('login.changePasswordLink') }}
                            </button>
                        </div>

                        <button
                            type="submit"
                            :disabled="processing"
                            class="mt-1 w-full rounded-full bg-[#FF5A1F] px-5 py-2.5 text-sm font-semibold text-white shadow-[0_8px_20px_rgba(255,90,31,0.3)] transition hover:bg-[#EA4D14] disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {{ t('login.submit') }}
                        </button>
                    </form>
                </div>

                <div
                    v-else-if="!isTransitioning && activeMode === 'change-password'"
                    key="change-password-form"
                    class="w-full max-w-[330px] rounded-[28px] border border-white/60 bg-white/50 p-6 shadow-[0_20px_50px_rgba(16,24,40,0.16)] backdrop-blur-md dark:border-white/10 dark:bg-[#161A22]/55 lg:max-w-[360px] lg:rounded-none lg:border-0 lg:bg-transparent lg:p-0 lg:shadow-none lg:backdrop-blur-none lg:dark:bg-transparent"
                >
                    <div class="text-center">
                        <h1 class="text-2xl font-bold tracking-tight text-[#111827] dark:text-[#F3F4F6]">
                            {{ t('login.changePasswordHeading') }}
                        </h1>
                    </div>

                    <form @submit.prevent="submitChangePassword" class="mt-5 space-y-3.5">
                        <div>
                            <label
                                for="cp-nik"
                                class="mb-1.5 ml-3 block text-[11px] font-medium text-[#4B5563] dark:text-[#CBD5E1]"
                            >
                                {{ t('login.nik') }}
                            </label>
                            <input
                                id="cp-nik"
                                name="cp_nik"
                                :value="cpForm.nik"
                                type="text"
                                readonly
                                disabled
                                tabindex="-1"
                                autocomplete="off"
                                :placeholder="t('login.nikPlaceholder')"
                                class="w-full cursor-not-allowed select-none rounded-full border border-[#E2E8F0] bg-[#F1F5F9]/90 px-4 py-2.5 text-sm font-medium text-[#64748B] outline-none dark:border-[#242B38] dark:bg-[#1E2430]/80 dark:text-[#94A3B8]"
                            />
                            <p v-if="cpErrors.nik" class="mt-1.5 ml-3 text-xs font-medium text-[#FF5A1F]">
                                {{ cpErrors.nik }}
                            </p>
                        </div>

                        <div>
                            <label
                                for="cp-reset-code"
                                class="mb-1.5 ml-3 block text-[11px] font-medium text-[#4B5563] dark:text-[#CBD5E1]"
                            >
                                {{ t('login.resetCode') }}
                            </label>
                            <input
                                id="cp-reset-code"
                                name="reset_code"
                                v-model="cpForm.reset_code"
                                type="text"
                                inputmode="numeric"
                                maxlength="6"
                                required
                                autocomplete="one-time-code"
                                :placeholder="t('login.resetCodePlaceholder')"
                                class="w-full rounded-full border border-[#CBD5E1]/90 bg-white/70 px-4 py-2.5 text-sm tracking-[0.2em] text-[#111827] placeholder:tracking-normal placeholder:text-[#6B7280] outline-none transition focus:border-[#FF5A1F] focus:bg-white/95 focus:ring-2 focus:ring-[#FF5A1F]/15 dark:border-[#2E374B] dark:bg-[#1A1F29]/70 dark:text-[#F3F4F6] dark:placeholder:text-[#9CA3AF]"
                            />
                            <p v-if="cpErrors.reset_code" class="mt-1.5 ml-3 text-xs font-medium text-[#FF5A1F]">
                                {{ cpErrors.reset_code }}
                            </p>
                        </div>

                        <div>
                            <label
                                for="cp-new-password"
                                class="mb-1.5 ml-3 block text-[11px] font-medium text-[#4B5563] dark:text-[#CBD5E1]"
                            >
                                {{ t('login.newPassword') }}
                            </label>
                            <div class="relative">
                                <input
                                    id="cp-new-password"
                                    name="new_password"
                                    v-model="cpForm.new_password"
                                    :type="showNewPassword ? 'text' : 'password'"
                                    required
                                    minlength="8"
                                    autocomplete="new-password"
                                    :placeholder="t('login.newPasswordPlaceholder')"
                                    class="w-full rounded-full border border-[#CBD5E1]/90 bg-white/70 py-2.5 pl-4 pr-11 text-sm text-[#111827] placeholder:text-[#6B7280] outline-none transition focus:border-[#FF5A1F] focus:bg-white/95 focus:ring-2 focus:ring-[#FF5A1F]/15 dark:border-[#2E374B] dark:bg-[#1A1F29]/70 dark:text-[#F3F4F6] dark:placeholder:text-[#9CA3AF]"
                                />
                                <button
                                    type="button"
                                    @click="showNewPassword = !showNewPassword"
                                    :aria-label="showNewPassword ? t('login.hidePassword') : t('login.showPassword')"
                                    class="absolute right-3 top-1/2 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-full text-[#4B5563] transition hover:text-[#111827] dark:text-[#9CA3AF] dark:hover:text-white"
                                >
                                    <EyeOff v-if="showNewPassword" :size="15" />
                                    <Eye v-else :size="15" />
                                </button>
                            </div>
                        </div>

                        <div>
                            <label
                                for="cp-confirm-password"
                                class="mb-1.5 ml-3 block text-[11px] font-medium text-[#4B5563] dark:text-[#CBD5E1]"
                            >
                                {{ t('login.confirmNewPassword') }}
                            </label>
                            <div class="relative">
                                <input
                                    id="cp-confirm-password"
                                    name="new_password_confirmation"
                                    v-model="cpForm.new_password_confirmation"
                                    :type="showConfirmPassword ? 'text' : 'password'"
                                    required
                                    minlength="8"
                                    autocomplete="new-password"
                                    :placeholder="t('login.confirmNewPasswordPlaceholder')"
                                    class="w-full rounded-full border border-[#CBD5E1]/90 bg-white/70 py-2.5 pl-4 pr-11 text-sm text-[#111827] placeholder:text-[#6B7280] outline-none transition focus:border-[#FF5A1F] focus:bg-white/95 focus:ring-2 focus:ring-[#FF5A1F]/15 dark:border-[#2E374B] dark:bg-[#1A1F29]/70 dark:text-[#F3F4F6] dark:placeholder:text-[#9CA3AF]"
                                />
                                <button
                                    type="button"
                                    @click="showConfirmPassword = !showConfirmPassword"
                                    :aria-label="showConfirmPassword ? t('login.hidePassword') : t('login.showPassword')"
                                    class="absolute right-3 top-1/2 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-full text-[#4B5563] transition hover:text-[#111827] dark:text-[#9CA3AF] dark:hover:text-white"
                                >
                                    <EyeOff v-if="showConfirmPassword" :size="15" />
                                    <Eye v-else :size="15" />
                                </button>
                            </div>
                            <p v-if="cpErrors.new_password" class="mt-1.5 ml-3 text-xs font-medium text-[#FF5A1F]">
                                {{ cpErrors.new_password }}
                            </p>
                        </div>

                        <button
                            type="submit"
                            :disabled="cpProcessing"
                            class="mt-1 w-full rounded-full bg-[#FF5A1F] px-5 py-2.5 text-sm font-semibold text-white shadow-[0_8px_20px_rgba(255,90,31,0.3)] transition hover:bg-[#EA4D14] disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {{ cpProcessing ? t('login.changePasswordSaving') : t('login.changePasswordSubmit') }}
                        </button>

                        <button
                            type="button"
                            @click="backToLoginMode"
                            class="flex w-full items-center justify-center gap-1.5 pt-1 text-xs font-semibold text-[#4B5563] transition hover:text-[#111827] dark:text-[#94A3B8] dark:hover:text-white"
                        >
                            <ArrowLeft :size="13" />
                            <span>{{ t('login.backToLogin') }}</span>
                        </button>
                    </form>
                </div>

                <div
                    v-else
                    key="login-loading"
                    class="flex w-full max-w-[340px] flex-col items-center justify-center px-4 py-6 text-center"
                >
                    <CapsuleLoadingBar
                        :progress="loadProgress"
                        :title="t('login.loadingTitle')"
                        :subtitle="isSlowNetwork ? t('login.loadingSlow') : t('login.loadingDashboard')"
                    />
                </div>
            </Transition>
        </div>
    </div>

    <AlertModal />
</template>
