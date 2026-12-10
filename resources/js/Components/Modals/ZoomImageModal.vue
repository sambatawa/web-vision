<script setup>
import { Camera, X } from 'lucide-vue-next';

defineProps({
    view: {
        type: String,
        default: null,
    },
    imagePath: {
        type: String,
        default: '',
    },
    imageBroken: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close']);
</script>

<template>
    <Transition name="iv-modal">
        <div
            v-if="view"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4 backdrop-blur-sm"
            @click.self="emit('close')"
        >
            <div class="iv-modal-panel w-full max-w-4xl rounded-[28px] bg-white p-5 shadow-2xl">
            <div class="mb-3 flex items-center justify-between gap-3">
                <p class="truncate font-mono text-xs text-slate-600">
                    {{ imagePath }}
                </p>
                <button
                    @click="emit('close')"
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#F4F5F7] text-slate-700 transition hover:bg-slate-200"
                >
                    <X :size="16" />
                </button>
            </div>
            <div
                class="vision-grid-bg flex max-h-[75vh] min-h-[360px] w-full items-center justify-center overflow-hidden rounded-2xl"
            >
                <img
                    v-if="!imageBroken"
                    :src="imagePath"
                    alt="Zoomed Capture"
                    class="max-h-[75vh] w-full object-contain"
                />
                <div
                    v-else
                    class="flex flex-col items-center justify-center p-8 text-center text-slate-300"
                >
                    <Camera :size="32" class="mb-2 text-[#FF5A1F]" />
                    <p class="text-sm font-semibold text-white">
                        {{ view === 'cam1' ? 'Kamera 1 Capture Snapshot' : 'Kamera 2 Capture Snapshot' }}
                    </p>
                    <p class="mt-1 text-xs text-slate-400">
                        File belum tersedia di folder lokal.
                    </p>
                </div>
            </div>
            </div>
        </div>
    </Transition>
</template>
