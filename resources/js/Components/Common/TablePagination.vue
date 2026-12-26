<script setup>
import { computed } from 'vue';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { useLocale } from '@/composables/useLocale';

const props = defineProps({
    currentPage: {
        type: Number,
        required: true,
    },
    totalPages: {
        type: Number,
        required: true,
    },
    totalItems: {
        type: Number,
        required: true,
    },
    pageStart: {
        type: Number,
        required: true,
    },
    pageEnd: {
        type: Number,
        required: true,
    },
});

const emit = defineEmits(['go', 'prev', 'next']);
const { t } = useLocale();

const visiblePages = computed(() => {
    const total = props.totalPages;
    const current = props.currentPage;
    if (total <= 7) {
        return Array.from({ length: total }, (_, i) => i + 1);
    }

    const pages = [1];
    const start = Math.max(2, current - 1);
    const end = Math.min(total - 1, current + 1);

    if (start > 2) pages.push('...');
    for (let p = start; p <= end; p += 1) {
        pages.push(p);
    }
    if (end < total - 1) pages.push('...');
    pages.push(total);
    return pages;
});
</script>

<template>
    <div
        v-if="totalItems > 0"
        class="mt-4 flex flex-wrap items-center justify-between gap-3 pt-1"
    >
        <p class="text-xs text-[#8C93A0]">
            {{ t('history.showing') }}
            <span class="font-semibold text-[#111827]">{{ pageStart }}-{{ pageEnd }}</span>
            {{ t('history.of') }}
            <span class="font-semibold text-[#111827]">{{ totalItems }}</span>
            {{ t('history.entries') }}
        </p>

        <div class="flex flex-nowrap items-center gap-1 sm:flex-wrap sm:gap-1.5">
            <button
                type="button"
                @click="emit('prev')"
                :disabled="currentPage === 1"
                :aria-label="t('history.prevPageAria')"
                class="inline-flex h-8 w-8 items-center justify-center gap-1 rounded-full border border-[#ECEEF2] bg-white text-xs font-semibold text-[#4B5563] transition hover:bg-[#F5F6F8] hover:text-[#111827] disabled:cursor-not-allowed disabled:opacity-45 sm:h-auto sm:w-auto sm:px-3 sm:py-1.5"
            >
                <ChevronLeft :size="14" />
                <span class="hidden sm:inline">{{ t('history.prev') }}</span>
            </button>

            <template v-for="(page, idx) in visiblePages" :key="`pg-${idx}-${page}`">
                <span
                    v-if="page === '...'"
                    class="px-1 text-xs font-medium text-[#9CA3AF] sm:px-1.5"
                >
                    ...
                </span>
                <button
                    v-else
                    type="button"
                    @click="emit('go', page)"
                    :class="[
                        'flex h-8 min-w-[32px] items-center justify-center rounded-full px-2 text-xs font-semibold transition sm:px-2.5',
                        page === currentPage
                            ? 'bg-[#FF5A1F] text-white shadow-[0_4px_12px_rgba(255,90,31,0.28)]'
                            : 'border border-[#ECEEF2] bg-white text-[#4B5563] hover:bg-[#F5F6F8] hover:text-[#111827]',
                    ]"
                >
                    {{ page }}
                </button>
            </template>

            <button
                type="button"
                @click="emit('next')"
                :disabled="currentPage === totalPages"
                :aria-label="t('history.nextPageAria')"
                class="inline-flex h-8 w-8 items-center justify-center gap-1 rounded-full border border-[#ECEEF2] bg-white text-xs font-semibold text-[#4B5563] transition hover:bg-[#F5F6F8] hover:text-[#111827] disabled:cursor-not-allowed disabled:opacity-45 sm:h-auto sm:w-auto sm:px-3 sm:py-1.5"
            >
                <span class="hidden sm:inline">{{ t('history.next') }}</span>
                <ChevronRight :size="14" />
            </button>
        </div>
    </div>
</template>
