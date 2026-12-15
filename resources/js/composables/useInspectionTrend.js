import { ref, computed, onMounted, onBeforeUnmount } from 'vue';

export const granularityOptions = [
    { key: 'daily', label: 'Per Hari' },
    { key: 'monthly', label: 'Per Bulan' },
    { key: 'yearly', label: 'Per Tahun' },
];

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
    const cls = (defect?.defect_class || '').toLowerCase();
    if (cls.includes('biru') || Number(defect?.station_no) === 1) return 'biru';
    if (cls.includes('segel') || Number(defect?.station_no) === 2) return 'segel';
    if (cls.includes('robek') || Number(defect?.station_no) === 3) return 'robek';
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
    const hoveredIndex = ref(null);

    const monthOptions = MONTH_LONG_ID.map((label, index) => ({ value: index, label }));

    const availableYears = computed(() => {
        const currentYear = new Date().getFullYear();
        let minYear = Math.min(currentYear - 2, selectedYear.value);

        for (const rec of props.records || []) {
            const dt = parseDateValue(rec?.inspected_at || rec?.date_label);
            if (!dt) continue;
            const y = dt.getFullYear();
            if (y < minYear) minYear = y;
        }
        for (const st of props.dailyPassStats || []) {
            const dt = parseDateValue(st?.date);
            if (!dt) continue;
            const y = dt.getFullYear();
            if (y < minYear) minYear = y;
        }

        const years = [];
        for (let y = minYear; y <= currentYear; y++) {
            years.push(y);
        }
        return years;
    });

    const canGoNextMonth = computed(() => {
        const currentYear = new Date().getFullYear();
        return selectedYear.value < currentYear || selectedMonth.value < 11;
    });

    function prevMonth() {
        hoveredIndex.value = null;
        if (selectedMonth.value === 0) {
            selectedMonth.value = 11;
            selectedYear.value -= 1;
        } else {
            selectedMonth.value -= 1;
        }
    }

    function nextMonth() {
        if (!canGoNextMonth.value) return;
        hoveredIndex.value = null;
        if (selectedMonth.value === 11) {
            selectedMonth.value = 0;
            selectedYear.value += 1;
        } else {
            selectedMonth.value += 1;
        }
    }

    const chartContainerRef = ref(null);
    const containerWidth = ref(960);
    let resizeObserver = null;

    onMounted(() => {
        const el = chartContainerRef.value;
        if (!el) return;
        const updateWidth = () => {
            if (el.clientWidth > 0) {
                containerWidth.value = el.clientWidth;
            }
        };
        updateWidth();

        if (typeof ResizeObserver !== 'undefined') {
            resizeObserver = new ResizeObserver(updateWidth);
            resizeObserver.observe(el);
        } else {
            window.addEventListener('resize', updateWidth);
        }
    });

    onBeforeUnmount(() => {
        if (resizeObserver) {
            resizeObserver.disconnect();
            resizeObserver = null;
        }
    });

    const PAD = { top: 18, right: 20, bottom: 34, left: 40 };
    const svgHeight = 235;
    const svgWidth = computed(() => Math.max(320, Math.round(containerWidth.value)));
    const plotWidth = computed(() => Math.max(120, svgWidth.value - PAD.left - PAD.right));
    const plotHeight = svgHeight - PAD.top - PAD.bottom;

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
            for (let day = 1; day <= daysInMonth; day++) {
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
            for (let i = 11; i >= 0; i--) {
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
            const maxYear = anchor.getFullYear();
            let minYear = maxYear - 4;
            for (const d of allDates) {
                if (d.getFullYear() < minYear) minYear = d.getFullYear();
            }
            for (let y = minYear; y <= maxYear; y++) {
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

    const yMax = computed(() => {
        let peak = 0;
        for (const pt of seriesData.value) {
            for (const s of CHART_SERIES) {
                if (visibleSeries.value[s.key] && pt[s.key] > peak) {
                    peak = pt[s.key];
                }
            }
        }
        if (peak <= 4) return 4;
        if (peak <= 8) return 8;
        return Math.ceil(peak / 4) * 4;
    });

    const yTicks = computed(() => {
        const maxVal = yMax.value;
        const ticks = [];
        for (let i = 0; i <= 4; i++) {
            const val = Math.round((maxVal / 4) * i);
            const y = PAD.top + plotHeight - (val / maxVal) * plotHeight;
            ticks.push({ val, y });
        }
        return ticks;
    });

    const plottedPoints = computed(() => {
        const list = seriesData.value;
        const count = list.length;
        const maxVal = yMax.value;
        const pw = plotWidth.value;

        return list.map((item, idx) => {
            const x = count <= 1 ? PAD.left + pw / 2 : PAD.left + (idx / (count - 1)) * pw;
            const yMap = {};
            for (const s of CHART_SERIES) {
                yMap[s.key] = PAD.top + plotHeight - (item[s.key] / maxVal) * plotHeight;
            }
            return { ...item, idx, x, yMap };
        });
    });

    function buildSmoothPath(points, seriesKey) {
        if (!points.length) return '';
        if (points.length === 1) return `M ${points[0].x} ${points[0].yMap[seriesKey]}`;

        const n = points.length;
        const xs = points.map((p) => p.x);
        const ys = points.map((p) => p.yMap[seriesKey]);
        const deltas = [];
        for (let i = 0; i < n - 1; i++) {
            deltas.push((ys[i + 1] - ys[i]) / Math.max(1e-6, xs[i + 1] - xs[i]));
        }

        const m = new Array(n).fill(0);
        m[0] = deltas[0];
        m[n - 1] = deltas[n - 2];
        for (let i = 1; i < n - 1; i++) {
            m[i] = deltas[i - 1] * deltas[i] <= 0 ? 0 : (deltas[i - 1] + deltas[i]) / 2;
        }

        for (let i = 0; i < n - 1; i++) {
            if (deltas[i] === 0) {
                m[i] = 0;
                m[i + 1] = 0;
            } else {
                const a = m[i] / deltas[i];
                const b = m[i + 1] / deltas[i];
                const norm = Math.hypot(a, b);
                if (norm > 3) {
                    const t = 3 / norm;
                    m[i] = t * a * deltas[i];
                    m[i + 1] = t * b * deltas[i];
                }
            }
        }

        let d = `M ${xs[0].toFixed(2)} ${ys[0].toFixed(2)}`;
        for (let i = 0; i < n - 1; i++) {
            const dx = (xs[i + 1] - xs[i]) / 3;
            const cp1x = xs[i] + dx;
            const cp1y = Math.min(PAD.top + plotHeight, Math.max(PAD.top, ys[i] + m[i] * dx));
            const cp2x = xs[i + 1] - dx;
            const cp2y = Math.min(
                PAD.top + plotHeight,
                Math.max(PAD.top, ys[i + 1] - m[i + 1] * dx),
            );
            d += ` C ${cp1x.toFixed(2)} ${cp1y.toFixed(2)}, ${cp2x.toFixed(2)} ${cp2y.toFixed(2)}, ${xs[i + 1].toFixed(2)} ${ys[i + 1].toFixed(2)}`;
        }
        return d;
    }

    const seriesPaths = computed(() => {
        const map = {};
        for (const s of CHART_SERIES) {
            map[s.key] = buildSmoothPath(plottedPoints.value, s.key);
        }
        return map;
    });

    const seriesAreaPaths = computed(() => {
        const pts = plottedPoints.value;
        const map = {};
        if (!pts.length) return map;
        const baseY = PAD.top + plotHeight;
        const lastX = pts[pts.length - 1].x.toFixed(2);
        const firstX = pts[0].x.toFixed(2);
        for (const s of CHART_SERIES) {
            const line = seriesPaths.value[s.key];
            map[s.key] = line
                ? `${line} L ${lastX} ${baseY.toFixed(2)} L ${firstX} ${baseY.toFixed(2)} Z`
                : '';
        }
        return map;
    });

    const normalAreaPath = computed(() => seriesAreaPaths.value.normal || '');

    const activePoint = computed(() => {
        if (hoveredIndex.value === null) return null;
        return plottedPoints.value[hoveredIndex.value] || null;
    });

    const tooltipStyle = computed(() => {
        if (!activePoint.value) return {};
        const leftPct = (activePoint.value.x / svgWidth.value) * 100;
        const clamped = Math.min(82, Math.max(18, leftPct));
        return { left: `${clamped}%` };
    });

    function shouldShowXLabel(idx, total) {
        if (total <= 12) return true;
        if (svgWidth.value >= 720) return true;
        if (idx === 0 || idx === total - 1) return true;
        if (svgWidth.value >= 520) return idx % 2 === 0;
        return idx % 5 === 0;
    }

    function getHoverHitWidth(total) {
        if (total <= 1) return plotWidth.value;
        return plotWidth.value / (total - 1);
    }

    function toggleSeries(key) {
        const activeCount = CHART_SERIES.filter((s) => visibleSeries.value[s.key]).length;
        if (visibleSeries.value[key] && activeCount <= 1) return;
        visibleSeries.value[key] = !visibleSeries.value[key];
    }

    return {
        chartContainerRef,
        granularity,
        granularityOptions,
        selectedYear,
        selectedMonth,
        monthOptions,
        availableYears,
        canGoNextMonth,
        prevMonth,
        nextMonth,
        chartSeries: CHART_SERIES,
        visibleSeries,
        seriesTotals,
        hoveredIndex,
        PAD,
        svgWidth,
        svgHeight,
        plotHeight,
        yTicks,
        plottedPoints,
        seriesPaths,
        seriesAreaPaths,
        normalAreaPath,
        activePoint,
        tooltipStyle,
        shouldShowXLabel,
        getHoverHitWidth,
        toggleSeries,
    };
}
