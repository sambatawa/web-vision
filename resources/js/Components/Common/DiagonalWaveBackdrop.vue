<script setup>
import { computed } from 'vue';

const props = defineProps({
    idPrefix: {
        type: String,
        default: 'iv-wave',
    },
    active: {
        type: Boolean,
        default: false,
    },
    progress: {
        type: Number,
        default: 0,
    },
});

const normalizedProgress = computed(() => Math.min(100, Math.max(0, props.progress)) / 100);

const wrapperStyle = computed(() => {
    if (!props.active) return undefined;
    const shift = normalizedProgress.value * 96;
    return {
        transform: `translate3d(${shift.toFixed(2)}vw, 0, 0)`,
    };
});
</script>

<template>
    <div
        :style="wrapperStyle"
        class="pointer-events-none absolute inset-y-0 -left-[106vw] z-10 flex h-full transition-transform duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] will-change-transform sm:-left-[102vw] lg:-left-[96vw]"
        aria-hidden="true"
    >
        <div class="h-full w-[130vw] shrink-0 bg-white dark:bg-[#161A22]" />

        <svg
            viewBox="0 0 360 600"
            preserveAspectRatio="none"
            class="-ml-[2px] h-full w-[70vw] shrink-0 sm:w-[58vw] lg:w-[400px]"
        >
            <path
                d="M0,0 L338,0 C354,72 260,102 280,174 C302,250 206,274 242,352 C274,422 160,462 192,536 C206,568 186,588 162,600 L0,600 Z"
                fill="#000000"
                opacity="0.10"
            />
            <path
                d="M0,0 L330,0 C346,72 252,102 272,174 C294,250 198,274 234,352 C266,422 152,462 184,536 C198,568 178,588 154,600 L0,600 Z"
                class="fill-[#C5CBD6] dark:fill-[#2F384C]"
            />
            <path
                d="M0,0 L302,0 C324,54 232,118 248,188 C264,256 182,288 208,364 C234,440 138,456 160,528 C172,564 154,586 132,600 L0,600 Z"
                fill="#000000"
                opacity="0.08"
            />
            <path
                d="M0,0 L296,0 C318,54 226,118 242,188 C258,256 176,288 202,364 C228,440 132,456 154,528 C166,564 148,586 126,600 L0,600 Z"
                class="fill-[#D7DCE4] dark:fill-[#272F40]"
            />
            <path
                d="M0,0 L269,0 C285,82 197,126 223,202 C247,272 143,298 173,376 C199,444 107,476 133,544 C143,572 123,590 103,600 L0,600 Z"
                fill="#000000"
                opacity="0.07"
            />
            <path
                d="M0,0 L264,0 C280,82 192,126 218,202 C242,272 138,298 168,376 C194,444 102,476 128,544 C138,572 118,590 98,600 L0,600 Z"
                class="fill-[#E5E9F0] dark:fill-[#202736]"
            />
            <path
                d="M0,0 L236,0 C260,66 168,132 186,198 C206,270 116,312 144,384 C168,448 80,480 100,542 C110,574 92,590 74,600 L0,600 Z"
                fill="#000000"
                opacity="0.06"
            />
            <path
                d="M0,0 L232,0 C256,66 164,132 182,198 C202,270 112,312 140,384 C164,448 76,480 96,542 C106,574 88,590 70,600 L0,600 Z"
                class="fill-[#F2F4F8] dark:fill-[#1B202C]"
            />
            <path
                d="M0,0 L202,0 C228,78 138,124 160,196 C182,268 86,302 114,378 C140,450 52,484 76,548 C86,576 66,592 48,600 L0,600 Z"
                fill="#000000"
                opacity="0.05"
            />
            <path
                d="M0,0 L198,0 C224,78 134,124 156,196 C178,268 82,302 110,378 C136,450 48,484 72,548 C82,576 62,592 44,600 L0,600 Z"
                class="fill-white dark:fill-[#161A22]"
            />
        </svg>
    </div>
</template>
