<script setup>
import { ref, computed, watch, nextTick, onMounted, onBeforeUnmount } from 'vue';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { useLocale } from '@/composables/useLocale';

const props = defineProps({
    modelValue: {
        type: String,
        required: true,
    },
    years: {
        type: Array,
        default: () => [new Date().getFullYear()],
    },
    ariaLabel: {
        type: String,
        default: '',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    tabindex: {
        type: [Number, String],
        default: 0,
    },
});

const emit = defineEmits(['update:modelValue']);
const { monthNames } = useLocale();

const rootRef = ref(null);
const popoverRef = ref(null);
const isOpen = ref(false);
const popoverStyle = ref({});

const POPOVER_WIDTH = 232;
const VIEWPORT_MARGIN = 12;

function updatePopoverPosition() {
    if (!isOpen.value || !rootRef.value || typeof window === 'undefined') return;
    const rect = rootRef.value.getBoundingClientRect();
    const popHeight = popoverRef.value?.offsetHeight || 220;
    const vw = window.innerWidth;
    const vh = window.innerHeight;
    const popWidth = Math.min(POPOVER_WIDTH, Math.max(180, vw - VIEWPORT_MARGIN * 2));

    let left = rect.right - popWidth;
    if (left < VIEWPORT_MARGIN) {
        left = Math.max(VIEWPORT_MARGIN, rect.left);
    }
    if (left + popWidth > vw - VIEWPORT_MARGIN) {
        left = Math.max(VIEWPORT_MARGIN, vw - popWidth - VIEWPORT_MARGIN);
    }

    let top = rect.bottom + 8;
    if (top + popHeight > vh - VIEWPORT_MARGIN && rect.top - popHeight - 8 >= VIEWPORT_MARGIN) {
        top = rect.top - popHeight - 8;
    }

    popoverStyle.value = {
        top: `${Math.round(top)}px`,
        left: `${Math.round(left)}px`,
        width: `${popWidth}px`,
    };
}

const sortedYears = computed(() => {
    const unique = Array.from(
        new Set(
            (props.years || [])
                .map((y) => Number(y))
                .filter((y) => Number.isFinite(y)),
        ),
    ).sort((a, b) => a - b);
    return unique.length > 0 ? unique : [new Date().getFullYear()];
});

const parsed = computed(() => {
    const [yStr, mStr] = String(props.modelValue || '').split('-');
    const fallbackYear = sortedYears.value[sortedYears.value.length - 1];
    const year = Number.isFinite(Number(yStr)) && Number(yStr) > 0 ? Number(yStr) : fallbackYear;
    const monthIdx = Number.isFinite(Number(mStr)) && Number(mStr) >= 1 && Number(mStr) <= 12
        ? Number(mStr) - 1
        : new Date().getMonth();
    return { year, monthIdx };
});

const viewYear = ref(parsed.value.year);

watch(
    () => parsed.value.year,
    (nextYear) => {
        if (sortedYears.value.includes(nextYear)) {
            viewYear.value = nextYear;
        } else {
            viewYear.value = sortedYears.value[sortedYears.value.length - 1];
        }
    },
    { immediate: true },
);

const displayLabel = computed(() => {
    const name = monthNames.value[parsed.value.monthIdx] || '';
    return `${name} ${parsed.value.year}`;
});

const shortDisplayLabel = computed(() => {
    const name = monthNames.value[parsed.value.monthIdx] || '';
    return `${name.slice(0, 3)} ${parsed.value.year}`;
});

const yearIndex = computed(() => sortedYears.value.indexOf(viewYear.value));
const canPrevYear = computed(() => yearIndex.value > 0);
const canNextYear = computed(() => yearIndex.value >= 0 && yearIndex.value < sortedYears.value.length - 1);

function toggleOpen() {
    if (props.disabled) return;
    if (!isOpen.value) {
        viewYear.value = sortedYears.value.includes(parsed.value.year)
            ? parsed.value.year
            : sortedYears.value[sortedYears.value.length - 1];
    }
    isOpen.value = !isOpen.value;
    if (isOpen.value) {
        updatePopoverPosition();
        nextTick(() => updatePopoverPosition());
    }
}

function prevYear() {
    if (!canPrevYear.value) return;
    viewYear.value = sortedYears.value[yearIndex.value - 1];
}

function nextYear() {
    if (!canNextYear.value) return;
    viewYear.value = sortedYears.value[yearIndex.value + 1];
}

function selectMonth(monthIdx) {
    const mm = String(monthIdx + 1).padStart(2, '0');
    emit('update:modelValue', `${viewYear.value}-${mm}`);
    isOpen.value = false;
}

function onPointerDownOutside(event) {
    if (!isOpen.value) return;
    const inRoot = rootRef.value && rootRef.value.contains(event.target);
    const inPopover = popoverRef.value && popoverRef.value.contains(event.target);
    if (!inRoot && !inPopover) {
        isOpen.value = false;
    }
}

function onKeyDown(event) {
    if (event.key === 'Escape' && isOpen.value) {
        isOpen.value = false;
    }
}

onMounted(() => {
    document.addEventListener('pointerdown', onPointerDownOutside);
    document.addEventListener('keydown', onKeyDown);
    window.addEventListener('resize', updatePopoverPosition);
    window.addEventListener('scroll', updatePopoverPosition, true);
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onPointerDownOutside);
    document.removeEventListener('keydown', onKeyDown);
    window.removeEventListener('resize', updatePopoverPosition);
    window.removeEventListener('scroll', updatePopoverPosition, true);
});
</script>

<template>
    <div ref="rootRef" class="relative inline-block">
        <button
            type="button"
            @click="toggleOpen"
            :disabled="disabled"
            :tabindex="tabindex"
            :aria-label="ariaLabel || displayLabel"
            :aria-expanded="isOpen"
            class="inline-flex h-7 w-[104px] items-center justify-between gap-1 rounded-full border border-[#E6E8EC] bg-white px-2 text-[11px] font-semibold leading-none text-[#111827] outline-none transition hover:border-[#D1D5DB] focus:border-[#FF5A1F] disabled:cursor-not-allowed disabled:opacity-50 sm:w-[144px] sm:gap-1.5 sm:px-2.5 sm:text-xs"
        >
            <span class="truncate sm:hidden">{{ shortDisplayLabel }}</span>
            <span class="hidden truncate sm:inline">{{ displayLabel }}</span>
            <svg
                viewBox="0 0 16 16"
                width="13"
                height="13"
                class="shrink-0 text-[#111827]"
                fill="none"
                aria-hidden="true"
            >
                <path
                    d="M4.5 1.5V3.2M11.5 1.5V3.2"
                    stroke="currentColor"
                    stroke-width="1.5"
                    stroke-linecap="round"
                />
                <path
                    d="M2.5 3.2H13.5C14.05 3.2 14.5 3.65 14.5 4.2V6.2H1.5V4.2C1.5 3.65 1.95 3.2 2.5 3.2Z"
                    fill="currentColor"
                />
                <rect
                    x="2.2"
                    y="3.9"
                    width="11.6"
                    height="9.9"
                    rx="1.6"
                    stroke="currentColor"
                    stroke-width="1.4"
                />
            </svg>
        </button>

        <Teleport to="body">
            <div
                v-if="isOpen"
                ref="popoverRef"
                :style="popoverStyle"
                class="fixed z-[70] rounded-[18px] border border-[#ECEEF2] bg-white p-3 shadow-[0_14px_32px_rgba(16,24,40,0.14)]"
            >
                <div class="mb-2.5 flex items-center justify-between">
                    <button
                        v-if="sortedYears.length > 1"
                        type="button"
                        @click="prevYear"
                        :disabled="!canPrevYear"
                        class="flex h-7 w-7 items-center justify-center rounded-full text-[#4B5563] transition hover:bg-[#F5F6F8] hover:text-[#111827] disabled:cursor-not-allowed disabled:opacity-30"
                    >
                        <ChevronLeft :size="15" />
                    </button>
                    <span
                        :class="[
                            'text-xs font-bold text-[#111827]',
                            sortedYears.length === 1 ? 'w-full text-center' : '',
                        ]"
                    >
                        {{ viewYear }}
                    </span>
                    <button
                        v-if="sortedYears.length > 1"
                        type="button"
                        @click="nextYear"
                        :disabled="!canNextYear"
                        class="flex h-7 w-7 items-center justify-center rounded-full text-[#4B5563] transition hover:bg-[#F5F6F8] hover:text-[#111827] disabled:cursor-not-allowed disabled:opacity-30"
                    >
                        <ChevronRight :size="15" />
                    </button>
                </div>

                <div class="grid grid-cols-3 gap-1.5">
                    <button
                        v-for="(name, idx) in monthNames"
                        :key="idx"
                        type="button"
                        @click="selectMonth(idx)"
                        :class="[
                            'rounded-xl py-1.5 text-center text-xs font-semibold transition',
                            viewYear === parsed.year && idx === parsed.monthIdx
                                ? 'bg-[#FF5A1F] text-white shadow-[0_4px_10px_rgba(255,90,31,0.28)]'
                                : 'bg-[#F5F6F8] text-[#4B5563] hover:bg-[#FFF0EA] hover:text-[#FF5A1F]',
                        ]"
                    >
                        {{ name.slice(0, 3) }}
                    </button>
                </div>
            </div>
        </Teleport>
    </div>
</template>
