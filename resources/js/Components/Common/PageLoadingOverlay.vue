<script setup>
import { useLocale } from '../../composables/useLocale';
import { usePageTransition } from '../../composables/usePageTransition';
import CapsuleLoadingBar from './CapsuleLoadingBar.vue';
import DiagonalWaveBackdrop from './DiagonalWaveBackdrop.vue';

const { t } = useLocale();
const { isPageLoading, pageLoadProgress } = usePageTransition();
</script>

<template>
    <Transition name="iv-tab">
        <div
            v-if="isPageLoading"
            class="fixed inset-0 z-[80] flex items-center justify-center overflow-hidden bg-black/15 lg:justify-start"
        >
            <DiagonalWaveBackdrop
                id-prefix="nav-wave"
                active
                :progress="pageLoadProgress"
            />
            <div class="relative z-20 flex w-full items-center justify-center px-6 lg:w-[44%]">
                <CapsuleLoadingBar
                    :progress="pageLoadProgress"
                    :title="t('login.loadingTitle')"
                />
            </div>
        </div>
    </Transition>
</template>
