import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Filler,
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
    Filler,
    Tooltip,
    Legend,
    ChartDataLabels,
);

let themeChecker = () => false;

export function applyThemeToCharts(forceLight = false) {
    const dark = forceLight ? false : themeChecker();
    const tickColor = dark ? '#94A8A0' : '#52606D';
    const labelStrongColor = dark ? '#E2EFE9' : '#0F172A';
    const gridColor = dark ? '#1F352D' : '#EEF4F1';
    const legendColor = dark ? '#CBD8D2' : '#334155';

    Chart.defaults.color = tickColor;

    Object.values(Chart.instances || {}).forEach((chart) => {
        if (!chart || !chart.options) {
            return;
        }
        if (chart.options.plugins?.legend?.labels) {
            chart.options.plugins.legend.labels.color = legendColor;
        }
        if (chart.options.plugins?.datalabels && typeof chart.options.plugins.datalabels.color === 'string') {
            if (chart.options.plugins.datalabels.color !== '#FFFFFF') {
                chart.options.plugins.datalabels.color = labelStrongColor;
            }
        }
        Object.values(chart.options.scales || {}).forEach((scale) => {
            if (!scale) {
                return;
            }
            if (scale.ticks) {
                scale.ticks.color = tickColor;
            }
            if (scale.grid && scale.grid.display !== false) {
                scale.grid.color = gridColor;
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

    const mountChart = (canvas) => {
        if (canvas.dataset.chartRendered === '1') {
            return;
        }
        canvas.dataset.chartRendered = '1';

        const type = canvas.dataset.chart;
        const isEagerPrintChart = canvas.dataset.eagerChart === '1';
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
                            borderRadius: isMobile ? 6 : 8,
                            borderSkipped: false,
                            barPercentage: 0.74,
                            categoryPercentage: isMobile ? 0.78 : 0.64,
                        },
                        {
                            label: 'Pengeluaran Kas',
                            data: expense,
                            backgroundColor: '#FB923C',
                            hoverBackgroundColor: '#EA580C',
                            borderRadius: isMobile ? 6 : 8,
                            borderSkipped: false,
                            barPercentage: 0.74,
                            categoryPercentage: isMobile ? 0.78 : 0.64,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: effectiveAnimation,
                    layout: { padding: { top: isMobile ? 22 : 28, right: 6, left: 2, bottom: 0 } },
                    plugins: {
                        legend: {
                            position: 'top',
                            align: isMobile ? 'start' : 'end',
                            labels: {
                                usePointStyle: true,
                                pointStyle: 'circle',
                                boxWidth: 8,
                                padding: isMobile ? 10 : 16,
                                font: { size: isMobile ? 11 : 12, weight: '600' },
                            },
                        },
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
                            offset: isMobile ? 2 : 3,
                            clamp: true,
                            color: (ctx) => (ctx.datasetIndex === 0 ? '#047857' : '#C2410C'),
                            font: { family: "'JetBrains Mono', monospace", size: isMobile ? 8.5 : 10, weight: '700' },
                            formatter: (val) => (val > 0 ? formatCompactRupiah(val) : ''),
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
        } else if (type === 'expense-donut') {
            const items = JSON.parse(canvas.dataset.payload || '[]');
            if (items.length === 0) {
                return;
            }
            const total = items.reduce((acc, item) => acc + item.total, 0);

            new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels: items.map((i) => (isMobile && i.name.length > 15 ? `${i.name.slice(0, 14)}…` : i.name)),
                    datasets: [
                        {
                            data: items.map((i) => i.total),
                            backgroundColor: items.map((i) => i.color),
                            borderColor: '#FFFFFF',
                            borderWidth: 3,
                            hoverOffset: 6,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: prefersReducedMotion
                        ? false
                        : { animateRotate: true, animateScale: true, duration: isMobile ? 750 : 950, easing: 'easeOutQuart' },
                    cutout: '50%',
                    layout: { padding: 8 },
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
                            font: { family: "'JetBrains Mono', monospace", size: 10, weight: '700' },
                            formatter: (val) => {
                                const pct = total > 0 ? (val / total) * 100 : 0;
                                return pct < 11 ? '' : formatCompactRupiah(val);
                            },
                        },
                    },
                },
            });
        } else if (type === 'balance-trend') {
            const payload = JSON.parse(canvas.dataset.payload || '{}');
            const values = payload.cumulative_balance || [];
            const maxVal = Math.max(...values, 100000);

            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: payload.labels || [],
                    datasets: [
                        {
                            label: 'Saldo Kas Kumulatif',
                            data: values,
                            borderColor: '#059669',
                            backgroundColor: 'rgba(16, 185, 129, 0.16)',
                            borderWidth: 3,
                            pointRadius: 5,
                            pointHoverRadius: 7,
                            pointBackgroundColor: '#FFFFFF',
                            pointBorderColor: '#059669',
                            pointBorderWidth: 2.5,
                            tension: 0.32,
                            fill: true,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: prefersReducedMotion ? false : { duration: 850, easing: 'easeOutQuart' },
                    animations: prefersReducedMotion
                        ? false
                        : {
                              y: {
                                  from: (ctx) => (ctx.type === 'data' ? ctx.chart.scales.y.getPixelForValue(0) : undefined),
                                  delay: (ctx) => (ctx.type === 'data' ? ctx.dataIndex * 75 : 0),
                                  duration: 680,
                                  easing: 'easeOutQuart',
                              },
                          },
                    layout: { padding: { top: 32, right: isMobile ? 16 : 28, left: isMobile ? 6 : 12, bottom: 0 } },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#047857',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: (ctx) => ` Saldo Kas: ${formatRupiah(ctx.parsed.y)}`,
                            },
                        },
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            offset: 6,
                            clamp: true,
                            backgroundColor: 'rgba(255,255,255,0.96)',
                            borderColor: '#CBE7DA',
                            borderWidth: 1,
                            borderRadius: 6,
                            padding: { top: 3, bottom: 3, left: 6, right: 6 },
                            color: '#047857',
                            font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9 : 10, weight: '700' },
                            formatter: (val) => formatCompactRupiah(val),
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: isMobile ? 10 : 12, weight: '600' } },
                        },
                        y: {
                            beginAtZero: true,
                            suggestedMax: maxVal * 1.22,
                            grid: { color: '#E8F0EC' },
                            border: { display: false },
                            ticks: {
                                maxTicksLimit: isMobile ? 5 : 7,
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9.5 : 11 },
                                callback: (val) => formatCompactRupiah(val),
                            },
                        },
                    },
                },
            });
        } else if (type === 'block-collection') {
            const blocks = JSON.parse(canvas.dataset.payload || '[]');
            const collected = blocks.map((b) => b.collected);
            const arrears = blocks.map((b) => b.arrears);
            const maxVal = Math.max(...collected, ...arrears, 100000);

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: blocks.map((b) => `${b.block} (${b.compliance_pct}%)`),
                    datasets: [
                        {
                            label: 'Terkumpul Bulan Ini',
                            data: collected,
                            backgroundColor: '#10B981',
                            hoverBackgroundColor: '#059669',
                            borderRadius: 8,
                            borderSkipped: false,
                        },
                        {
                            label: 'Total Tunggakan',
                            data: arrears,
                            backgroundColor: '#FB923C',
                            hoverBackgroundColor: '#EA580C',
                            borderRadius: 8,
                            borderSkipped: false,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: effectiveAnimation,
                    layout: { padding: { top: isMobile ? 22 : 28, right: 8, left: 4, bottom: 0 } },
                    plugins: {
                        legend: {
                            position: 'top',
                            align: isMobile ? 'start' : 'end',
                            labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, font: { size: isMobile ? 11 : 12, weight: '600' } },
                        },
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
                            offset: 3,
                            color: (ctx) => (ctx.datasetIndex === 0 ? '#047857' : '#C2410C'),
                            font: { family: "'JetBrains Mono', monospace", size: isMobile ? 8.5 : 10, weight: '700' },
                            formatter: (val) => (val > 0 ? formatCompactRupiah(val) : 'Rp 0'),
                        },
                    },
                    scales: {
                        x: { grid: { display: false }, border: { display: false }, ticks: { font: { size: isMobile ? 10 : 12, weight: '600' } } },
                        y: {
                            beginAtZero: true,
                            suggestedMax: maxVal * 1.22,
                            grid: { color: '#E8F0EC' },
                            border: { display: false },
                            ticks: {
                                maxTicksLimit: isMobile ? 5 : 7,
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9.5 : 11 },
                                callback: (val) => formatCompactRupiah(val),
                            },
                        },
                    },
                },
            });
        } else if (type === 'expense-horizontal') {
            const items = JSON.parse(canvas.dataset.payload || '[]');
            const values = items.map((i) => i.total);
            const maxVal = Math.max(...values, 100000);

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: items.map((i) => (isMobile && i.name.length > 15 ? `${i.name.slice(0, 14)}…` : i.name)),
                    datasets: [
                        {
                            label: 'Total Pengeluaran',
                            data: values,
                            backgroundColor: items.map((i) => i.color),
                            borderRadius: 8,
                            borderSkipped: false,
                            barThickness: isMobile ? 20 : 24,
                        },
                    ],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: effectiveAnimation,
                    layout: { padding: { right: isMobile ? 76 : 112, left: 2, top: 6, bottom: 6 } },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#047857',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: (ctx) => ` ${formatRupiah(ctx.parsed.x)}`,
                            },
                        },
                        datalabels: {
                            anchor: 'end',
                            align: 'right',
                            offset: isMobile ? 5 : 8,
                            color: '#0F172A',
                            font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9.5 : 11, weight: '700' },
                            formatter: (val) => (isMobile ? formatCompactRupiah(val) : formatRupiah(val)),
                        },
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            suggestedMax: maxVal * 1.15,
                            grid: { color: '#E8F0EC' },
                            border: { display: false },
                            ticks: {
                                maxTicksLimit: isMobile ? 4 : 6,
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 9.5 : 10 },
                                callback: (val) => formatCompactRupiah(val),
                            },
                        },
                        y: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: isMobile ? 10.5 : 12, weight: '600' }, color: '#1E293B' },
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
                            clamp: true,
                            display: (ctx) => {
                                const v = Number(ctx.dataset.data[ctx.dataIndex]) || 0;
                                return v > 0 && (!isMobile || v >= maxVal * 0.25);
                            },
                            color: '#334155',
                            font: { family: "'JetBrains Mono', monospace", size: isMobile ? 8 : 9, weight: '700' },
                            formatter: (val) => (val > 0 ? formatCompactRupiah(val) : ''),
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
        } else if (type === 'monthly-payment-trend') {
            const payload = JSON.parse(canvas.dataset.payload || '{}');
            const labels = payload.labels || [];
            const income = payload.income || [];
            const txCounts = payload.tx_counts || [];
            const maxVal = Math.max(...income, 100000);

            new Chart(canvas, {
                type: 'line',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Total Pembayaran IPL',
                            data: income,
                            borderColor: '#059669',
                            backgroundColor: 'rgba(16, 185, 129, 0.16)',
                            borderWidth: 3,
                            pointRadius: 5,
                            pointHoverRadius: 7,
                            pointBackgroundColor: '#FFFFFF',
                            pointBorderColor: '#059669',
                            pointBorderWidth: 2.5,
                            tension: 0.3,
                            fill: true,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: prefersReducedMotion ? false : { duration: 850, easing: 'easeOutQuart' },
                    layout: { padding: { top: 32, right: isMobile ? 16 : 26, left: isMobile ? 6 : 12, bottom: 0 } },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#047857',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: (ctx) => {
                                    const c = txCounts[ctx.dataIndex] || 0;
                                    return ` Pemasukan: ${formatRupiah(ctx.parsed.y)} (${c} trx)`;
                                },
                            },
                        },
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            offset: 6,
                            clamp: true,
                            backgroundColor: 'rgba(255,255,255,0.96)',
                            borderColor: '#CBE7DA',
                            borderWidth: 1,
                            borderRadius: 6,
                            padding: { top: 3, bottom: 3, left: 6, right: 6 },
                            color: '#047857',
                            font: { family: "'JetBrains Mono', monospace", size: isMobile ? 8.5 : 10, weight: '700' },
                            formatter: (val) => formatCompactRupiah(val),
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
                            suggestedMax: maxVal * 1.24,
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
        } else if (type === 'fund-allocation') {
            const payload = JSON.parse(canvas.dataset.payload || '{}');
            const segments = payload.segments || [];
            const amounts = segments.map((s) => Number(s.amount || 0));
            const maxVal = Math.max(...amounts, 100000);

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: segments.map((s) => s.label),
                    datasets: [
                        {
                            label: 'Alokasi Dana',
                            data: amounts,
                            backgroundColor: segments.map((s) => s.color),
                            borderRadius: 10,
                            borderSkipped: false,
                            barThickness: isMobile ? 24 : 30,
                        },
                    ],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: effectiveAnimation,
                    layout: { padding: { top: 6, right: isMobile ? 68 : 96, left: 4, bottom: 4 } },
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
                            offset: 6,
                            clamp: true,
                            color: '#0F172A',
                            font: { family: "'JetBrains Mono', monospace", size: isMobile ? 10 : 11, weight: '700' },
                            formatter: (val) => formatCompactRupiah(val),
                        },
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            suggestedMax: maxVal * 1.18,
                            grid: { color: '#EEF4F1' },
                            border: { display: false },
                            ticks: {
                                maxTicksLimit: isMobile ? 4 : 5,
                                font: { family: "'JetBrains Mono', monospace", size: isMobile ? 10 : 11 },
                                callback: (v) => formatCompactRupiah(v),
                            },
                        },
                        y: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: {
                                color: '#334155',
                                font: { size: isMobile ? 10.5 : 12, weight: '600' },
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
                        legend: {
                            position: 'top',
                            align: isMobile ? 'start' : 'end',
                            labels: {
                                usePointStyle: true,
                                pointStyle: 'circle',
                                boxWidth: 8,
                                boxHeight: 8,
                                padding: isMobile ? 10 : 14,
                                font: { size: isMobile ? 10.5 : 11.5, weight: '600' },
                            },
                        },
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

    applyThemeToCharts();
}
