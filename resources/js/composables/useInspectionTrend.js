import { ref, computed } from 'vue';

export const CHART_SERIES = [
    {
        key: 'normal',
        isDefect: false,
        label: 'Kardus Normal',
        stationHint: 'PASS',
        color: '#10B981',
        pillBg: 'bg-emerald-50',
        pillText: 'text-emerald-700',
        dotClass: 'bg-emerald-500',
    },
    {
        key: 'biru',
        isDefect: true,
        defectClass: 'Kemasan Biru_FAIL',
        label: 'Kemasan Biru',
        stationHint: 'ST 1',
        color: '#2563EB',
        pillBg: 'bg-blue-50',
        pillText: 'text-blue-700',
        dotClass: 'bg-blue-600',
    },
    {
        key: 'segel',
        isDefect: true,
        defectClass: 'Segel Cacat_FAIL',
        label: 'Segel Cacat',
        stationHint: 'ST 2',
        color: '#F59E0B',
        pillBg: 'bg-amber-50',
        pillText: 'text-amber-700',
        dotClass: 'bg-amber-500',
    },
    {
        key: 'robek',
        isDefect: true,
        defectClass: 'Kemasan Robek_FAIL',
        label: 'Kemasan Robek',
        stationHint: 'ST 3',
        color: '#E11D48',
        pillBg: 'bg-rose-50',
        pillText: 'text-rose-700',
        dotClass: 'bg-rose-600',
    },
    {
        key: 'bocor',
        isDefect: true,
        defectClass: 'Kemasan Bocor_FAIL',
        label: 'Kemasan Bocor',
        stationHint: 'ST 4',
        color: '#FF5A1F',
        pillBg: 'bg-[#FFF3EE]',
        pillText: 'text-[#FF5A1F]',
        dotClass: 'bg-[#FF5A1F]',
    },
];

const MONTH_SHORT_ID = [
    'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
];

const MONTH_LONG_ID = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

function parseDateValue(raw) {
    if (!raw) return null;
    const normalized =
        typeof raw === 'string' && !raw.includes('T')
            ? raw.includes(' ')
                ? raw.replace(' ', 'T')
                : `${raw}T00:00:00`
            : raw;
    const d = new Date(normalized);
    return Number.isNaN(d.getTime()) ? null : d;
}

function pad2(n) {
    return String(n).padStart(2, '0');
}

function dayKey(d) {
    return `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
}

function monthKey(d) {
    return `${d.getFullYear()}-${pad2(d.getMonth() + 1)}`;
}

function resolveDefectKey(defect) {
    const cls = String(defect?.defect_class || '').toLowerCase();
    if (cls.includes('biru') || Number(defect?.station_no) === 1) return 'biru';
    if (cls.includes('segel') || Number(defect?.station_no) === 2) return 'segel';
    if (cls.includes('robek') || cls.includes('sobek') || Number(defect?.station_no) === 3) return 'robek';
    if (cls.includes('bocor') || Number(defect?.station_no) === 4) return 'bocor';
    return null;
}

export function useInspectionTrend(props) {
    const granularity = ref('daily');
    const now = new Date();
    const selectedYear = ref(now.getFullYear());
    const selectedMonth = ref(now.getMonth());
    const visibleSeries = ref({
        normal: true,
        biru: true,
        segel: true,
        bocor: true,
        robek: true,
    });

    const availableYears = computed(() => {
        const yearSet = new Set([new Date().getFullYear()]);
        for (const r of props.records || []) {
            const dt = parseDateValue(r?.inspected_at || r?.created_at);
            if (dt) yearSet.add(dt.getFullYear());
        }
        for (const s of props.dailyPassStats || []) {
            const dt = parseDateValue(s?.date);
            if (dt) yearSet.add(dt.getFullYear());
        }
        return Array.from(yearSet).sort((a, b) => a - b);
    });

    function createEmptyBucket(key, label, fullLabel) {
        return { key, label, fullLabel, normal: 0, biru: 0, segel: 0, bocor: 0, robek: 0 };
    }

    const seriesData = computed(() => {
        const parsedDefects = [];
        for (const rec of props.records || []) {
            const dt = parseDateValue(rec?.inspected_at || rec?.date_label);
            if (!dt) continue;
            const defects = Array.isArray(rec.defects) ? rec.defects : [];
            for (const defect of defects) {
                const dKey = resolveDefectKey(defect);
                if (dKey) parsedDefects.push({ date: dt, key: dKey });
            }
        }

        const parsedNormals = [];
        for (const st of props.dailyPassStats || []) {
            const dt = parseDateValue(st?.date);
            if (dt) parsedNormals.push({ date: dt, count: Number(st.passCartons || 0) });
        }

        const allDates = [
            ...parsedDefects.map((ev) => ev.date),
            ...parsedNormals.map((n) => n.date),
        ];

        let anchor = new Date();
        if (allDates.length > 0) {
            let maxTs = allDates[0].getTime();
            for (const d of allDates) {
                if (d.getTime() > maxTs) maxTs = d.getTime();
            }
            anchor = new Date(maxTs);
        }

        const buckets = new Map();

        if (granularity.value === 'daily') {
            const year = selectedYear.value;
            const month = selectedMonth.value;
            const daysInMonth = new Date(year, month + 1, 0).getDate();
            for (let day = 1; day <= daysInMonth; day += 1) {
                const d = new Date(year, month, day);
                const key = dayKey(d);
                buckets.set(
                    key,
                    createEmptyBucket(
                        key,
                        String(day),
                        `${day} ${MONTH_LONG_ID[month]} ${year}`,
                    ),
                );
            }
            for (const ev of parsedDefects) {
                const b = buckets.get(dayKey(ev.date));
                if (b) b[ev.key] += 1;
            }
            for (const n of parsedNormals) {
                const b = buckets.get(dayKey(n.date));
                if (b) b.normal += n.count;
            }
        } else if (granularity.value === 'monthly') {
            const endMonth = new Date(anchor.getFullYear(), anchor.getMonth(), 1);
            for (let i = 11; i >= 0; i -= 1) {
                const d = new Date(endMonth.getFullYear(), endMonth.getMonth() - i, 1);
                const key = monthKey(d);
                const yrShort = String(d.getFullYear()).slice(-2);
                buckets.set(
                    key,
                    createEmptyBucket(
                        key,
                        `${MONTH_SHORT_ID[d.getMonth()]} '${yrShort}`,
                        `${MONTH_LONG_ID[d.getMonth()]} ${d.getFullYear()}`,
                    ),
                );
            }
            for (const ev of parsedDefects) {
                const b = buckets.get(monthKey(ev.date));
                if (b) b[ev.key] += 1;
            }
            for (const n of parsedNormals) {
                const b = buckets.get(monthKey(n.date));
                if (b) b.normal += n.count;
            }
        } else {
            for (const y of availableYears.value) {
                const key = String(y);
                buckets.set(key, createEmptyBucket(key, key, `Tahun ${key}`));
            }
            for (const ev of parsedDefects) {
                const b = buckets.get(String(ev.date.getFullYear()));
                if (b) b[ev.key] += 1;
            }
            for (const n of parsedNormals) {
                const b = buckets.get(String(n.date.getFullYear()));
                if (b) b.normal += n.count;
            }
        }

        return Array.from(buckets.values());
    });

    const seriesTotals = computed(() => {
        const totals = { normal: 0, biru: 0, segel: 0, bocor: 0, robek: 0 };
        for (const pt of seriesData.value) {
            totals.normal += pt.normal;
            totals.biru += pt.biru;
            totals.segel += pt.segel;
            totals.bocor += pt.bocor;
            totals.robek += pt.robek;
        }
        return totals;
    });

    function toggleSeries(key) {
        const activeCount = CHART_SERIES.filter((s) => visibleSeries.value[s.key]).length;
        if (visibleSeries.value[key] && activeCount <= 1) return;
        visibleSeries.value[key] = !visibleSeries.value[key];
    }

    return {
        granularity,
        selectedYear,
        selectedMonth,
        availableYears,
        chartSeries: CHART_SERIES,
        seriesData,
        visibleSeries,
        seriesTotals,
        toggleSeries,
    };
}
