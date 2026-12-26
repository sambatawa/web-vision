<script setup>
import { LogOut } from 'lucide-vue-next';
import { useNavigation } from '../../composables/useNavigation';
import { useLocale } from '../../composables/useLocale';

const { activeNav, navItems, navigateTo, handleLogout } = useNavigation();
const { t } = useLocale();
</script>

<template>
    <aside
        class="fixed bottom-3 left-3 right-3 z-40 flex shrink-0 flex-row items-center justify-between gap-1.5 rounded-full bg-[#111111] px-2.5 py-2 text-white shadow-[0_12px_32px_rgba(0,0,0,0.32)] sm:bottom-4 sm:left-4 sm:right-4 lg:static lg:bottom-auto lg:left-auto lg:right-auto lg:z-30 lg:w-[78px] lg:flex-col lg:justify-start lg:gap-0 lg:rounded-[28px] lg:px-0 lg:py-6 lg:shadow-none"
    >
        <div
            aria-label="Inspection Vision - Sinar Meadow"
            class="flex shrink-0 select-none flex-col items-center justify-center rounded-2xl px-1.5 py-0.5 lg:px-2 lg:py-1"
        >
            <span
                class="iv-wordmark flex items-baseline text-[20px] font-extrabold leading-none tracking-[-0.04em] lg:text-[26px]"
            >
                <span class="text-[#FFFDF5]">I</span>
                <span
                    class="bg-gradient-to-br from-[#FDE047] via-[#FBBF24] to-[#FF6A1F] bg-clip-text text-transparent"
                >
                    V
                </span>
            </span>
            <span
                class="mt-1 h-[2.5px] w-5 rounded-full bg-gradient-to-r from-[#FDE047] via-[#F59E0B] to-[#FF5A1F] lg:mt-1.5 lg:h-[3px] lg:w-7"
            />
        </div>

        <nav class="flex min-w-0 flex-1 flex-row items-center justify-center gap-1.5 sm:gap-2.5 lg:mt-9 lg:flex-none lg:flex-col lg:gap-3.5">
            <button
                v-for="item in navItems"
                :key="item.id"
                type="button"
                :aria-label="item.label"
                @click="navigateTo(item.id)"
                :class="[
                    'group relative flex h-[46px] w-[46px] shrink-0 flex-col items-center justify-center rounded-t-3xl rounded-b-2xl transition-all duration-200 ease-out active:scale-95 sm:h-[50px] sm:w-[52px] lg:h-11 lg:w-11 lg:flex-row lg:rounded-full lg:p-0',
                    activeNav === item.id
                        ? 'iv-mobile-nav-active bg-[#FF5A1F] text-white shadow-[0_6px_18px_rgba(255,90,31,0.38)] max-lg:-translate-y-0.5'
                        : 'bg-[#202020] text-[#A1A1AA] hover:bg-[#2C2C2C] hover:text-white lg:bg-[#242424] lg:text-[#9A9A9A] lg:hover:bg-[#323232]',
                ]"
            >
                <component
                    :is="item.icon"
                    :size="17"
                    :stroke-width="1.9"
                    :class="[
                        'shrink-0 transition-transform duration-200 ease-out group-active:scale-90 lg:h-[19px] lg:w-[19px]',
                        activeNav === item.id ? 'max-lg:-translate-y-1' : '',
                    ]"
                />
                <svg
                    v-if="activeNav === item.id"
                    viewBox="0 0 72 26"
                    class="pointer-events-none absolute bottom-1.5 left-1/2 h-[22px] w-[46px] -translate-x-1/2 overflow-visible sm:w-[50px] lg:hidden"
                    aria-hidden="true"
                >
                    <defs>
                        <path :id="`nav-u-arc-${item.id}`" d="M 4,4 A 32,19 0 0,0 68,4" />
                    </defs>
                    <text
                        fill="currentColor"
                        font-size="10.2"
                        font-weight="600"
                    >
                        <textPath :href="`#nav-u-arc-${item.id}`" startOffset="50%" text-anchor="middle">
                            {{ item.label }}
                        </textPath>
                    </text>
                </svg>

                <span
                    class="pointer-events-none absolute left-[calc(100%+16px)] top-1/2 z-50 hidden -translate-x-2 -translate-y-1/2 whitespace-nowrap rounded-xl bg-[#18181B] px-3.5 py-2 text-xs font-semibold text-white opacity-0 shadow-[0_10px_24px_rgba(0,0,0,0.28)] ring-1 ring-white/10 transition-all duration-150 ease-out lg:flex lg:items-center lg:group-hover:translate-x-0 lg:group-hover:opacity-100"
                >
                    <span
                        class="absolute -left-1 top-1/2 h-2 w-2 -translate-y-1/2 rotate-45 bg-[#18181B]"
                    />
                    <span class="relative">
                        {{ item.label }}
                    </span>
                </span>
            </button>
        </nav>

        <div class="flex shrink-0 items-center lg:mt-auto lg:flex-col">
            <button
                type="button"
                :aria-label="t('nav.logout')"
                @click="handleLogout"
                class="group relative flex h-[46px] w-[46px] shrink-0 flex-col items-center justify-center rounded-t-3xl rounded-b-2xl bg-[#202020] text-[#A1A1AA] transition-all duration-200 ease-out hover:bg-[#322220] hover:text-[#FF7847] active:scale-95 sm:h-[50px] sm:w-[52px] lg:h-11 lg:w-11 lg:flex-row lg:rounded-full lg:bg-[#242424] lg:p-0 lg:text-[#9A9A9A]"
            >
                <LogOut
                    :size="17"
                    :stroke-width="1.9"
                    class="shrink-0 transition-transform duration-200 ease-out group-active:scale-90 lg:h-[19px] lg:w-[19px]"
                />

                <span
                    class="pointer-events-none absolute left-[calc(100%+16px)] top-1/2 z-50 hidden -translate-x-2 -translate-y-1/2 whitespace-nowrap rounded-xl bg-[#18181B] px-3.5 py-2 text-xs font-semibold text-white opacity-0 shadow-[0_10px_24px_rgba(0,0,0,0.28)] ring-1 ring-white/10 transition-all duration-150 ease-out lg:flex lg:items-center lg:group-hover:translate-x-0 lg:group-hover:opacity-100"
                >
                    <span
                        class="absolute -left-1 top-1/2 h-2 w-2 -translate-y-1/2 rotate-45 bg-[#18181B]"
                    />
                    <span class="relative">
                        {{ t('nav.logout') }}
                    </span>
                </span>
            </button>
        </div>
    </aside>
</template>