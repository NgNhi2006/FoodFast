import {
    Chart,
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
    Filler,
} from 'chart.js';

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
    Filler,
);

const PALETTE = ['#294e3e', '#b4623d', '#54775b', '#c99a5b', '#7e8b6f', '#91472d', '#a3a895'];
const EMPTY_RING = '#e5e0d4';

const formatVnd = (value) => `${Math.round(Number(value) || 0).toLocaleString('vi-VN')}đ`;
const formatShortVnd = (value) => {
    const n = Number(value) || 0;
    if (n >= 1_000_000) return `${(n / 1_000_000).toLocaleString('vi-VN', { maximumFractionDigits: 1 })}tr`;
    if (n >= 1_000) return `${Math.round(n / 1_000)}k`;
    return `${n}`;
};

const root = document.querySelector('[data-dashboard-root]');
const dataNode = document.getElementById('dashboard-initial-data');

if (root && dataNode) {
    let state = JSON.parse(dataNode.textContent || '{}');
    let mode = state.range === 'year' ? 'monthly' : 'daily';

    const form = root.querySelector('[data-dash-range-form]');
    const rangeSelect = root.querySelector('[data-dash-range-select]');
    const popover = root.querySelector('[data-dash-date-popover]');
    const fromInput = root.querySelector('[data-dash-from]');
    const toInput = root.querySelector('[data-dash-to]');
    const closePopoverBtn = root.querySelector('[data-dash-popover-close]');
    const modeButtons = [...root.querySelectorAll('[data-chart-mode]')];
    const chartSubtitle = root.querySelector('[data-chart-subtitle]');
    const revenueCanvas = document.getElementById('dash-revenue-chart');
    const revenueWrap = root.querySelector('[data-revenue-canvas-wrap]');
    const revenueEmpty = root.querySelector('[data-revenue-empty]');
    const categoryCanvas = document.getElementById('dash-category-chart');
    const donutTotalEl = root.querySelector('[data-donut-total]');
    const donutLegendEl = root.querySelector('[data-donut-legend]');

    const paintLegendDots = () => {
        donutLegendEl?.querySelectorAll('[data-color-index]').forEach((dot) => {
            const idx = Number(dot.dataset.colorIndex) || 0;
            dot.style.backgroundColor = PALETTE[idx % PALETTE.length];
        });
    };
    paintLegendDots();

    const syncModeButtons = () => {
        modeButtons.forEach((btn) => {
            const active = btn.dataset.chartMode === mode;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', String(active));
        });
        if (chartSubtitle) {
            chartSubtitle.textContent = mode === 'monthly'
                ? 'Doanh thu đơn hoàn thành và số đơn theo tháng'
                : 'Doanh thu đơn hoàn thành và số đơn theo ngày';
        }
    };

    const getSeries = () => (mode === 'monthly' ? (state.monthly || []) : (state.daily || []));

    const fontFamily = getComputedStyle(document.body).fontFamily || 'system-ui, sans-serif';
    Chart.defaults.font.family = fontFamily;
    Chart.defaults.color = '#5e685c';

    let revenueChart = null;
    if (revenueCanvas) {
        revenueChart = new Chart(revenueCanvas, {
            type: 'bar',
            data: {
                labels: [],
                datasets: [
                    {
                        type: 'bar',
                        label: 'Doanh thu',
                        data: [],
                        backgroundColor: 'rgba(41, 78, 62, 0.88)',
                        hoverBackgroundColor: '#294e3e',
                        borderRadius: 6,
                        borderSkipped: false,
                        maxBarThickness: 38,
                        yAxisID: 'y',
                        order: 2,
                    },
                    {
                        type: 'line',
                        label: 'Số đơn',
                        data: [],
                        borderColor: '#b4623d',
                        backgroundColor: '#b4623d',
                        pointRadius: 3.5,
                        pointHoverRadius: 5.5,
                        pointBorderWidth: 2,
                        pointBorderColor: '#fffdf8',
                        tension: 0.3,
                        borderWidth: 2,
                        yAxisID: 'yOrders',
                        order: 1,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                animation: { duration: 280 },
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        align: 'start',
                        labels: {
                            boxWidth: 10,
                            boxHeight: 10,
                            usePointStyle: true,
                            padding: 16,
                            font: { size: 12 },
                            color: '#425042',
                        },
                    },
                    tooltip: {
                        backgroundColor: '#293c31',
                        titleColor: '#fffdf8',
                        bodyColor: '#f6f1e8',
                        padding: 12,
                        cornerRadius: 8,
                        displayColors: true,
                        callbacks: {
                            title: (items) => {
                                const series = getSeries();
                                const item = series[items[0]?.dataIndex];
                                if (!item) return items[0]?.label || '';
                                return mode === 'monthly' ? `Tháng ${item.label}` : `Ngày ${item.label} (${item.full})`;
                            },
                            label: (ctx) => {
                                if (ctx.datasetIndex === 0) return ` Doanh thu: ${formatVnd(ctx.parsed.y)}`;
                                return ` Số đơn: ${ctx.parsed.y} đơn`;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#5e685c', font: { size: 11 } },
                        border: { color: '#d9d5c8' },
                    },
                    y: {
                        beginAtZero: true,
                        position: 'left',
                        grid: { color: '#ece7da' },
                        border: { display: false },
                        ticks: {
                            color: '#5e685c',
                            font: { size: 11 },
                            callback: (val) => formatShortVnd(val),
                        },
                    },
                    yOrders: {
                        beginAtZero: true,
                        position: 'right',
                        grid: { display: false },
                        border: { display: false },
                        ticks: {
                            color: '#91472d',
                            font: { size: 11 },
                            precision: 0,
                        },
                    },
                },
            },
        });
    }

    let categoryChart = null;
    if (categoryCanvas) {
        categoryChart = new Chart(categoryCanvas, {
            type: 'doughnut',
            data: {
                labels: [],
                datasets: [{
                    data: [],
                    backgroundColor: [],
                    borderColor: '#fffdf8',
                    borderWidth: 2,
                    hoverOffset: 5,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                animation: { duration: 280 },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        enabled: true,
                        backgroundColor: '#293c31',
                        titleColor: '#fffdf8',
                        bodyColor: '#f6f1e8',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: (ctx) => {
                                const cats = state.categories || [];
                                const total = cats.reduce((sum, c) => sum + Number(c.sales || 0), 0);
                                if (!total) return ' Chưa có doanh thu';
                                const pct = ((Number(ctx.parsed) || 0) / total * 100).toFixed(1).replace('.', ',');
                                return ` ${formatVnd(ctx.parsed)} (${pct}%)`;
                            },
                        },
                    },
                },
            },
        });
    }

    const renderCharts = () => {
        syncModeButtons();
        const series = getSeries();
        if (revenueChart && revenueWrap && revenueEmpty) {
            if (!series.length) {
                revenueWrap.hidden = true;
                revenueEmpty.hidden = false;
            } else {
                revenueWrap.hidden = false;
                revenueEmpty.hidden = true;
                revenueChart.data.labels = series.map((item) => item.label);
                revenueChart.data.datasets[0].data = series.map((item) => item.sales);
                revenueChart.data.datasets[1].data = series.map((item) => item.orders);
                revenueChart.update();
            }
        }

        if (categoryChart) {
            const cats = state.categories || [];
            const total = cats.reduce((sum, c) => sum + Number(c.sales || 0), 0);
            if (donutTotalEl) donutTotalEl.textContent = formatVnd(total);
            if (!cats.length || total <= 0) {
                categoryChart.data.labels = ['Chưa có doanh thu'];
                categoryChart.data.datasets[0].data = [1];
                categoryChart.data.datasets[0].backgroundColor = [EMPTY_RING];
                categoryChart.data.datasets[0].hoverOffset = 0;
            } else {
                categoryChart.data.labels = cats.map((c) => c.label);
                categoryChart.data.datasets[0].data = cats.map((c) => c.sales);
                categoryChart.data.datasets[0].backgroundColor = cats.map((_, idx) => PALETTE[idx % PALETTE.length]);
                categoryChart.data.datasets[0].hoverOffset = 5;
            }
            categoryChart.update();

            if (donutLegendEl) {
                donutLegendEl.innerHTML = '';
                if (!cats.length || total <= 0) {
                    const li = document.createElement('li');
                    li.className = 'dash-legend-empty';
                    li.textContent = 'Chưa có doanh thu hoàn thành để phân bổ.';
                    donutLegendEl.append(li);
                } else {
                    cats.forEach((cat, idx) => {
                        const pct = (Number(cat.sales) / total * 100).toFixed(1).replace('.', ',');
                        const li = document.createElement('li');
                        const dot = document.createElement('span');
                        dot.className = 'dash-legend-dot';
                        dot.style.backgroundColor = PALETTE[idx % PALETTE.length];
                        const name = document.createElement('span');
                        name.className = 'dash-legend-name';
                        name.textContent = cat.label;
                        const pctEl = document.createElement('strong');
                        pctEl.className = 'dash-legend-pct';
                        pctEl.textContent = `${pct}%`;
                        li.append(dot, name, pctEl);
                        donutLegendEl.append(li);
                    });
                }
            }
        }
    };

    const renderSummary = () => {
        const setText = (selector, text) => {
            const el = root.querySelector(selector);
            if (el) el.textContent = text;
        };
        setText('[data-kpi="sales"]', formatVnd(state.sales));
        setText('[data-kpi="cash"]', formatVnd(state.cash));
        setText('[data-kpi="unpaid"]', formatVnd(state.unpaid));
        setText('[data-kpi="average"]', formatVnd(state.average));
        setText('[data-kpi="customers"]', `${state.newCustomers} khách mới · ${state.returning} quay lại`);
        setText('[data-dash-pending-count]', String(state.pendingTotal));

        const alertBar = root.querySelector('[data-dash-alert-bar]');
        if (alertBar) alertBar.hidden = Number(state.pendingTotal) <= 0;

        if (state.liveCounts) {
            setText('[data-pill="pending"]', String(state.liveCounts.pending ?? 0));
            setText('[data-pill="preparing"]', String(state.liveCounts.preparing ?? 0));
            setText('[data-pill="ready"]', String(state.liveCounts.ready ?? 0));
            setText('[data-pill="delivering"]', String(state.liveCounts.delivering ?? 0));
        }

        if (state.links) {
            const setHref = (key, url) => {
                const el = root.querySelector(`[data-kpi-link="${key}"]`);
                if (el && url) el.href = url;
            };
            setHref('completed', state.links.completed);
            setHref('average', state.links.completed);
            setHref('receipts', state.links.receipts);
            setHref('payments', state.links.payments);
        }

        const topList = root.querySelector('[data-top-list]');
        if (topList && Array.isArray(state.top)) {
            topList.innerHTML = '';
            if (!state.top.length) {
                const p = document.createElement('p');
                p.className = 'dash-muted-line';
                p.textContent = 'Chưa có món bán hoàn thành trong khoảng này.';
                topList.append(p);
            } else {
                state.top.forEach((item, idx) => {
                    const row = document.createElement('div');
                    row.className = 'dash-top-row';
                    const rank = document.createElement('span');
                    rank.className = 'dash-top-rank';
                    rank.textContent = String(idx + 1);
                    const info = document.createElement('div');
                    info.className = 'dash-top-info';
                    const strong = document.createElement('strong');
                    strong.textContent = item.name;
                    const small = document.createElement('small');
                    small.textContent = `${item.quantity} phần`;
                    info.append(strong, small);
                    const sales = document.createElement('strong');
                    sales.className = 'numeric dash-top-sales';
                    sales.textContent = formatVnd(item.sales);
                    row.append(rank, info, sales);
                    topList.append(row);
                });
            }
        }
    };

    const loadRange = async (range, from = '', to = '') => {
        const url = new URL(root.dataset.endpoint || location.href, location.origin);
        url.searchParams.set('range', range);
        if (range === 'custom' && from && to) {
            url.searchParams.set('from', from);
            url.searchParams.set('to', to);
        }
        root.classList.add('is-loading');
        try {
            const resp = await fetch(url.href, {
                headers: { 'X-Dashboard-Partial': '1', Accept: 'application/json' },
                cache: 'no-store',
            });
            if (!resp.ok || resp.redirected) {
                location.href = url.href;
                return;
            }
            state = await resp.json();
            if (range === 'year') mode = 'monthly';
            else if (range === 'today' || range === 'week') mode = 'daily';
            history.replaceState(null, '', url.href);
            renderSummary();
            renderCharts();
        } catch {
            location.href = url.href;
        } finally {
            root.classList.remove('is-loading');
        }
    };

    modeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            mode = btn.dataset.chartMode === 'monthly' ? 'monthly' : 'daily';
            renderCharts();
        });
    });

    if (rangeSelect && popover) {
        rangeSelect.addEventListener('change', () => {
            const val = rangeSelect.value;
            if (val === 'custom') {
                popover.hidden = false;
                const today = new Date().toISOString().slice(0, 10);
                if (fromInput && !fromInput.value) fromInput.value = today;
                if (toInput && !toInput.value) toInput.value = today;
                fromInput?.focus();
            } else {
                popover.hidden = true;
                loadRange(val);
            }
        });
    }

    closePopoverBtn?.addEventListener('click', () => {
        if (popover) popover.hidden = true;
    });

    document.addEventListener('click', (event) => {
        if (popover && !popover.hidden && !form?.contains(event.target)) {
            popover.hidden = true;
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && popover && !popover.hidden) {
            popover.hidden = true;
            rangeSelect?.focus();
        }
    });

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        const val = rangeSelect?.value || 'today';
        if (val === 'custom') {
            if (!fromInput?.value || !toInput?.value) return;
            if (toInput.value < fromInput.value) {
                toInput.setCustomValidity('Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.');
                toInput.reportValidity();
                return;
            }
            toInput.setCustomValidity('');
            if (popover) popover.hidden = true;
            loadRange('custom', fromInput.value, toInput.value);
        } else {
            loadRange(val);
        }
    });

    renderCharts();
}
