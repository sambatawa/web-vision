<script setup>
import { ref, watch, onUnmounted } from 'vue';
import { Camera, X } from 'lucide-vue-next';
import ZoomableImageViewer from '@/Components/Common/ZoomableImageViewer.vue';

const props = defineProps({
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
    title: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['close']);

const viewerRef = ref(null);
const localBroken = ref(false);

watch(
    () => [props.view, props.imagePath, props.imageBroken],
    () => {
        localBroken.value = props.imageBroken;
    },
    { immediate: true },
);

function handleKeydown(event) {
    if (!props.view) return;
    if (event.key === 'Escape') {
        emit('close');
    } else if (event.key === '+' || event.key === '=') {
        viewerRef.value?.zoomIn();
    } else if (event.key === '-') {
        viewerRef.value?.zoomOut();
    } else if (event.key === '0') {
        viewerRef.value?.resetView();
    }
}

watch(
    () => props.view,
    (active) => {
        if (active) {
            window.addEventListener('keydown', handleKeydown);
        } else {
            window.removeEventListener('keydown', handleKeydown);
        }
    },
    { immediate: true },
);

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <Transition name="iv-modal">
        <div
            v-if="view"
            class="fixed inset-0 z-[60] flex items-center justify-center bg-black/80 p-3 backdrop-blur-sm sm:p-5"
            @click.self="emit('close')"
        >
            <div
                class="iv-modal-panel flex h-[86dvh] w-full max-w-6xl flex-col rounded-[24px] bg-white p-3.5 shadow-2xl dark:bg-[#161A22] sm:h-[88vh] sm:rounded-[28px] sm:p-5"
            >
                <div class="mb-3 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p v-if="title" class="truncate text-sm font-semibold text-[#111827] dark:text-[#F3F4F6]">
                            {{ title }}
                        </p>
                        <p class="truncate font-mono text-xs text-[#6B7280] dark:text-[#9CA3AF]">
                            {{ imagePath }}
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="emit('close')"
                        aria-label="Tutup tampilan penuh"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#F4F5F7] text-[#374151] transition hover:bg-[#E5E7EB] dark:bg-[#252C3B] dark:text-[#F3F4F6] dark:hover:bg-[#333D52]"
                    >
                        <X :size="16" />
                    </button>
                </div>

                <div
                    class="vision-grid-bg relative flex min-h-0 w-full flex-1 items-center justify-center overflow-hidden rounded-2xl"
                >
                    <ZoomableImageViewer
                        v-if="!localBroken && imagePath"
                        ref="viewerRef"
                        :src="imagePath"
                        alt="Zoomed Capture"
                        fit="contain"
                        @error="localBroken = true"
                    />
                    <div
                        v-else
                        class="flex flex-col items-center justify-center p-8 text-center text-slate-300"
                    >
                        <Camera :size="32" class="mb-2 text-[#FF5A1F]" />
                        <p class="text-sm font-semibold text-white">
                            Kamera 1 Capture Snapshot
                        </p>
                        <p class="mt-1 text-xs text-slate-400">
                            File belum tersedia di folder lokal.
                        </p>
                    </div>
                </div>

                <p class="mt-2.5 text-center text-[11px] text-[#6B7280] dark:text-[#9CA3AF]">
                    Scroll atau cubit untuk perbesar, lalu geser gambar untuk melihat area lainnya. Klik dua kali untuk zoom cepat.
                </p>
            </div>
        </div>
    </Transition>
</template>
