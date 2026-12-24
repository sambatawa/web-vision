import { ref, computed } from 'vue';

const STORAGE_KEY = 'iv-theme';
const theme = ref('light');
let initialized = false;

function applyThemeToDom(mode) {
    if (typeof document === 'undefined') return;
    const dark = mode === 'dark';
    document.documentElement.classList.toggle('dark', dark);
    document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
}

export function initTheme() {
    if (initialized || typeof window === 'undefined') return;
    initialized = true;

    let initial = 'light';
    try {
        const stored = window.localStorage.getItem(STORAGE_KEY);
        if (stored === 'dark' || stored === 'light') {
            initial = stored;
        } else if (
            window.matchMedia &&
            window.matchMedia('(prefers-color-scheme: dark)').matches
        ) {
            initial = 'dark';
        }
    } catch {
        initial = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
    }

    theme.value = initial;
    applyThemeToDom(initial);
}

export function useTheme() {
    initTheme();

    const isDark = computed(() => theme.value === 'dark');

    function setTheme(mode) {
        const next = mode === 'dark' ? 'dark' : 'light';
        theme.value = next;
        applyThemeToDom(next);
        try {
            window.localStorage.setItem(STORAGE_KEY, next);
        } catch {}
    }

    function toggleTheme() {
        setTheme(theme.value === 'dark' ? 'light' : 'dark');
    }

    return {
        theme,
        isDark,
        setTheme,
        toggleTheme,
    };
}
