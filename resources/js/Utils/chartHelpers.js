export function buildViewsChartGeometry(
    series = [],
    {
        width = 760,
        height = 220,
        padLeft = 36,
        padRight = 16,
        padTop = 18,
        padBottom = 28,
    } = {}
) {
    const plotWidth = width - padLeft - padRight;
    const plotHeight = height - padTop - padBottom;
    const maxVal = Math.max(4, ...series.map((d) => d.views || 0));
    const yTicks = [0, Math.ceil(maxVal / 2), maxVal];

    const points = series.map((item, idx) => {
        const x =
            series.length <= 1
                ? padLeft + plotWidth / 2
                : padLeft + (idx / (series.length - 1)) * plotWidth;
        const y =
            padTop + plotHeight - ((item.views || 0) / maxVal) * plotHeight;
        return { ...item, x, y, idx };
    });

    const toPath = (pts) =>
        pts
            .map(
                (p, i) =>
                    `${i === 0 ? "M" : "L"} ${p.x.toFixed(1)} ${p.y.toFixed(1)}`
            )
            .join(" ");

    const linePath = points.length > 0 ? toPath(points) : "";
    const baselineY = (padTop + plotHeight).toFixed(1);
    const areaPath =
        points.length > 0
            ? `${linePath} L ${points[points.length - 1].x.toFixed(1)} ${baselineY} L ${points[0].x.toFixed(1)} ${baselineY} Z`
            : "";

    const activeLinePaths = [];
    if (points.length > 1) {
        let currentRun = [];
        for (let i = 1; i < points.length; i++) {
            const prev = points[i - 1];
            const curr = points[i];
            const isElevated = (prev.views || 0) > 0 || (curr.views || 0) > 0;
            if (isElevated) {
                if (currentRun.length === 0) {
                    currentRun.push(prev);
                }
                currentRun.push(curr);
            } else if (currentRun.length > 0) {
                activeLinePaths.push(toPath(currentRun));
                currentRun = [];
            }
        }
        if (currentRun.length > 0) {
            activeLinePaths.push(toPath(currentRun));
        }
    }

    const labelStep =
        series.length <= 8
            ? 1
            : series.length <= 15
              ? 2
              : series.length <= 24
                ? 3
                : 4;

    return {
        width,
        height,
        padLeft,
        padRight,
        padTop,
        padBottom,
        plotWidth,
        plotHeight,
        maxVal,
        yTicks,
        points,
        linePath,
        areaPath,
        activeLinePaths,
        labelStep,
        lastPoint: points.length > 0 ? points[points.length - 1] : null,
    };
}
