<script setup>
import { X } from 'lucide-vue-next';
import { useInspectionData } from '../../composables/useInspectionData';

const { showJsonModal, jsonModalRecord, activeCapture, closeJsonModal } = useInspectionData();
</script>

<template>
    <Transition name="iv-modal">
        <div
            v-if="showJsonModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
            @click.self="closeJsonModal"
        >
            <div class="iv-modal-panel w-full max-w-xl rounded-[28px] bg-white p-6 shadow-2xl">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-semibold text-[#111827]">Active Capture JSON</h3>
                <button
                    @click="closeJsonModal"
                    class="flex h-9 w-9 items-center justify-center rounded-full bg-[#F4F5F7] text-slate-600 transition hover:bg-slate-200"
                >
                    <X :size="16" />
                </button>
            </div>
            <pre
                class="custom-scrollbar mt-4 max-h-96 overflow-auto rounded-2xl bg-[#11131A] p-4 font-mono text-xs leading-relaxed text-emerald-400"
            >{{ JSON.stringify(jsonModalRecord || activeCapture, null, 2) }}</pre>
            </div>
        </div>
    </Transition>
</template>
