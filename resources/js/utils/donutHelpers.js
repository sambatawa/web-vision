export function buildDonutMetrics(items, options = {}) {
    const {
        radius = 44,
        strokeWidth = 11,
        gapPadding = 6,
    } = options;

    const circumference = 2 * Math.PI * radius;
    const safeItems = Array.isArray(items) ? items : [];
    const total = safeItems.reduce((sum, item) => sum + Number(item?.count ?? 0), 0);
    const active = safeItems.filter((item) => Number(item?.count ?? 0) > 0);
    const segments = [];

    if (active.length === 1 && total > 0) {
        segments.push({
            ...active[0],
            dash: circumference,
            offset: 0,
        });
    } else if (active.length > 1 && total > 0) {
        const gapArc = strokeWidth + gapPadding;
        const totalGap = active.length * gapArc;
        const usableArc = Math.max(20, circumference - totalGap);

        const lengths = active.map((item) =>
            Math.max(4, (Number(item.count) / total) * usableArc),
        );
        const sumLen = lengths.reduce((a, b) => a + b, 0);
        const scale = usableArc / sumLen;

        let cursor = gapArc / 2;
        active.forEach((item, idx) => {
            const segLen = Math.max(2, lengths[idx] * scale);
            segments.push({
                ...item,
                dash: segLen,
                offset: -cursor,
            });
            cursor += segLen + gapArc;
        });
    }

    return {
        radius,
        strokeWidth,
        circumference,
        total,
        items: safeItems,
        segments,
    };
}
