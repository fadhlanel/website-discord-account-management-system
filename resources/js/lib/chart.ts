import {
    Chart,
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    BarElement,
    ArcElement,
    Filler,
    Tooltip,
    Legend,
    type ChartData,
    type ChartOptions,
} from 'chart.js';

let registered = false;

export function ensureChartsRegistered(): void {
    if (registered) {
        return;
    }

    Chart.register(CategoryScale, LinearScale, PointElement, LineElement, BarElement, ArcElement, Filler, Tooltip, Legend);
    Chart.defaults.font.family = "'Inter', ui-sans-serif, system-ui, sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#929BA6';
    registered = true;
}

export const chartColors = {
    lime: '#C6F36B',
    violet: '#9B8AFF',
    info: '#7FB6F5',
    warning: '#F2B65A',
    muted: '#929BA6',
    grid: 'rgba(41, 47, 55, 0.85)',
    ink: '#F2F4F0',
};

export function baseChartOptions(currencySymbol: string, currency = true): ChartOptions<'line' | 'bar'> {
    return {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
            mode: 'index',
            intersect: false,
        },
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: '#11151A',
                borderColor: '#292F37',
                borderWidth: 1,
                titleColor: '#F2F4F0',
                bodyColor: '#929BA6',
                padding: 10,
                cornerRadius: 8,
                displayColors: false,
                callbacks: {
                    label: (context) => {
                        const raw = context.parsed.y ?? 0;

                        return currency
                            ? `${currencySymbol}${new Intl.NumberFormat('id-ID').format(Math.round(raw))}`
                            : `${new Intl.NumberFormat('id-ID').format(raw)}`;
                    },
                },
            },
        },
        scales: {
            x: {
                grid: { display: false },
                border: { display: false },
                ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 8, color: '#929BA6' },
            },
            y: {
                beginAtZero: true,
                grid: { color: chartColors.grid, drawTicks: false },
                border: { display: false },
                ticks: {
                    padding: 8,
                    color: '#929BA6',
                    callback: (value) => {
                        const numeric = Number(value);

                        if (!currency) {
                            return new Intl.NumberFormat('id-ID').format(numeric);
                        }

                        if (numeric >= 1_000_000) {
                            return `${currencySymbol}${(numeric / 1_000_000).toFixed(1).replace('.', ',')}jt`;
                        }

                        if (numeric >= 1_000) {
                            return `${currencySymbol}${Math.round(numeric / 1_000)}rb`;
                        }

                        return `${currencySymbol}${numeric}`;
                    },
                },
            },
        },
    } as ChartOptions<'line' | 'bar'>;
}

export type { ChartData, ChartOptions };
