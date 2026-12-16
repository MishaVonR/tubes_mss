<?php
declare(strict_types=1);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111a2e">
    <title>Container overview · Dockview</title>
    <style>
        :root {
            color-scheme: light;
            --ink: #17243b;
            --muted: #718097;
            --line: #e6ebf2;
            --surface: #fff;
            --canvas: #f3f6fb;
            --blue: #4169e1;
            --blue-soft: #edf2ff;
            --green: #16835d;
            --green-soft: #e9f7f1;
            --red: #bd4754;
            --red-soft: #fff0f1;
            --shadow: 0 14px 40px rgb(24 42 74 / 7%);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            background: var(--canvas);
            color: var(--ink);
            font: 15px/1.55 Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        button { font: inherit; }
        .topbar { background: #111a2e; color: #fff; }
        .topbar-inner, main { width: min(1120px, calc(100% - 40px)); margin: 0 auto; }
        .topbar-inner { height: 68px; display: flex; align-items: center; justify-content: space-between; }
        .brand { display: flex; align-items: center; gap: 11px; font-size: 15px; font-weight: 700; letter-spacing: .01em; }
        .brand-mark {
            width: 32px; height: 32px; display: grid; place-items: center; border-radius: 10px;
            background: #4169e1; color: #fff; font-size: 17px;
        }
        .topbar-note { color: #aeb9ce; font-size: 13px; }
        main { padding: 42px 0 64px; }
        .page-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 24px; margin-bottom: 28px; }
        .eyebrow { color: var(--blue); font-size: 11px; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; }
        h1 { margin: 5px 0 3px; font-size: clamp(27px, 4vw, 36px); letter-spacing: -.04em; line-height: 1.15; }
        .subtitle { margin: 0; color: var(--muted); }
        .refresh-button {
            display: inline-flex; align-items: center; gap: 8px; border: 1px solid var(--line); border-radius: 10px;
            background: var(--surface); color: var(--ink); padding: 10px 14px; cursor: pointer; font-weight: 650;
            box-shadow: 0 2px 6px rgb(24 42 74 / 3%);
        }
        .refresh-button:hover { border-color: #b7c7ec; background: #fbfcff; }
        .refresh-button:focus-visible { outline: 3px solid rgb(65 105 225 / 30%); outline-offset: 2px; }
        .summary-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 28px; }
        .summary-card, .container-card {
            border: 1px solid var(--line); border-radius: 16px; background: var(--surface); box-shadow: var(--shadow);
        }
        .summary-card { display: flex; align-items: center; gap: 15px; padding: 20px 22px; }
        .summary-icon { width: 44px; height: 44px; display: grid; place-items: center; border-radius: 13px; background: var(--blue-soft); color: var(--blue); font-size: 20px; }
        .summary-icon.running { background: var(--green-soft); color: var(--green); }
        .summary-label { color: var(--muted); font-size: 13px; font-weight: 600; }
        .summary-value { display: block; margin-top: 1px; font-size: 25px; font-weight: 750; line-height: 1.2; letter-spacing: -.03em; }
        .section-heading { display: flex; align-items: baseline; justify-content: space-between; gap: 16px; margin-bottom: 14px; }
        h2 { margin: 0; font-size: 18px; letter-spacing: -.02em; }
        #updated { color: var(--muted); font-size: 12px; }
        .container-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .container-card { min-width: 0; padding: 20px; }
        .container-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding-bottom: 16px; border-bottom: 1px solid var(--line); }
        .container-name { overflow-wrap: anywhere; margin: 0; font-size: 16px; font-weight: 720; }
        .container-image { overflow-wrap: anywhere; margin: 3px 0 0; color: var(--muted); font-size: 12px; }
        .state-badge { flex: 0 0 auto; border-radius: 999px; padding: 4px 9px; background: #f0f2f6; color: #667085; font-size: 11px; font-weight: 750; text-transform: capitalize; }
        .state-badge.running { background: var(--green-soft); color: var(--green); }
        .state-badge.error { background: var(--red-soft); color: var(--red); }
        .container-status { margin: 12px 0 18px; color: var(--muted); font-size: 12px; }
        .metric { margin-top: 14px; }
        .metric-line { display: flex; justify-content: space-between; gap: 12px; font-size: 12px; }
        .metric-label { color: var(--muted); font-weight: 650; }
        .metric-value { color: var(--ink); font-weight: 700; text-align: right; overflow-wrap: anywhere; }
        .meter { height: 6px; margin-top: 8px; overflow: hidden; border-radius: 99px; background: #edf0f5; }
        .meter-fill { height: 100%; border-radius: inherit; background: linear-gradient(90deg, #5179eb, #7d68dc); transition: width .3s ease; }
        .meter-fill.memory { background: linear-gradient(90deg, #20a477, #69c5a1); }
        .empty-state, .error-state {
            grid-column: 1 / -1; border: 1px dashed #cfd8e6; border-radius: 16px; background: #fff; padding: 34px 22px;
            color: var(--muted); text-align: center;
        }
        .empty-state strong { display: block; margin-bottom: 4px; color: var(--ink); font-size: 15px; }
        .error-state { border-color: #f0c4c8; background: var(--red-soft); color: var(--red); }
        footer { margin-top: 26px; color: #8a96a9; font-size: 11px; text-align: center; }
        @media (max-width: 680px) {
            .topbar-inner, main { width: min(100% - 28px, 1120px); }
            main { padding-top: 30px; }
            .topbar-note { display: none; }
            .page-heading { align-items: flex-start; flex-direction: column; gap: 16px; }
            .container-grid { grid-template-columns: 1fr; }
            .summary-grid { gap: 10px; }
            .summary-card { gap: 10px; padding: 14px; }
            .summary-icon { width: 38px; height: 38px; }
            .summary-value { font-size: 22px; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand"><span class="brand-mark" aria-hidden="true">D</span><span>Dockview</span></div>
            <span class="topbar-note">Infrastructure overview</span>
        </div>
    </header>
    <main>
        <section class="page-heading" aria-labelledby="page-title">
            <div>
                <div class="eyebrow">Live monitoring</div>
                <h1 id="page-title">Container overview</h1>
                <p class="subtitle">Health and resource usage across your Docker host.</p>
            </div>
            <button type="button" class="refresh-button" id="refresh" aria-label="Refresh container data">
                <span aria-hidden="true">↻</span> Refresh
            </button>
        </section>

        <section class="summary-grid" aria-label="Container summary">
            <article class="summary-card">
                <span class="summary-icon" aria-hidden="true">▦</span>
                <div><span class="summary-label">Total containers</span><strong class="summary-value" id="total-count">—</strong></div>
            </article>
            <article class="summary-card">
                <span class="summary-icon running" aria-hidden="true">✓</span>
                <div><span class="summary-label">Running</span><strong class="summary-value" id="running-count">—</strong></div>
            </article>
        </section>

        <section aria-labelledby="containers-heading">
            <div class="section-heading">
                <h2 id="containers-heading">All containers</h2>
                <span id="updated" role="status" aria-live="polite">Connecting to Docker…</span>
            </div>
            <p id="error" class="error-state" role="alert" hidden></p>
            <div id="containers" class="container-grid" aria-live="polite"></div>
        </section>
        <footer>Updates automatically every 5 seconds</footer>
    </main>
    <script>
        const formatBytes = (bytes) => {
            if (bytes === null || bytes === undefined) return '—';
            const units = ['B', 'KiB', 'MiB', 'GiB'];
            let value = bytes;
            let unit = 0;
            while (value >= 1024 && unit < units.length - 1) {
                value /= 1024;
                unit++;
            }
            return `${value.toFixed(1)} ${units[unit]}`;
        };

        function createMetric(label, value, fill, variant) {
            const metric = document.createElement('div');
            metric.className = 'metric';
            const line = document.createElement('div');
            line.className = 'metric-line';
            const labelElement = document.createElement('span');
            labelElement.className = 'metric-label';
            labelElement.textContent = label;
            const valueElement = document.createElement('span');
            valueElement.className = 'metric-value';
            valueElement.textContent = value;
            line.append(labelElement, valueElement);
            const meter = document.createElement('div');
            meter.className = 'meter';
            meter.setAttribute('aria-hidden', 'true');
            const bar = document.createElement('div');
            bar.className = `meter-fill ${variant || ''}`;
            bar.style.width = `${Math.max(0, Math.min(100, fill || 0))}%`;
            meter.appendChild(bar);
            metric.append(line, meter);
            return metric;
        }

        function renderContainer(container) {
            const card = document.createElement('article');
            card.className = 'container-card';

            const head = document.createElement('div');
            head.className = 'container-head';
            const identity = document.createElement('div');
            const name = document.createElement('h3');
            name.className = 'container-name';
            name.textContent = container.name || 'Unnamed container';
            const image = document.createElement('p');
            image.className = 'container-image';
            image.textContent = container.image || 'Unknown image';
            identity.append(name, image);

            const state = document.createElement('span');
            state.className = `state-badge ${container.state === 'running' ? 'running' : 'error'}`;
            state.textContent = container.state || 'unknown';
            head.append(identity, state);

            const status = document.createElement('p');
            status.className = 'container-status';
            status.textContent = container.status || 'Status unavailable';
            card.append(head, status);

            const cpu = Number(container.cpu_percent);
            const hasCpu = container.cpu_percent !== null && Number.isFinite(cpu);
            card.appendChild(createMetric(
                'CPU usage',
                hasCpu ? `${cpu.toFixed(1)}%` : (container.metrics_error || 'Not available'),
                hasCpu ? cpu : 0,
                ''
            ));

            const memory = container.memory;
            const hasMemory = memory && Number.isFinite(Number(memory.usage)) && Number(memory.limit) > 0;
            const memoryPercent = hasMemory ? Number(memory.usage) / Number(memory.limit) * 100 : 0;
            card.appendChild(createMetric(
                'Memory',
                hasMemory ? `${formatBytes(memory.usage)} / ${formatBytes(memory.limit)}` : 'Not available',
                memoryPercent,
                'memory'
            ));
            return card;
        }

        let isRefreshing = false;
        async function refresh() {
            if (isRefreshing) return;
            isRefreshing = true;
            const error = document.getElementById('error');
            const refreshButton = document.getElementById('refresh');
            refreshButton.disabled = true;
            try {
                const response = await fetch('/api/containers', { cache: 'no-store' });
                const data = await response.json();
                if (!response.ok) throw new Error(data.error || `Request failed (${response.status})`);
                const body = document.getElementById('containers');
                body.replaceChildren();
                const containers = Array.isArray(data.containers) ? data.containers : [];
                const running = containers.filter((container) => container.state === 'running').length;
                document.getElementById('total-count').textContent = String(containers.length);
                document.getElementById('running-count').textContent = String(running);
                if (containers.length === 0) {
                    const empty = document.createElement('div');
                    empty.className = 'empty-state';
                    const title = document.createElement('strong');
                    title.textContent = 'No containers found';
                    const detail = document.createElement('span');
                    detail.textContent = 'Containers will appear here when they are available on this Docker host.';
                    empty.append(title, detail);
                    body.appendChild(empty);
                } else {
                    for (const container of containers) body.appendChild(renderContainer(container));
                }
                error.textContent = '';
                error.hidden = true;
                document.getElementById('updated').textContent = `Last updated: ${new Date().toLocaleTimeString()}`;
            } catch (exception) {
                error.textContent = exception.message;
                error.hidden = false;
                document.getElementById('updated').textContent = 'Connection unavailable';
            } finally {
                isRefreshing = false;
                refreshButton.disabled = false;
            }
        }

        refresh();
        setInterval(refresh, 5000);
        document.getElementById('refresh').addEventListener('click', refresh);
    </script>
</body>
</html>
