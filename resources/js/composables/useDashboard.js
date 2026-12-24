import { ref, computed, watch } from 'vue';
import { useInspectionData } from './useInspectionData';
import { useNavigation } from './useNavigation';

export function useDashboard() {
    const {
        dailyPassStats,
        failCartonLogs,
        selectedId,
        activeCapture,
        cartonStats,
        filteredFailCartons,
        storageStatus,
        notifyStorageLow,
        notifyOnFail,
        dbConnected,
        dbError,
        isLoading,
        selectCapture,
        openJsonModal,
        persistSettings,
    } = useInspectionData();

    const { navigateTo } = useNavigation();

    const selectedStationNo = ref(1);
    const brokenCam1 = ref(false);
    const zoomedView = ref(null);

    function pickDefaultStation(carton) {
        if (!carton || !Array.isArray(carton.stations) || carton.stations.length === 0) {
            return 1;
        }
        const firstFail = carton.stations.find((s) => s.status === 'FAIL');
        return firstFail ? firstFail.station_no : carton.stations[0].station_no;
    }

    watch(
        () => activeCapture.value?.id,
        (nextId, prevId) => {
            if (nextId === prevId && prevId !== undefined) return;
            selectedStationNo.value = pickDefaultStation(activeCapture.value);
            brokenCam1.value = false;
        },
        { immediate: true },
    );

    watch(selectedStationNo, () => {
        brokenCam1.value = false;
    });

    function getDateKeyOffset(daysOffset = 0) {
        const dt = new Date();
        dt.setDate(dt.getDate() + daysOffset);
        const y = dt.getFullYear();
        const m = String(dt.getMonth() + 1).padStart(2, '0');
        const d = String(dt.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function getTodayDateKey() {
        return getDateKeyOffset(0);
    }

    function formatDeltaMeta(todayVal, yesterdayVal) {
        if (yesterdayVal === 0 && todayVal === 0) {
            return { deltaLabel: '0%', deltaTone: 'flat' };
        }
        if (yesterdayVal === 0 && todayVal > 0) {
            return { deltaLabel: '+100%', deltaTone: 'up' };
        }
        const pct = Math.round(((todayVal - yesterdayVal) / yesterdayVal) * 100);
        if (pct > 0) return { deltaLabel: `+${pct}%`, deltaTone: 'up' };
        if (pct < 0) return { deltaLabel: `${pct}%`, deltaTone: 'down' };
        return { deltaLabel: '0%', deltaTone: 'flat' };
    }

    const todayDateLabel = computed(() => {
        const now = new Date();
        return now.toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });
    });

    const todayFailCartons = computed(() => {
        const todayKey = getTodayDateKey();
        return filteredFailCartons.value.filter(
            (carton) => String(carton.inspected_at || '').slice(0, 10) === todayKey,
        );
    });

    const todayCartonStats = computed(() => {
        const todayKey = getTodayDateKey();
        const todayPassRow = (dailyPassStats.value || []).find((row) => row.date === todayKey);
        const passCartons = Number(todayPassRow?.passCartons ?? 0);
        const failCartons = (failCartonLogs.value || []).filter(
            (carton) => String(carton.inspected_at || '').slice(0, 10) === todayKey,
        ).length;
        const totalCartons = passCartons + failCartons;
        const passRate = totalCartons > 0 ? Math.round((passCartons / totalCartons) * 100) : 0;

        return {
            totalCartons,
            passCartons,
            failCartons,
            passRate,
        };
    });

    function buildSmoothWavePaths(values) {
        const width = 120;
        const height = 44;
        const padTop = 8;
        const padBottom = 5;
        const raw = (values || []).map((v) => Math.max(0, Number(v) || 0));
        const max = Math.max(...raw, 0);
        const n = raw.length;

        if (n < 2 || max === 0) {
            const flatY = height - padBottom;
            return {
                line: `M 0 ${flatY} L ${width} ${flatY}`,
                area: `M 0 ${flatY} L ${width} ${flatY} L ${width} ${height} L 0 ${height} Z`,
            };
        }

        const usableH = height - padTop - padBottom;
        const coords = raw.map((v, idx) => ({
            x: (idx / (n - 1)) * width,
            y: padTop + usableH - (v / max) * usableH,
        }));

        let line = `M ${coords[0].x.toFixed(2)} ${coords[0].y.toFixed(2)}`;
        for (let i = 0; i < coords.length - 1; i += 1) {
            const p0 = coords[Math.max(0, i - 1)];
            const p1 = coords[i];
            const p2 = coords[i + 1];
            const p3 = coords[Math.min(coords.length - 1, i + 2)];

            const cp1x = p1.x + (p2.x - p0.x) / 6;
            const cp1y = Math.min(height - padBottom, Math.max(padTop, p1.y + (p2.y - p0.y) / 6));
            const cp2x = p2.x - (p3.x - p1.x) / 6;
            const cp2y = Math.min(height - padBottom, Math.max(padTop, p2.y - (p3.y - p1.y) / 6));

            line += ` C ${cp1x.toFixed(2)} ${cp1y.toFixed(2)}, ${cp2x.toFixed(2)} ${cp2y.toFixed(2)}, ${p2.x.toFixed(2)} ${p2.y.toFixed(2)}`;
        }

        const area = `${line} L ${width} ${height} L 0 ${height} Z`;
        return { line, area };
    }

    const todayDefectSummary = computed(() => {
        const todayKey = getTodayDateKey();
        const yesterdayKey = getDateKeyOffset(-1);
        const counts = { biru: 0, segel: 0, robek: 0, bocor: 0 };
        const prevCounts = { biru: 0, segel: 0, robek: 0, bocor: 0 };
        const bucketCount = 8;
        const series = {
            total: Array(bucketCount).fill(0),
            biru: Array(bucketCount).fill(0),
            segel: Array(bucketCount).fill(0),
            robek: Array(bucketCount).fill(0),
            bocor: Array(bucketCount).fill(0),
        };

        const todayLogs = [];
        for (const carton of failCartonLogs.value || []) {
            const dateKey = String(carton.inspected_at || '').slice(0, 10);
            if (dateKey === todayKey) {
                todayLogs.push(carton);
            } else if (dateKey === yesterdayKey) {
                for (const defect of carton.defects || []) {
                    const cls = String(defect.defect_class || '').toLowerCase();
                    if (cls.includes('biru') || Number(defect.station_no) === 1) prevCounts.biru += 1;
                    else if (cls.includes('segel') || Number(defect.station_no) === 2) prevCounts.segel += 1;
                    else if (cls.includes('robek') || cls.includes('sobek') || Number(defect.station_no) === 3) prevCounts.robek += 1;
                    else if (cls.includes('bocor') || Number(defect.station_no) === 4) prevCounts.bocor += 1;
                }
            }
        }

        const timestamps = todayLogs
            .map((carton) => Date.parse(carton.inspected_at || ''))
            .filter((ts) => Number.isFinite(ts));

        const minTs = timestamps.length > 0 ? Math.min(...timestamps) : 0;
        const maxTs = timestamps.length > 0 ? Math.max(...timestamps) : 0;
        const spanTs = maxTs - minTs;

        for (const carton of todayLogs) {
            const ts = Date.parse(carton.inspected_at || '');
            let bucketIdx = bucketCount - 1;
            if (Number.isFinite(ts) && spanTs > 0) {
                bucketIdx = Math.min(
                    bucketCount - 1,
                    Math.max(0, Math.floor(((ts - minTs) / spanTs) * bucketCount)),
                );
            }

            for (const defect of carton.defects || []) {
                const cls = String(defect.defect_class || '').toLowerCase();
                let key = null;
                if (cls.includes('biru') || Number(defect.station_no) === 1) key = 'biru';
                else if (cls.includes('segel') || Number(defect.station_no) === 2) key = 'segel';
                else if (cls.includes('robek') || cls.includes('sobek') || Number(defect.station_no) === 3) key = 'robek';
                else if (cls.includes('bocor') || Number(defect.station_no) === 4) key = 'bocor';

                if (key) {
                    counts[key] += 1;
                    series[key][bucketIdx] += 1;
                    series.total[bucketIdx] += 1;
                }
            }
        }

        const total = counts.biru + counts.segel + counts.robek + counts.bocor;
        const prevTotal = prevCounts.biru + prevCounts.segel + prevCounts.robek + prevCounts.bocor;
        const totalWave = buildSmoothWavePaths(series.total);
        const totalDelta = formatDeltaMeta(total, prevTotal);

        return {
            total,
            deltaLabel: totalDelta.deltaLabel,
            deltaTone: totalDelta.deltaTone,
            waveArea: totalWave.area,
            waveLine: totalWave.line,
            items: [
                {
                    key: 'biru',
                    label: 'Biru Anomali',
                    stationNo: 1,
                    count: counts.biru,
                    ...formatDeltaMeta(counts.biru, prevCounts.biru),
                    accentColor: '#2563EB',
                    ...(() => {
                        const w = buildSmoothWavePaths(series.biru);
                        return { waveArea: w.area, waveLine: w.line };
                    })(),
                },
                {
                    key: 'segel',
                    label: 'Segel Cacat',
                    stationNo: 2,
                    count: counts.segel,
                    ...formatDeltaMeta(counts.segel, prevCounts.segel),
                    accentColor: '#F59E0B',
                    ...(() => {
                        const w = buildSmoothWavePaths(series.segel);
                        return { waveArea: w.area, waveLine: w.line };
                    })(),
                },
                {
                    key: 'robek',
                    label: 'Sobek',
                    stationNo: 3,
                    count: counts.robek,
                    ...formatDeltaMeta(counts.robek, prevCounts.robek),
                    accentColor: '#E11D48',
                    ...(() => {
                        const w = buildSmoothWavePaths(series.robek);
                        return { waveArea: w.area, waveLine: w.line };
                    })(),
                },
                {
                    key: 'bocor',
                    label: 'Bocor',
                    stationNo: 4,
                    count: counts.bocor,
                    ...formatDeltaMeta(counts.bocor, prevCounts.bocor),
                    accentColor: '#FF5A1F',
                    ...(() => {
                        const w = buildSmoothWavePaths(series.bocor);
                        return { waveArea: w.area, waveLine: w.line };
                    })(),
                },
            ],
        };
    });

    const latestStations = computed(() => {
        const logs = Array.isArray(failCartonLogs.value) ? failCartonLogs.value : [];
        return [1, 2, 3, 4].map((stationNo) => {
            let latestWithImage = null;
            let latestAny = null;

            for (const carton of logs) {
                const stations = Array.isArray(carton?.stations) ? carton.stations : [];
                const found = stations.find((s) => Number(s.station_no) === stationNo);
                if (!found) continue;

                const enriched = {
                    ...found,
                    carton_id: found.carton_id || carton.id,
                    inference_ms: carton.inference_ms ?? 0,
                };
                if (!latestAny) latestAny = enriched;
                if (found.cam1_image_path) {
                    latestWithImage = enriched;
                    break;
                }
            }

            if (latestWithImage) return latestWithImage;
            if (latestAny) return latestAny;
            return {
                id: `empty-st-${stationNo}`,
                carton_id: activeCapture.value?.id || '-',
                station_no: stationNo,
                station_name: `Station ${stationNo}`,
                status: 'PASS',
                cam1_image_path: null,
                captured_at: null,
                timestamp: '-',
                inference_ms: activeCapture.value?.inference_ms ?? 0,
                defects: [],
            };
        });
    });

    const activeStation = computed(() => {
        return (
            latestStations.value.find((s) => s.station_no === selectedStationNo.value) ||
            latestStations.value[0] ||
            null
        );
    });

    watch(
        () => activeStation.value?.cam1_image_path,
        () => {
            brokenCam1.value = false;
        },
    );

    const zoomedImageBroken = computed(() => {
        if (zoomedView.value === 'cam1') return brokenCam1.value;
        return false;
    });

    const zoomedImagePath = computed(() => {
        if (!activeStation.value) return '';
        if (zoomedView.value === 'cam1') return activeStation.value.cam1_image_path || '';
        return '';
    });

    function handleSelectCapture(id) {
        selectCapture(id);
        brokenCam1.value = false;
    }

    function selectStation(stationNo) {
        selectedStationNo.value = stationNo;
    }

    function openZoom(view) {
        if (view === 'cam1' && !activeStation.value?.cam1_image_path) return;
        zoomedView.value = view;
    }

    function closeZoom() {
        zoomedView.value = null;
    }

    function goToHistory() {
        navigateTo('history');
    }

    function goToSettings() {
        navigateTo('settings');
    }

    return {
        selectedId,
        activeCapture,
        latestStations,
        activeStation,
        selectedStationNo,
        cartonStats,
        todayCartonStats,
        todayDefectSummary,
        filteredFailCartons,
        todayFailCartons,
        todayDateLabel,
        storageStatus,
        notifyStorageLow,
        notifyOnFail,
        dbConnected,
        dbError,
        isLoading,
        brokenCam1,
        zoomedView,
        zoomedImageBroken,
        zoomedImagePath,
        handleSelectCapture,
        selectStation,
        openZoom,
        closeZoom,
        openJsonModal,
        persistSettings,
        goToHistory,
        goToSettings,
    };
}
