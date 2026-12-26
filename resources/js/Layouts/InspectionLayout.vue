<script setup>
import { Head } from '@inertiajs/vue3';
import { hydrateInspectionState } from '../composables/useInspectionData';
import { initTheme } from '../composables/useTheme';
import { initLocale } from '../composables/useLocale';
import { registerPendingData } from '../composables/usePageTransition';
import SidebarNav from '../Components/Layout/SidebarNav.vue';
import TopHeader from '../Components/Layout/TopHeader.vue';
import AlertModal from '../Components/Modals/AlertModal.vue';

defineProps({
    title: {
        type: String,
        default: 'Dashboard',
    },
});

initTheme();
initLocale();

registerPendingData(hydrateInspectionState());
</script>

<template>
    <Head :title="title" />

    <div class="relative h-[100dvh] w-full overflow-hidden bg-[#F2F3F5] px-3 pt-3 sm:px-4 sm:pt-4 lg:h-screen lg:p-5">
        <div class="flex h-full w-full flex-col lg:flex-row lg:gap-5">
            <SidebarNav />

            <div class="flex min-h-0 min-w-0 flex-1 flex-col gap-4 lg:gap-5">
                <TopHeader />
                <div class="custom-scrollbar min-h-0 min-w-0 flex-1 overflow-x-hidden overflow-y-auto pb-24 lg:flex lg:flex-col lg:overflow-visible lg:pb-0">
                    <slot />
                </div>
            </div>
        </div>
    </div>

    <AlertModal />
</template>
