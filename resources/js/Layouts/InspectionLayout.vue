<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { hydrateInspectionState } from '../composables/useInspectionData';
import SidebarNav from '../Components/Layout/SidebarNav.vue';
import TopHeader from '../Components/Layout/TopHeader.vue';
import CaptureJsonModal from '../Components/Modals/CaptureJsonModal.vue';

defineProps({
    title: {
        type: String,
        default: 'Dashboard',
    },
});

const page = usePage();
hydrateInspectionState(page.props.initialInspection);
</script>

<template>
    <Head :title="title" />

    <div class="min-h-screen w-full bg-[#F2F3F5] p-3 sm:p-4 lg:h-screen lg:overflow-hidden lg:p-5">
        <div class="flex h-full w-full flex-col gap-4 lg:flex-row lg:gap-5">
            <SidebarNav />

            <div class="flex min-h-0 flex-1 flex-col gap-4 lg:gap-5">
                <TopHeader />
                <slot />
            </div>
        </div>

        <CaptureJsonModal />
    </div>
</template>
