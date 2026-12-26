<script setup>
defineProps({
    progress: {
        type: Number,
        default: 0,
    },
    title: {
        type: String,
        default: '',
    },
    subtitle: {
        type: String,
        default: '',
    },
    compact: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <div
        :class="[
            'flex w-full flex-col items-center justify-center text-center',
            compact ? 'max-w-[230px]' : 'max-w-[340px]',
        ]"
    >
        <div
            :class="[
                'relative w-full overflow-hidden rounded-full border-[#E04D17] bg-[#F59E0B] shadow-[0_10px_28px_rgba(255,90,31,0.22)] dark:border-[#FF5A1F] dark:bg-[#2B1B15]',
                compact
                    ? 'h-6 max-w-[210px] border-[2.5px] p-[3px]'
                    : 'h-10 max-w-[290px] border-[3px] p-[4px]',
            ]"
        >
            <div
                class="relative h-full overflow-hidden rounded-full bg-[#FFF5C0] transition-[width] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] will-change-[width] dark:bg-[#FF7847]"
                :style="{ width: `${Math.min(100, Math.max(0, progress))}%` }"
            >
                <div
                    class="iv-loading-shimmer absolute inset-0 opacity-60"
                    aria-hidden="true"
                />
            </div>
        </div>

        <p
            v-if="title"
            :class="[
                'font-bold tracking-[0.18em] text-[#FF5A1F]',
                compact ? 'mt-2 text-[11px]' : 'mt-4 text-base',
            ]"
        >
            {{ title }}
        </p>
        <p
            v-if="subtitle"
            class="mt-1.5 text-xs font-medium text-[#6B7280] dark:text-[#9CA3AF]"
        >
            {{ subtitle }}
        </p>
    </div>
</template>
