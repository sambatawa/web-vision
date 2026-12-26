<script setup>
import { useLocale } from '@/composables/useLocale';

defineProps({
    mobileClass: {
        type: String,
        default: '',
    },
    desktopClass: {
        type: String,
        default: '',
    },
});

const { locale, setLocale, t } = useLocale();
</script>

<template>
    <button
        type="button"
        @click="setLocale(locale === 'id' ? 'en' : 'id')"
        :aria-label="t('header.switchLanguage')"
        :class="[
            'inline-flex h-8 min-w-[36px] items-center justify-center rounded-full bg-[#FF5A1F] px-2.5 text-[11px] font-bold text-white transition hover:bg-[#EA4D14] sm:hidden',
            mobileClass,
        ]"
    >
        {{ locale === 'id' ? 'IN' : 'EN' }}
    </button>

    <div
        role="group"
        :aria-label="t('header.switchLanguage')"
        :class="[
            'hidden items-center gap-0.5 rounded-full border border-[#ECEEF2] bg-[#F5F6F8] p-0.5 dark:border-[#262D3D] dark:bg-[#1E2430] sm:inline-flex',
            desktopClass,
        ]"
    >
        <button
            type="button"
            @click="setLocale('id')"
            :class="[
                'rounded-full px-2.5 py-1 text-[11px] font-bold transition sm:px-3 sm:py-1.5 sm:text-xs',
                locale === 'id'
                    ? 'bg-[#FF5A1F] text-white shadow-xs'
                    : 'text-[#6B7280] hover:text-[#111827] dark:text-[#9CA3AF] dark:hover:text-white',
            ]"
        >
            IN
        </button>
        <button
            type="button"
            @click="setLocale('en')"
            :class="[
                'rounded-full px-2.5 py-1 text-[11px] font-bold transition sm:px-3 sm:py-1.5 sm:text-xs',
                locale === 'en'
                    ? 'bg-[#FF5A1F] text-white shadow-xs'
                    : 'text-[#6B7280] hover:text-[#111827] dark:text-[#9CA3AF] dark:hover:text-white',
            ]"
        >
            EN
        </button>
    </div>
</template>
