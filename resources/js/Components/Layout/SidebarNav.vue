<script setup>
import { LogOut } from 'lucide-vue-next';
import { useNavigation } from '../../composables/useNavigation';

const { activeNav, navItems, navigateTo, handleLogout } = useNavigation();
</script>

<template>
    <aside
        class="relative z-30 flex shrink-0 flex-row items-center justify-between rounded-[24px] bg-[#111111] px-4 py-3 text-white lg:w-[78px] lg:flex-col lg:justify-start lg:rounded-[28px] lg:px-0 lg:py-6"
    >
        <button
            type="button"
            @click="navigateTo('home')"
            aria-label="Inspection Vision — Sinar Meadow"
            class="group relative flex select-none flex-col items-center justify-center rounded-2xl px-2 py-1 transition-transform duration-200 hover:scale-105 active:scale-95"
        >
            <span
                class="iv-wordmark flex items-baseline text-[26px] font-extrabold leading-none tracking-[-0.04em]"
            >
                <span class="text-[#FFFDF5]">I</span>
                <span
                    class="bg-gradient-to-br from-[#FDE047] via-[#FBBF24] to-[#FF6A1F] bg-clip-text text-transparent"
                >
                    V
                </span>
            </span>
            <span
                class="mt-1.5 h-[3px] w-7 rounded-full bg-gradient-to-r from-[#FDE047] via-[#F59E0B] to-[#FF5A1F] transition-all duration-200 group-hover:w-8"
            />

            <span
                class="pointer-events-none absolute left-0 top-[calc(100%+12px)] z-50 -translate-y-1 scale-95 whitespace-nowrap rounded-xl bg-[#18181B] px-3 py-1.5 text-xs font-semibold text-white opacity-0 shadow-[0_10px_24px_rgba(0,0,0,0.28)] ring-1 ring-white/10 transition-all duration-200 ease-out group-hover:scale-100 group-hover:opacity-100 max-lg:group-hover:translate-y-0 lg:left-[calc(100%+16px)] lg:top-1/2 lg:-translate-x-2 lg:-translate-y-1/2 lg:group-hover:translate-x-0"
            >
                <span
                    class="hidden h-2 w-2 -translate-y-1/2 rotate-45 bg-[#18181B] ring-1 ring-white/10 lg:absolute lg:-left-1 lg:top-1/2 lg:block"
                />
                <span class="relative flex items-center gap-1.5">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#FBBF24]" />
                    Inspection Vision
                </span>
            </span>
        </button>

        <nav class="flex flex-row items-center gap-2.5 lg:mt-9 lg:flex-col lg:gap-3.5">
            <button
                v-for="item in navItems"
                :key="item.id"
                type="button"
                :aria-label="item.label"
                @click="navigateTo(item.id)"
                :class="[
                    'group relative flex h-11 w-11 items-center justify-center rounded-full transition-all duration-200 ease-out hover:scale-105 active:scale-95',
                    activeNav === item.id
                        ? 'bg-[#FF5A1F] text-white shadow-[0_6px_18px_rgba(255,90,31,0.42)]'
                        : 'bg-[#242424] text-[#9A9A9A] hover:bg-[#323232] hover:text-white hover:shadow-[0_6px_16px_rgba(0,0,0,0.28)]',
                ]"
            >
                <component
                    :is="item.icon"
                    :size="19"
                    :stroke-width="1.9"
                    class="transition-transform duration-200 ease-out group-hover:scale-110"
                />

                <span
                    class="pointer-events-none absolute left-1/2 top-[calc(100%+12px)] z-50 -translate-x-1/2 -translate-y-1 scale-95 whitespace-nowrap rounded-xl bg-[#18181B] px-3.5 py-2 text-xs font-semibold text-white opacity-0 shadow-[0_10px_24px_rgba(0,0,0,0.28)] ring-1 ring-white/10 transition-all duration-200 ease-out group-hover:scale-100 group-hover:opacity-100 max-lg:group-hover:translate-y-0 lg:left-[calc(100%+16px)] lg:top-1/2 lg:-translate-x-2 lg:-translate-y-1/2 lg:group-hover:translate-x-0"
                >
                    <span
                        class="hidden h-2 w-2 -translate-y-1/2 rotate-45 bg-[#18181B] lg:absolute lg:-left-1 lg:top-1/2 lg:block"
                    />
                    <span class="relative flex items-center gap-2">
                        <span
                            :class="[
                                'h-1.5 w-1.5 rounded-full transition-colors',
                                activeNav === item.id
                                    ? 'bg-[#FF5A1F]'
                                    : 'bg-white/40 group-hover:bg-[#FF5A1F]',
                            ]"
                        />
                        {{ item.label }}
                    </span>
                </span>
            </button>
        </nav>

        <div class="flex items-center lg:mt-auto lg:flex-col">
            <button
                type="button"
                aria-label="Logout"
                @click="handleLogout"
                class="group relative flex h-11 w-11 items-center justify-center rounded-full bg-[#242424] text-[#9A9A9A] transition-all duration-200 ease-out hover:scale-105 hover:bg-[#322220] hover:text-[#FF7847] hover:shadow-[0_6px_16px_rgba(255,90,31,0.22)] active:scale-95"
            >
                <LogOut
                    :size="19"
                    :stroke-width="1.9"
                    class="transition-transform duration-200 ease-out group-hover:translate-x-0.5"
                />

                <span
                    class="pointer-events-none absolute right-0 top-[calc(100%+12px)] z-50 -translate-y-1 scale-95 whitespace-nowrap rounded-xl bg-[#18181B] px-3.5 py-2 text-xs font-semibold text-white opacity-0 shadow-[0_10px_24px_rgba(0,0,0,0.28)] ring-1 ring-white/10 transition-all duration-200 ease-out group-hover:scale-100 group-hover:opacity-100 max-lg:group-hover:translate-y-0 lg:left-[calc(100%+16px)] lg:right-auto lg:top-1/2 lg:-translate-x-2 lg:-translate-y-1/2 lg:group-hover:translate-x-0"
                >
                    <span
                        class="hidden h-2 w-2 -translate-y-1/2 rotate-45 bg-[#18181B] lg:absolute lg:-left-1 lg:top-1/2 lg:block"
                    />
                    <span class="relative flex items-center gap-2">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#FF7847]" />
                        Logout
                    </span>
                </span>
            </button>
        </div>
    </aside>
</template>
