<script setup>
import { Search, X } from 'lucide-vue-next';
import { useLocale } from '@/composables/useLocale';

const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    id: {
        type: String,
        required: true,
    },
    name: {
        type: String,
        required: true,
    },
    placeholder: {
        type: String,
        default: '',
    },
    ariaLabel: {
        type: String,
        default: '',
    },
    wrapperClass: {
        type: String,
        default: 'relative w-full sm:w-64',
    },
});

const emit = defineEmits(['update:modelValue']);
const { t } = useLocale();
</script>

<template>
    <form @submit.prevent :class="wrapperClass">
        <input
            :id="id"
            :name="name"
            :value="modelValue"
            @input="emit('update:modelValue', $event.target.value)"
            type="text"
            autocomplete="off"
            :aria-label="ariaLabel || placeholder"
            :placeholder="placeholder"
            class="w-full rounded-full border border-[#E6E8EC] bg-[#FAFAFB] py-2 pl-4 pr-16 text-xs text-[#111827] placeholder:text-[#9CA3AF] outline-none transition focus:border-[#FF5A1F] focus:bg-white"
        />
        <button
            v-if="modelValue.trim().length > 0"
            type="button"
            @click="emit('update:modelValue', '')"
            :title="t('history.clearSearch')"
            :aria-label="t('history.clearSearch')"
            class="absolute right-9 top-1/2 flex h-5 w-5 -translate-y-1/2 items-center justify-center rounded-full text-[#9CA3AF] transition hover:bg-[#ECEEF2] hover:text-[#111827]"
        >
            <X :size="12" />
        </button>
        <button
            type="submit"
            :title="t('history.searchButton')"
            :aria-label="t('history.searchButton')"
            class="absolute right-1 top-1/2 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-full bg-[#FF5A1F] text-white transition hover:bg-[#EA4D14]"
        >
            <Search :size="13" />
        </button>
    </form>
</template>
