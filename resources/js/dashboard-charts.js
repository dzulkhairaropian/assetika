import '../css/it-dashboard.css';
import { brandColor } from './brand';

const number = new Intl.NumberFormat('en-US');
const font = { family: 'Outfit, system-ui, sans-serif', size: 12 };

function renderTimeline(container, type, labels, series) {
    const dark = document.documentElement.classList.contains('dark');
    const foreground = dark ? '#d0d5dd' : '#475467';
    const ticks = { font, color: foreground, precision: 0, maxRotation: 0 };
    const grid = { display: false };
    const border = { display: false };
    const canvas = container.querySelector('canvas');
    const hasData = series.some(item => item.data.some(value => value > 0));
    container.querySelector('p').hidden = hasData;
    canvas.hidden = !hasData;
    if (!hasData) return;

    return new window.Chart(canvas, {
        type,
        data: {
            labels,
            datasets: series.map(({ label, data, color }, index) => ({
                label,
                data,
                borderColor: color,
                backgroundColor({ chart }) {
                    if (type === 'bar' || !chart.chartArea) return color;
                    const { top, bottom } = chart.chartArea;
                    const gradient = chart.ctx.createLinearGradient(0, top, 0, bottom);
                    gradient.addColorStop(0, color + '38');
                    gradient.addColorStop(1, color + '00');
                    return gradient;
                },
                borderWidth: type === 'bar' ? 0 : 2.5,
                borderDash: index ? [5, 3] : [],
                borderRadius: 4,
                maxBarThickness: 32,
                cubicInterpolationMode: 'monotone',
                fill: true,
                pointRadius: 0,
                pointHoverRadius: 4,
                pointBackgroundColor: color,
            })),
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            interaction: { intersect: false, mode: 'index' },
            plugins: {
                legend: { display: false },
                tooltip: { padding: 10, cornerRadius: 8, titleFont: font, bodyFont: font },
            },
            scales: {
                x: { grid, border, ticks: { ...ticks, autoSkipPadding: 16 } },
                y: {
                    beginAtZero: true,
                    grid: { color: dark ? '#344054' : '#eaecf0' },
                    border: { display: false, dash: [4, 4] },
                    ticks: { ...ticks, maxTicksLimit: 6 },
                },
            },
        },
    });
}

function renderDataTable(table, labels, series) {
    const heading = table.tHead;
    const body = table.tBodies[0];
    heading.replaceChildren();
    body.replaceChildren();
    const row = heading.insertRow();
    for (const name of ['Period', ...series.map(item => item.label)]) {
        const cell = document.createElement('th');
        cell.scope = 'col';
        cell.textContent = name;
        row.append(cell);
    }
    labels.forEach((label, index) => {
        const row = body.insertRow();
        row.insertCell().textContent = label;
        series.forEach(item => row.insertCell().textContent = number.format(item.data[index]));
    });
}

function initTimeline(root) {
    const views = JSON.parse(root.querySelector('script').textContent);
    const plot = root.querySelector('[data-plot]');
    const values = root.querySelector('[data-values]');
    const toggle = root.querySelector('[data-toggle-table]');
    const totals = root.querySelector('[data-totals]');
    const title = root.querySelector('h2').textContent;
    let chart;

    function update() {
        const view = root.querySelector('[data-view][aria-pressed="true"]').dataset.view;
        const period = root.querySelector('[data-period][aria-pressed="true"]').dataset.period;
        const [, columns, periods] = views[view];
        const data = periods[period];
        const colors = [brandColor(), '#12b76a'];
        const series = Object.entries(columns).map(([key, label], index) => ({
            label, data: data[key], color: colors[index],
        }));

        totals.replaceChildren();
        for (const { label, data, color } of series) {
            const item = document.createElement('span');
            item.className = 'inline-flex items-center gap-1.5 text-sm';
            const dot = document.createElement('span');
            dot.className = 'size-2 rounded-full';
            dot.style.backgroundColor = color;
            const value = document.createElement('strong');
            value.className = 'font-semibold tabular-nums';
            value.textContent = number.format(data.reduce((sum, count) => sum + Number(count), 0));
            item.append(dot, label, value);
            totals.append(item);
        }

        chart?.destroy();
        chart = null;
        if (values.hidden) {
            chart = renderTimeline(plot, root.dataset.timeline, data.labels, series);
        } else {
            renderDataTable(values.querySelector('table'), data.labels, series);
            values.scrollTop = 0;
        }
    }

    root.querySelectorAll('[data-view], [data-period]').forEach(button => {
        button.addEventListener('click', () => {
            if (button.getAttribute('aria-pressed') === 'true') return;
            button.parentElement.querySelector('[aria-pressed="true"]').setAttribute('aria-pressed', 'false');
            button.setAttribute('aria-pressed', 'true');
            update();
        });
    });

    toggle.addEventListener('click', () => {
        values.hidden = !values.hidden;
        plot.hidden = !values.hidden;
        const action = values.hidden ? 'View data' : 'View chart';
        toggle.querySelector('span').textContent = action;
        toggle.setAttribute('aria-label', action + ' for ' + title);
        toggle.setAttribute('aria-pressed', String(!values.hidden));
        update();
    });

    update();
    return update;
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-records]').forEach(panel => {
        const input = panel.querySelector('input[type="search"]');
        if (!input) return;
        const rows = Array.from(panel.querySelectorAll('tbody tr'), row => ({
            row, text: row.textContent.replace(/\s+/g, ' ').toLowerCase(),
        }));
        input.addEventListener('input', () => {
            const query = input.value.trim().toLowerCase();
            for (const { row, text } of rows) row.hidden = !text.includes(query);
            panel.querySelector('[role="status"]').hidden = rows.some(({ row }) => !row.hidden);
        });
    });

    const timelines = Array.from(document.querySelectorAll('[data-timeline]'), initTimeline);
    const theme = new MutationObserver(() => timelines.forEach(update => update()));
    theme.observe(document.documentElement, { attributeFilter: ['class'] });
});

