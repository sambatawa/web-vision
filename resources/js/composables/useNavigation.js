import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { Home, History, Settings, Users } from 'lucide-vue-next';
import { useLocale } from './useLocale';
import { startPageLoading } from './usePageTransition';
import { stopRealtimeSync } from './useInspectionData';

const navDefinitions = [
    {
        id: 'home',
        component: 'Inspection/Dashboard',
        routeName: 'dashboard',
        labelKey: 'nav.home',
        subtitleKey: 'nav.homeSubtitle',
        icon: Home,
        adminOnly: false,
    },
    {
        id: 'history',
        component: 'Inspection/History',
        routeName: 'history',
        labelKey: 'nav.history',
        subtitleKey: 'nav.historySubtitle',
        icon: History,
        adminOnly: false,
    },
    {
        id: 'users',
        component: 'Inspection/Users',
        routeName: 'users.index',
        labelKey: 'nav.users',
        subtitleKey: 'nav.usersSubtitle',
        icon: Users,
        adminOnly: true,
    },
    {
        id: 'settings',
        component: 'Inspection/Settings',
        routeName: 'settings',
        labelKey: 'nav.settings',
        subtitleKey: 'nav.settingsSubtitle',
        icon: Settings,
        adminOnly: false,
    },
];

export function useNavigation() {
    const page = usePage();
    const { t } = useLocale();

    const isAdmin = computed(() => Boolean(page.props.auth?.user?.is_admin));

    const allNavItems = computed(() =>
        navDefinitions.map((item) => ({
            ...item,
            label: t(item.labelKey),
            subtitle: t(item.subtitleKey),
        })),
    );

    const navItems = computed(() =>
        allNavItems.value.filter((item) => !item.adminOnly || isAdmin.value),
    );

    const activeNav = computed(() => {
        const match = allNavItems.value.find((item) => item.component === page.component);
        return match ? match.id : 'home';
    });

    const currentNavMeta = computed(() => {
        return allNavItems.value.find((item) => item.id === activeNav.value) || allNavItems.value[0];
    });

    function navigateTo(navId) {
        const target = navItems.value.find((item) => item.id === navId);
        if (!target) return;
        if (target.id === activeNav.value) return;

        const fallbackMap = {
            dashboard: '/dashboard',
            history: '/riwayat',
            'users.index': '/pengguna',
            settings: '/pengaturan',
        };

        const targetUrl =
            typeof window !== 'undefined' && typeof window.route === 'function'
                ? window.route(target.routeName)
                : fallbackMap[target.routeName] || '/dashboard';

        router.visit(targetUrl, {
            preserveScroll: false,
            preserveState: true,
        });
    }

    function handleLogout() {
        const logoutUrl =
            typeof window !== 'undefined' && typeof window.route === 'function'
                ? window.route('logout')
                : '/logout';
        stopRealtimeSync({ resetState: true });
        startPageLoading();
        setTimeout(() => router.post(logoutUrl), 650);
    }

    return {
        isAdmin,
        activeNav,
        navItems,
        currentNavMeta,
        navigateTo,
        handleLogout,
    };
}
