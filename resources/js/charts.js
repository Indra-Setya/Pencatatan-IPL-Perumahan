import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';
import ChartDataLabels from 'chartjs-plugin-datalabels';

Chart.register(
    BarController,
    BarElement,
    LineController,
    LineElement,
    PointElement,
    DoughnutController,
    ArcElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend,
    ChartDataLabels,
);

let themeChecker = () => false;
let forceLightCharts = false;

const isDarkChart = () => (forceLightCharts ? false : themeChecker());

export function applyThemeToCharts(forceLight = false) {
    forceLightCharts = forceLight;
    const dark = isDarkChart();
    const tickColor = dark ? '#94A8A0' : '#52606D';
    const labelStrongColor = dark ? '#E2EFE9' : '#0F172A';
    const gridColor = dark ? '#1F352D' : '#EEF4F1';
    const zeroGridColor = dark ? '#4B6B60' : '#94A3B8';
    const legendColor = dark ? '#CBD8D2' : '#334155';

    Chart.defaults.color = tickColor;

    Object.values(Chart.instances || {}).forEach((chart) => {
        const opts = chart?.config?.options || chart?.options;
        if (!chart || !opts) {
            return;
        }
        if (opts.plugins?.legend?.labels) {
            opts.plugins.legend.labels.color = legendColor;
        }
        if (opts.plugins?.datalabels && typeof opts.plugins.datalabels.color === 'string') {
            if (opts.plugins.datalabels.color !== '#FFFFFF') {
                opts.plugins.datalabels.color = labelStrongColor;
            }
        }
        Object.values(opts.scales || {}).forEach((scale) => {
            if (!scale) {
                return;
            }
            if (scale.ticks) {
                scale.ticks.color = tickColor;
            }
            if (scale.grid && scale.grid.display !== false) {
                if (typeof scale.grid.color === 'function') {
                    scale.grid.color = (ctx) => (ctx?.tick?.value === 0 ? zeroGridColor : gridColor);
                } else {
                    scale.grid.color = gridColor;
                }
            }
        });
        chart.update('none');
    });
}

export function initCharts({ formatRupiah, formatCompactRupiah, observeWhenVisible, isDarkModeActive }) {
    themeChecker = isDarkModeActive;

    Chart.defaults.font.family = "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif";
    Chart.defaults.color = '#52606D';
    const isMobile = window.matchMedia('(max-width: 639px)').matches;
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const chartAnimation = prefersReducedMotion
        ? false
        : {
              duration: isMobile ? 650 : 850,
              easing: 'easeOutQuart',
              delay: (ctx) => {
                  if (ctx.type !== 'data' || ctx.mode !== 'default') {
                      return 0;
                  }
                  return Math.min(ctx.dataIndex * (isMobile ? 45 : 70) + ctx.datasetIndex * 40, 320);
              },
          };

    const mountChart = (canvas, instant = false) => {
        if (canvas.dataset.chartRendered === '1') {
            return;
        }
        canvas.dataset.chartRendered = '1';

        const type = canvas.dataset.chart;
        const isEagerPrintChart = instant || canvas.dataset.eagerChart === '1';
        const effectiveAnimation = isEagerPrintChart ? false : chartAnimation;

        if (type === 'cashflow') {
            const payload = JSON.parse(canvas.dataset.payload || '{}');
            const income = payload.income || [];
            const expense = payload.expense || [];
            const maxVal = Math.max(...income, ...expense, 100000);

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: payload.labels || [],
                    datasets: [
                        {
                            label: 'Pemasukan IPL',
                            data: income,
                            backgroundColor: '#10B981',
                            hoverBackgroundColor: '#059669',
                            borderRadius: isMobile ? 5 : 7,
                            borderSkipped: false,
                            barPercentage: 0.82,
                            categoryPercentage: isMobile ? 0.78 : 0.7,
                        },
                        {
                            label: 'Pengeluaran Kas',
                            data: expense,
                            backgroundColor: '#FB923C',
                            hoverBackgroundColor: '#EA580C',
                            borderRadius: isMobile ? 5 : 7,
                            borderSkipped: false,
                            barPercentage: 0.82,
                            categoryPercentage: isMobile ? 0.78 : 0.7,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: effectiveAnimation,
                    layout: { padding: { top: isMobile ? 16 : 20, right: 6, left: 2, bottom: 0 } },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#047857',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: (ctx) => ` ${ctx.dataset.label}: ${formatRupiah(ctx.parsed.y)}`,
                            },
                        },
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            offset: 2,
                            padding: 0,
                            clamp: true,
                            display: 'auto',
                            color: (ctx) => {
                                const dark = isDarkChart();
                                return ctx?.datasetIndex === 0 ? (dark ? '#34D399' : '#047857') : dark ? '#FB923C' : '#C2410C';
                            },
                            font: { family: "'JetBrains Mono', monospace", size: isMobile ? 8 : 9, weight: '700' },
                            formatter: (val) => (val > 0 ? formatCompactRupiah(val).replace('Rp ', '') : ''),
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: isMobile ? 10 : 12, weight: '600' }, color: '#334155' },
                        },
                        y: {
                            beginAtZero: true,
                            suggestedMax: maxVal * 1.22,
                            grid: { color: '#E8F0EC', drawTicks: false },
                            border: { display: false },
                            ticks: {
                                padding: isMobile ? 4 : 8,
                                maxTicksLimit: isMobile ? 5 : 7,
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9.5 : 11 },
                                callback: (val) => formatCompactRupiah(val),
                            },
                        },
                    },
                },
            });
        } else if (type === 'monthly-allocated-balance') {
            const payload = JSON.parse(canvas.dataset.payload || '{}');
            const income = (payload.income || []).map((v) => Number(v || 0));
            const expense = (payload.expense || []).map((v) => Number(v || 0));
            const net = (payload.net || []).map((v) => Number(v || 0));
            const maxVal = Math.max(...income, ...expense, ...net, 100000);
            const minNet = Math.min(...net, 0);
            const hasNegative = minNet < 0;

            const netColors = net.map((v) => (v < 0 ? '#EF4444' : '#0284C7'));
            const netHoverColors = net.map((v) => (v < 0 ? '#DC2626' : '#0369A1'));

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: payload.labels || [],
                    datasets: [
                        {
                            label: 'Dana Masuk (Hak Bln)',
                            data: income,
                            backgroundColor: '#10B981',
                            hoverBackgroundColor: '#059669',
                            borderRadius: isMobile ? 4 : 6,
                            borderSkipped: false,
                            barPercentage: 0.84,
                            categoryPercentage: isMobile ? 0.82 : 0.74,
                        },
                        {
                            label: 'Pengeluaran Bulanan',
                            data: expense,
                            backgroundColor: '#FB923C',
                            hoverBackgroundColor: '#EA580C',
                            borderRadius: isMobile ? 4 : 6,
                            borderSkipped: false,
                            barPercentage: 0.84,
                            categoryPercentage: isMobile ? 0.82 : 0.74,
                        },
                        {
                            label: 'Surplus / Minus',
                            data: net,
                            backgroundColor: netColors,
                            hoverBackgroundColor: netHoverColors,
                            borderRadius: isMobile ? 4 : 6,
                            borderSkipped: false,
                            barPercentage: 0.84,
                            categoryPercentage: isMobile ? 0.82 : 0.74,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: effectiveAnimation,
                    layout: {
                        padding: {
                            top: isMobile ? 18 : 22,
                            right: 6,
                            left: 2,
                            bottom: hasNegative ? 18 : 0,
                        },
                    },
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0F172A',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: (ctx) => {
                                    const val = Number(ctx.parsed.y || 0);
                                    if (ctx.datasetIndex === 2) {
                                        const status = val < 0 ? 'Minus' : 'Surplus';
                                        const sign = val > 0 ? '+' : '';
                                        return ` ${status}: ${sign}${formatRupiah(val)}`;
                                    }
                                    return ` ${ctx.dataset.label}: ${formatRupiah(val)}`;
                                },
                            },
                        },
                        datalabels: {
                            anchor: (ctx) => (Number(ctx?.dataset?.data?.[ctx?.dataIndex] ?? 0) < 0 ? 'start' : 'end'),
                            align: (ctx) => (Number(ctx?.dataset?.data?.[ctx?.dataIndex] ?? 0) < 0 ? 'bottom' : 'top'),
                            offset: isMobile ? 1 : 2,
                            padding: 0,
                            clamp: true,
                            display: 'auto',
                            color: (ctx) => {
                                const dark = isDarkChart();
                                const val = Number(ctx?.dataset?.data?.[ctx?.dataIndex] ?? 0);
                                if (ctx?.datasetIndex === 0) {
                                    return dark ? '#34D399' : '#047857';
                                }
                                if (ctx?.datasetIndex === 1) {
                                    return dark ? '#FB923C' : '#C2410C';
                                }
                                if (val < 0) {
                                    return dark ? '#F87171' : '#DC2626';
                                }
                                return dark ? '#38BDF8' : '#0369A1';
                            },
                            font: {
                                family: "'JetBrains Mono', monospace",
                                size: isMobile ? 7.5 : 8.5,
                                weight: '700',
                            },
                            formatter: (val, ctx) => {
                                const num = Number(val || 0);
                                if (num === 0) {
                                    return '';
                                }
                                const compact = formatCompactRupiah(Math.abs(num)).replace('Rp ', '');
                                if (ctx.datasetIndex === 2) {
                                    return num < 0 ? `-${compact}` : `+${compact}`;
                                }
                                return compact;
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: isMobile ? 10 : 11.5, weight: '600' }, color: '#334155' },
                        },
                        y: {
                            beginAtZero: !hasNegative,
                            suggestedMin: hasNegative ? minNet * 1.32 : 0,
                            suggestedMax: maxVal * 1.24,
                            grid: {
                                color: (ctx) => (ctx.tick?.value === 0 ? '#94A3B8' : '#E8F0EC'),
                                lineWidth: (ctx) => (ctx.tick?.value === 0 ? 1.5 : 1),
                                drawTicks: false,
                            },
                            border: { display: false },
                            ticks: {
                                padding: isMobile ? 4 : 8,
                                maxTicksLimit: isMobile ? 5 : 6,
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9 : 10.5 },
                                callback: (val) => {
                                    const num = Number(val || 0);
                                    return num < 0 ? `-${formatCompactRupiah(Math.abs(num))}` : formatCompactRupiah(num);
                                },
                            },
                        },
                    },
                },
            });
        } else if (type === 'expense-donut') {
            const items = JSON.parse(canvas.dataset.payload || '[]');
            if (items.length === 0) {
                return;
            }
            const total = items.reduce((acc, item) => acc + item.total, 0);

            new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels: items.map((i) => i.name),
                    datasets: [
                        {
                            data: items.map((i) => i.total),
                            backgroundColor: items.map((i) => i.color),
                            borderColor: '#FFFFFF',
                            borderWidth: 2,
                            hoverOffset: 5,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    aspectRatio: 1,
                    animation: isEagerPrintChart || prefersReducedMotion
                        ? false
                        : { animateRotate: true, animateScale: true, duration: isMobile ? 750 : 950, easing: 'easeOutQuart' },
                    cutout: '52%',
                    layout: { padding: 4 },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#047857',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: (ctx) => {
                                    const pct = total > 0 ? ((ctx.parsed / total) * 100).toFixed(1) : '0';
                                    return ` ${formatRupiah(ctx.parsed)} (${pct}%)`;
                                },
                            },
                        },
                        datalabels: {
                            color: '#FFFFFF',
                            anchor: 'center',
                            align: 'center',
                            font: { family: "'JetBrains Mono', monospace", size: 9.5, weight: '700' },
                            formatter: (val) => {
                                const pct = total > 0 ? (val / total) * 100 : 0;
                                return pct < 10 ? '' : `${Math.round(pct)}%`;
                            },
                        },
                    },
                },
            });
        } else if (type === 'monthly-income-expense') {
            const payload = JSON.parse(canvas.dataset.payload || '{}');
            const inc = Number(payload.income) || 0;
            const exp = Number(payload.expense) || 0;
            const surplus = Number(payload.surplus) || 0;
            const maxVal = Math.max(inc, exp, Math.abs(surplus), 100000);

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: ['Pemasukan IPL', 'Pengeluaran Kas', surplus >= 0 ? 'Surplus Kas' : 'Defisit Kas'],
                    datasets: [
                        {
                            label: 'Nominal (Rp)',
                            data: [inc, exp, Math.abs(surplus)],
                            backgroundColor: ['#10B981', '#FB923C', surplus >= 0 ? '#0EA5E9' : '#EF4444'],
                            hoverBackgroundColor: ['#059669', '#EA580C', surplus >= 0 ? '#0284C7' : '#DC2626'],
                            borderRadius: 10,
                            borderSkipped: false,
                            maxBarThickness: isMobile ? 48 : 68,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: effectiveAnimation,
                    layout: { padding: { top: 28, right: 12, left: 4, bottom: 0 } },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#047857',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: (ctx) => {
                                    if (ctx.dataIndex === 2 && surplus < 0) {
                                        return ` Defisit: ${formatRupiah(surplus)}`;
                                    }
                                    return ` ${ctx.label}: ${formatRupiah(ctx.parsed.y)}`;
                                },
                            },
                        },
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            offset: 4,
                            clamp: true,
                            color: (ctx) => {
                                if (ctx.dataIndex === 0) {
                                    return '#047857';
                                }
                                if (ctx.dataIndex === 1) {
                                    return '#C2410C';
                                }
                                return surplus >= 0 ? '#0369A1' : '#B91C1C';
                            },
                            font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9.5 : 11, weight: '700' },
                            formatter: (val, ctx) => {
                                if (ctx.dataIndex === 2 && surplus < 0) {
                                    return `-${formatCompactRupiah(val)}`;
                                }
                                return formatCompactRupiah(val);
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: isMobile ? 10.5 : 12, weight: '600' }, color: '#1E293B' },
                        },
                        y: {
                            beginAtZero: true,
                            suggestedMax: maxVal * 1.22,
                            grid: { color: '#E8F0EC', drawTicks: false },
                            border: { display: false },
                            ticks: {
                                maxTicksLimit: isMobile ? 5 : 6,
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9.5 : 11 },
                                callback: (val) => formatCompactRupiah(val),
                            },
                        },
                    },
                },
            });
        } else if (type === 'daily-payment-trend') {
            const payload = JSON.parse(canvas.dataset.payload || '{}');
            const labels = payload.labels || [];
            const amounts = payload.amounts || [];
            const counts = payload.counts || [];
            const maxVal = Math.max(...amounts, 100000);

            const barColors = labels.map((lbl) => {
                const day = Number(lbl);
                if (day <= 10) {
                    return '#10B981';
                }
                if (day <= 20) {
                    return '#F59E0B';
                }
                return '#F97316';
            });

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Pembayaran Masuk',
                            data: amounts,
                            backgroundColor: barColors,
                            borderRadius: 5,
                            borderSkipped: false,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: effectiveAnimation,
                    layout: { padding: { top: 22, right: 6, left: 2, bottom: 0 } },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#047857',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                title: (items) => `Tanggal ${items[0]?.label || ''}`,
                                label: (ctx) => {
                                    const txCount = counts[ctx.dataIndex] || 0;
                                    return ` ${formatRupiah(ctx.parsed.y)} (${txCount} transaksi)`;
                                },
                            },
                        },
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            offset: 2,
                            padding: 0,
                            clamp: true,
                            display: 'auto',
                            color: () => (isDarkChart() ? '#CBD8D2' : '#334155'),
                            font: { family: "'JetBrains Mono', monospace", size: isMobile ? 7.5 : 8.5, weight: '700' },
                            formatter: (val) => (val > 0 ? formatCompactRupiah(val).replace('Rp ', '') : ''),
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            title: {
                                display: true,
                                text: 'Tanggal Pembayaran (1 – akhir bulan)',
                                font: { size: 10.5, weight: '600' },
                                color: '#64748B',
                            },
                            ticks: {
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9 : 10, weight: '600' },
                                color: '#334155',
                                maxRotation: 0,
                                autoSkip: isMobile,
                            },
                        },
                        y: {
                            beginAtZero: true,
                            suggestedMax: maxVal * 1.24,
                            grid: { color: '#E8F0EC', drawTicks: false },
                            border: { display: false },
                            ticks: {
                                maxTicksLimit: isMobile ? 4 : 6,
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9 : 10.5 },
                                callback: (val) => formatCompactRupiah(val),
                            },
                        },
                    },
                },
            });
        } else if (type === 'fund-allocation') {
            const payload = JSON.parse(canvas.dataset.payload || '{}');
            const segments = payload.segments || [];
            const amounts = segments.map((s) => Number(s.amount || 0));
            const maxVal = Math.max(...amounts, 100000);

            const shortFundLabel = (label) => {
                const raw = String(label || '');
                if (/kelebihan/i.test(raw)) {
                    return 'Kelebihan Dana';
                }
                if (/titipan|muka/i.test(raw)) {
                    return 'Dana Titipan';
                }
                if (/cadangan/i.test(raw)) {
                    return 'Cadangan Wajib';
                }
                return raw.length > 16 ? `${raw.slice(0, 15)}…` : raw;
            };

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: segments.map((s) => shortFundLabel(s.label)),
                    datasets: [
                        {
                            label: 'Alokasi Dana',
                            data: amounts,
                            backgroundColor: segments.map((s) => s.color),
                            borderRadius: 7,
                            borderSkipped: false,
                            barThickness: isMobile ? 16 : 18,
                        },
                    ],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: effectiveAnimation,
                    layout: { padding: { top: 2, right: isMobile ? 54 : 64, left: 2, bottom: 0 } },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0F172A',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: (ctx) => {
                                    const seg = segments[ctx.dataIndex];
                                    const pct = seg ? `${seg.percentage}%` : '';
                                    return ` ${formatRupiah(ctx.parsed.x)} (${pct})`;
                                },
                            },
                        },
                        datalabels: {
                            anchor: 'end',
                            align: 'end',
                            offset: 4,
                            clamp: true,
                            color: '#0F172A',
                            font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9 : 9.5, weight: '700' },
                            formatter: (val) => formatCompactRupiah(val),
                        },
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            suggestedMax: maxVal * 1.2,
                            grid: { color: '#EEF4F1' },
                            border: { display: false },
                            ticks: {
                                maxTicksLimit: 4,
                                maxRotation: 0,
                                autoSkip: true,
                                font: { family: "'JetBrains Mono', monospace", size: 9 },
                                callback: (v) => formatCompactRupiah(v),
                            },
                        },
                        y: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: {
                                color: '#334155',
                                font: { size: 9.5, weight: '600' },
                            },
                        },
                    },
                },
            });
        } else if (type === 'forward-projection') {
            const payload = JSON.parse(canvas.dataset.payload || '{}');
            const locked = payload.locked_amounts || [];
            const remaining = payload.remaining_amounts || [];
            const lockedUnits = payload.locked_units || [];
            const routineBaseline = payload.routine_baseline || [];
            const activeUnits = Number(payload.active_units || 0);
            const totalPerMonth = locked.map((v, i) => Number(v || 0) + Number(remaining[i] || 0));
            const maxVal = Math.max(...totalPerMonth, ...routineBaseline, 100000);

            const datasets = [
                {
                    type: 'bar',
                    label: 'Sudah Lunas di Muka',
                    data: locked,
                    backgroundColor: '#059669',
                    hoverBackgroundColor: '#047857',
                    borderRadius: 6,
                    stack: 'ipl',
                    barPercentage: 0.72,
                    categoryPercentage: 0.76,
                    datalabels: {
                        display: (ctx) => Number(ctx.dataset.data[ctx.dataIndex] || 0) > 0,
                        anchor: 'center',
                        align: 'center',
                        color: '#FFFFFF',
                        font: { family: "'JetBrains Mono', monospace", size: isMobile ? 8.5 : 9.5, weight: '700' },
                        formatter: (val) => formatCompactRupiah(val).replace('Rp ', ''),
                    },
                },
                {
                    type: 'bar',
                    label: 'Potensi Tagihan Tersisa',
                    data: remaining,
                    backgroundColor: '#DCE9E2',
                    hoverBackgroundColor: '#CBD8D2',
                    borderRadius: 6,
                    stack: 'ipl',
                    barPercentage: 0.72,
                    categoryPercentage: 0.76,
                    datalabels: { display: false },
                },
            ];

            if (Number(payload.avg_monthly_routine || 0) > 0) {
                datasets.push({
                    type: 'line',
                    label: 'Estimasi Biaya Rutin / Bln',
                    data: routineBaseline,
                    borderColor: '#EA580C',
                    backgroundColor: '#EA580C',
                    borderWidth: 2,
                    borderDash: [6, 4],
                    pointRadius: 0,
                    pointHoverRadius: 4,
                    fill: false,
                    order: 0,
                    datalabels: { display: false },
                });
            }

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: payload.labels || [],
                    datasets,
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: effectiveAnimation,
                    layout: { padding: { top: 8, right: 6, left: 2, bottom: 0 } },
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0F172A',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                afterTitle: (items) => {
                                    const idx = items[0]?.dataIndex ?? 0;
                                    const u = lockedUnits[idx] || 0;
                                    return `Terkunci di muka: ${u}/${activeUnits} unit aktif`;
                                },
                                label: (ctx) => ` ${ctx.dataset.label}: ${formatRupiah(ctx.parsed.y)}`,
                            },
                        },
                    },
                    scales: {
                        x: {
                            stacked: true,
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: isMobile ? 9.5 : 11, weight: '600' } },
                        },
                        y: {
                            stacked: true,
                            beginAtZero: true,
                            suggestedMax: maxVal * 1.15,
                            grid: { color: '#EEF4F1' },
                            border: { display: false },
                            ticks: {
                                maxTicksLimit: isMobile ? 4 : 5,
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 10 : 11 },
                                callback: (v) => formatCompactRupiah(v),
                            },
                        },
                    },
                },
            });
        }

        applyThemeToCharts();
    };

    const canvases = Array.from(document.querySelectorAll('canvas[data-chart]'));
    const eagerCanvases = canvases.filter((c) => c.dataset.eagerChart === '1');
    const lazyCanvases = canvases.filter((c) => c.dataset.eagerChart !== '1');
    eagerCanvases.forEach(mountChart);
    if (lazyCanvases.length > 0) {
        observeWhenVisible(lazyCanvases, mountChart);
    }

    // Render every chart natively at its exact A4 print dimensions (3x DPI) into a crisp <img> snapshot
    // so Chrome Print Preview NEVER squishes ("gepeng") wide desktop canvases into narrow print containers!
    const cleanupPrintSnapshots = () => {
        document.querySelectorAll('img.print-chart-img').forEach((img) => img.remove());
        document.querySelectorAll('canvas.has-print-snapshot').forEach((c) => c.classList.remove('has-print-snapshot'));
    };

    const prepareChartsForPrint = () => {
        cleanupPrintSnapshots();

        canvases.forEach((c) => {
            if (!c.closest('.no-print')) {
                try {
                    mountChart(c, true);
                } catch {
                    // Never block printing if one chart payload is malformed
                }
            }
        });

        try {
            applyThemeToCharts(true);
        } catch {
            // Keep printing resilient
        }

        const nativeDpr = window.devicePixelRatio || 1;

        Object.values(Chart.instances || {}).forEach((chart) => {
            const canvas = chart?.canvas;
            if (!chart || !canvas || typeof chart.resize !== 'function') {
                return;
            }
            if (canvas.closest('.no-print')) {
                return;
            }

            const rawOpts = chart.config?.options || chart.options;
            const prevResponsive = rawOpts.responsive;
            const prevAnim = rawOpts.animation;
            const prevDpr = rawOpts.devicePixelRatio;
            const parent = canvas.parentElement;

            const printW = Number(canvas.dataset.printWidth) || Math.min(Math.max(parent?.clientWidth || 420, 220), 680);
            const printH = Number(canvas.dataset.printHeight) || Math.min(Math.max(parent?.clientHeight || 150, 96), 260);

            try {
                // Re-render natively at exact printW × printH with 3x DPI (zero aspect-ratio distortion!)
                rawOpts.animation = false;
                rawOpts.responsive = false;
                rawOpts.devicePixelRatio = 3;
                chart.options.animation = false;
                chart.options.responsive = false;
                chart.options.devicePixelRatio = 3;

                chart.resize(printW, printH);
                chart.update('none');

                const dataUrl = chart.toBase64Image('image/png', 1);
                if (dataUrl && parent) {
                    const img = document.createElement('img');
                    img.className = 'print-chart-img';
                    img.src = dataUrl;
                    img.alt = canvas.getAttribute('aria-label') || 'Grafik laporan keuangan';
                    img.width = printW;
                    img.height = printH;
                    parent.appendChild(img);
                    canvas.classList.add('has-print-snapshot');
                }
            } catch {
                // Fallback to live canvas if snapshot fails
            } finally {
                // Immediately restore live desktop canvas so the on-screen UI never shrinks or flickers
                try {
                    rawOpts.responsive = prevResponsive !== undefined ? prevResponsive : true;
                    rawOpts.animation = prevAnim;
                    rawOpts.devicePixelRatio = prevDpr !== undefined ? prevDpr : nativeDpr;
                    chart.options.responsive = rawOpts.responsive;
                    chart.options.animation = false;
                    chart.options.devicePixelRatio = rawOpts.devicePixelRatio;
                    canvas.style.width = '';
                    canvas.style.height = '';
                    chart.resize();
                    chart.update('none');
                    chart.options.animation = prevAnim;
                } catch {
                    // Ignore restore errors
                }
            }
        });

        // Restore live screen theme on the underlying canvases immediately (print uses the light-mode PNG snapshots)
        try {
            applyThemeToCharts(false);
        } catch {
            // Ignore
        }
    };

    const restoreChartsAfterPrint = () => {
        cleanupPrintSnapshots();
        try {
            applyThemeToCharts(false);
            Object.values(Chart.instances || {}).forEach((chart) => {
                if (chart && typeof chart.resize === 'function') {
                    chart.resize();
                    chart.update('none');
                }
            });
        } catch {
            // Ignore
        }
    };

    window.addEventListener('beforeprint', () => {
        if (document.querySelectorAll('img.print-chart-img').length === 0) {
            prepareChartsForPrint();
        }
    });
    window.addEventListener('afterprint', restoreChartsAfterPrint);

    applyThemeToCharts();

    return { prepareChartsForPrint, restoreChartsAfterPrint };
}
