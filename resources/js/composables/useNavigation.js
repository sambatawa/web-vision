import { ref, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { Home, History, Settings } from 'lucide-vue-next';

export const navItems = [
    {
        id: 'home',
        component: 'Inspection/Dashboard',
        routeName: 'dashboard',
        label: 'Dashboard',
        subtitle: 'Packaging Checker',
        icon: Home,
    },
    {
        id: 'history',
        component: 'Inspection/History',
        routeName: 'history',
        label: 'Riwayat',
        subtitle: 'Inspection Log',
        icon: History,
    },
    {
        id: 'settings',
        component: 'Inspection/Settings',
        routeName: 'settings',
        label: 'Pengaturan',
        subtitle: 'Setting and Notification',
        icon: Settings,
    },
];

const logoutNotice = ref('');

export function useNavigation() {
    const page = usePage();

    const activeNav = computed(() => {
        const match = navItems.find((item) => item.component === page.component);
        return match ? match.id : 'home';
    });

    const currentNavMeta = computed(() => {
        return navItems.find((item) => item.id === activeNav.value) || navItems[0];
    });

    function navigateTo(navId) {
        const target = navItems.find((item) => item.id === navId);
        if (!target) return;
        if (target.id === activeNav.value) return;

        const targetUrl =
            typeof window !== 'undefined' && typeof window.route === 'function'
                ? window.route(target.routeName)
                : target.routeName === 'dashboard'
                  ? '/dashboard'
                  : target.routeName === 'history'
                    ? '/riwayat'
                    : '/pengaturan';

        router.visit(targetUrl, {
            preserveScroll: false,
            preserveState: true,
        });
    }

    function handleLogout() {
        if (page.props.auth?.user) {
            const logoutUrl =
                typeof window !== 'undefined' && typeof window.route === 'function'
                    ? window.route('logout')
                    : '/logout';
            router.post(logoutUrl);
            return;
        }

        logoutNotice.value = 'Sesi operator masih aktif (mode lokal).';
        setTimeout(() => {
            logoutNotice.value = '';
        }, 3000);
    }

    return {
        activeNav,
        navItems,
        currentNavMeta,
        logoutNotice,
        navigateTo,
        handleLogout,
    };
}
