<script setup>
import { computed, onMounted, onBeforeUnmount } from 'vue';
import {
    AlertTriangle,
    Check,
    Info,
    Trash2,
    XCircle,
} from 'lucide-vue-next';
import { useAlertModal } from '@/composables/useAlertModal';
import { useLocale } from '@/composables/useLocale';

const { activeAlert, closeAlert, confirmAlert } = useAlertModal();
const { t } = useLocale();

const variantConfig = computed(() => {
    const v = activeAlert.value?.variant || 'info';
    const isDanger = Boolean(activeAlert.value?.dangerConfirm);

    const configs = {
        warning: {
            icon: AlertTriangle,
            iconClass:
                'bg-amber-50 text-amber-600 ring-[6px] ring-amber-50/70 dark:bg-amber-500/15 dark:text-amber-400 dark:ring-amber-500/10',
            primaryBtn:
                'bg-[#111827] text-white hover:bg-[#1F2937] dark:bg-[#FF5A1F] dark:hover:bg-[#EA4D14]',
        },
        error: {
            icon: XCircle,
            iconClass:
                'bg-rose-50 text-rose-600 ring-[6px] ring-rose-50/70 dark:bg-rose-500/15 dark:text-rose-400 dark:ring-rose-500/10',
            primaryBtn: 'bg-rose-600 text-white hover:bg-rose-700',
        },
        success: {
            icon: Check,
            iconClass:
                'bg-emerald-50 text-emerald-600 ring-[6px] ring-emerald-50/70 dark:bg-emerald-500/15 dark:text-emerald-400 dark:ring-emerald-500/10',
            primaryBtn:
                'bg-[#111827] text-white hover:bg-[#1F2937] dark:bg-emerald-600 dark:hover:bg-emerald-500',
        },
        confirm: {
            icon: isDanger ? Trash2 : AlertTriangle,
            iconClass: isDanger
                ? 'bg-rose-50 text-rose-600 ring-[6px] ring-rose-50/70 dark:bg-rose-500/15 dark:text-rose-400 dark:ring-rose-500/10'
                : 'bg-[#FFF0EA] text-[#FF5A1F] ring-[6px] ring-[#FFF0EA]/70 dark:bg-[#FF5A1F]/15 dark:text-[#FF7A49] dark:ring-[#FF5A1F]/10',
            primaryBtn: isDanger
                ? 'bg-rose-600 text-white hover:bg-rose-700'
                : 'bg-[#FF5A1F] text-white hover:bg-[#EA4D14]',
        },
        info: {
            icon: Info,
            iconClass:
                'bg-slate-100 text-slate-700 ring-[6px] ring-slate-100/70 dark:bg-slate-700/40 dark:text-slate-200 dark:ring-slate-700/20',
            primaryBtn:
                'bg-[#111827] text-white hover:bg-[#1F2937] dark:bg-[#FF5A1F] dark:hover:bg-[#EA4D14]',
        },
    };

    return configs[v] || configs.info;
});

const resolvedConfirmText = computed(() => {
    if (activeAlert.value?.confirmText) return activeAlert.value.confirmText;
    return activeAlert.value?.showCancel
        ? t('alerts.confirm')
        : t('alerts.acknowledge');
});

const resolvedCancelText = computed(
    () => activeAlert.value?.cancelText || t('alerts.cancel'),
);

function handleKeydown(event) {
    if (!activeAlert.value) return;
    if (event.key === 'Escape') {
        event.preventDefault();
        closeAlert(false);
    } else if (event.key === 'Enter' && !activeAlert.value.showCancel) {
        event.preventDefault();
        confirmAlert();
    }
}

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <Teleport to="body">
        <Transition name="iv-modal">
            <div
                v-if="activeAlert"
                class="fixed inset-0 z-[95] flex items-center justify-center bg-black/45 p-4 backdrop-blur-[2px]"
                role="dialog"
                aria-modal="true"
                :aria-label="activeAlert.title"
                @click.self="closeAlert(false)"
            >
                <div
                    class="iv-modal-panel w-full max-w-[380px] rounded-xl border border-[#ECEEF2] bg-white px-6 pb-6 pt-7 text-center shadow-[0_20px_50px_rgba(15,23,42,0.18)] dark:border-[#262D3D] dark:bg-[#161A22]"
                >
                    <div
                        :class="[
                            'mx-auto flex h-12 w-12 items-center justify-center rounded-full',
                            variantConfig.iconClass,
                        ]"
                    >
                        <component
                            :is="variantConfig.icon"
                            :size="22"
                            :stroke-width="2"
                        />
                    </div>

                    <h3
                        class="mt-4 text-[16px] font-semibold leading-snug tracking-tight text-[#111827] dark:text-[#F3F4F6]"
                    >
                        {{ activeAlert.title }}
                    </h3>

                    <p
                        v-if="activeAlert.message"
                        class="mt-1.5 text-[13px] leading-relaxed text-[#6B7280] dark:text-[#94A3B8]"
                    >
                        {{ activeAlert.message }}
                    </p>

                    <dl
                        v-if="activeAlert.details && activeAlert.details.length > 0"
                        class="mt-4 divide-y divide-[#ECEEF2] rounded-xl bg-[#F8F9FB] px-3.5 text-left dark:divide-[#262D3D] dark:bg-[#1C212D]"
                    >
                        <div
                            v-for="(item, idx) in activeAlert.details"
                            :key="`alert-detail-${idx}`"
                            class="flex items-center justify-between gap-3 py-2 text-xs"
                        >
                            <dt class="text-[#6B7280] dark:text-[#94A3B8]">
                                {{ item.label }}
                            </dt>
                            <dd
                                class="truncate text-right font-semibold text-[#111827] dark:text-[#F3F4F6]"
                            >
                                {{ item.value }}
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-6 flex items-center justify-end gap-2">
                        <button
                            v-if="activeAlert.showCancel"
                            type="button"
                            @click="closeAlert(false)"
                            class="rounded-full border border-[#E6E8EC] bg-white px-4 py-2 text-xs font-semibold text-[#4B5563] transition hover:bg-[#F5F6F8] hover:text-[#111827] dark:border-[#2E3648] dark:bg-[#1C222E] dark:text-[#CBD5E1] dark:hover:bg-[#252C3B]"
                        >
                            {{ resolvedCancelText }}
                        </button>

                        <button
                            type="button"
                            @click="confirmAlert"
                            :class="[
                                'rounded-full px-5 py-2 text-xs font-semibold transition',
                                variantConfig.primaryBtn,
                            ]"
                        >
                            {{ resolvedConfirmText }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
