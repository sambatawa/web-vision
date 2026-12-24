<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { hydrateInspectionState } from '../composables/useInspectionData';
import { initTheme } from '../composables/useTheme';
import SidebarNav from '../Components/Layout/SidebarNav.vue';
import TopHeader from '../Components/Layout/TopHeader.vue';

defineProps({
    title: {
        type: String,
        default: 'Dashboard',
    },
});

initTheme();
const page = usePage();
hydrateInspectionState(page.props.initialInspection);
</script>

<template>
    <Head :title="title" />

    <div class="h-[100dvh] w-full overflow-hidden bg-[#F2F3F5] p-3 sm:p-4 lg:h-screen lg:p-5">
        <div class="flex h-full w-full flex-col-reverse gap-3 sm:gap-4 lg:flex-row lg:gap-5">
            <SidebarNav />

            <div class="flex min-h-0 flex-1 flex-col gap-4 lg:gap-5">
                <TopHeader />
                <div class="custom-scrollbar min-h-0 flex-1 overflow-y-auto lg:flex lg:flex-col lg:overflow-visible">
                    <slot />
                </div>
            </div>
        </div>
    </div>
</template>
