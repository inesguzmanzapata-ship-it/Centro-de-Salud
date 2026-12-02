@extends('layouts.app')

@section('title', 'Reportes institucionales')

@section('content')
@php
    $counts    = $report['appointment_counts'];
    $total     = (int) $report['appointment_count'];
    $completed = (int) $counts['completed'];
    $rate      = $total > 0 ? round($completed / $total * 100, 1) : 0;
    $cm        = \Carbon\Carbon::createFromFormat('Y-m', $month);
    $monthLabel = $cm->copy()->locale('es')->translatedFormat('F Y');
    $prevMonth = $cm->copy()->subMonth()->format('Y-m');
    $nextMonth = $cm->copy()->addMonth()->format('Y-m');
    $docCount  = $report['doctors']->count();
    // Estos dos datos vienen del controlador; si aún no existen se muestra "—"
    $totalPatients = $report['total_patients'] ?? null;
    $todayCount    = $report['appointments_today'] ?? null;
    $docHeight = min(360, max(200, 50 + $docCount * 46));
@endphp

{{-- CSS propio: no depende de las clases compiladas de Tailwind --}}
<style>
    .rp { --teal:#0d9488; --green:#16a34a; --amber:#f59e0b; --red:#dc2626; --indigo:#6366f1; --slate:#334155;
          --ink:#0f172a; --muted:#64748b; --line:#e2e8f0; }
    .rp, .rp * { box-sizing: border-box; }
    .rp-head { display:flex; flex-wrap:wrap; align-items:flex-end; justify-content:space-between; gap:12px; margin-bottom:16px; }
    .rp-eyebrow { font-size:12px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#0f766e; margin:0; }
    .rp-title { font-size:26px; font-weight:800; color:var(--ink); margin:2px 0 0; }
    .rp-sub { font-size:13px; color:var(--muted); margin:2px 0 0; text-transform:capitalize; }
    .rp-actions { display:flex; flex-wrap:wrap; gap:10px; align-items:center; }
    .rp-month { display:flex; align-items:center; background:#fff; border:1px solid var(--line); border-radius:12px; padding:3px; }
    .rp-month a { padding:7px 11px; border-radius:9px; color:var(--muted); text-decoration:none; font-size:15px; }
    .rp-month a:hover { background:#f1f5f9; }
    .rp-month input { border:0; background:transparent; font-size:14px; font-weight:600; padding:6px 4px; outline:none; }
    .rp-btn { background:#0f766e; color:#fff; font-weight:600; font-size:14px; padding:10px 16px; border-radius:12px; text-decoration:none; }
    .rp-btn:hover { background:#115e59; }

    /* Indicadores */
    .rp-kpis { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:12px; margin-bottom:14px; }
    @media (max-width: 700px) { .rp-kpis { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
    .rp-kpi { background:#fff; border:1px solid var(--line); border-left:4px solid var(--c); border-radius:12px; padding:12px 14px; }
    .rp-kpi span { display:block; font-size:11px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
    .rp-kpi b { display:block; font-size:26px; line-height:1.1; margin-top:6px; color:var(--c); font-weight:800; }

    /* Tarjetas y gráficos */
    .rp-grid { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1.4fr); gap:14px; margin-bottom:14px; }
    @media (max-width: 820px) { .rp-grid { grid-template-columns:1fr; } }
    .rp-card { background:#fff; border:1px solid var(--line); border-radius:14px; padding:14px 16px; }
    .rp-card h2 { font-size:15px; font-weight:700; color:var(--ink); margin:0; }
    .rp-card .rp-hint { font-size:12px; color:var(--muted); margin:2px 0 10px; }
    .rp-chart { position:relative; width:100%; }
    .rp-donut { height:190px; }
    .rp-line { height:200px; }
    .rp-grid.eq { grid-template-columns:repeat(2, minmax(0,1fr)); }
    @media (max-width: 820px) { .rp-grid.eq { grid-template-columns:1fr; } }
    .rp-grid.tri { grid-template-columns:repeat(3, minmax(0,1fr)); }
    @media (max-width: 1000px) { .rp-grid.tri { grid-template-columns:1fr; } }
    .rp-legend { list-style:none; margin:10px 0 0; padding:0; display:grid; grid-template-columns:1fr 1fr; gap:4px 14px; font-size:12.5px; color:var(--muted); }
    .rp-legend li { display:flex; align-items:center; gap:6px; }
    .rp-legend i { width:9px; height:9px; border-radius:50%; background:var(--c); display:inline-block; }
    .rp-legend b { margin-left:auto; color:var(--ink); }
    .rp-rate { float:right; text-align:right; background:#f0fdf4; border-radius:10px; padding:5px 10px; }
    .rp-rate small { display:block; font-size:10px; font-weight:700; text-transform:uppercase; color:#15803d; }
    .rp-rate strong { font-size:17px; color:#15803d; }
    .rp-empty { text-align:center; color:#94a3b8; font-size:13px; padding:40px 0; }

    /* Tabla */
    .rp-tablehead { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; padding:12px 16px; border-bottom:1px solid var(--line); }
    .rp-tablehead input { border:1px solid #cbd5e1; border-radius:10px; padding:7px 12px; font-size:13px; }
    .rp-table { width:100%; border-collapse:collapse; font-size:13.5px; min-width:560px; }
    .rp-table th { text-align:left; font-size:11px; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); background:#f8fafc; padding:9px 16px; }
    .rp-table td { padding:10px 16px; border-top:1px solid #f1f5f9; color:#1e293b; }
    .rp-table tr:hover td { background:#f8fafc; }
    .rp-bar { display:inline-block; vertical-align:middle; width:90px; height:7px; background:#f1f5f9; border-radius:99px; overflow:hidden; margin-right:8px; }
    .rp-bar i { display:block; height:100%; border-radius:99px; }
    .rp-note { font-size:12px; color:var(--muted); margin-top:12px; }
</style>

<section class="rp">

    {{-- Encabezado --}}
    <div class="rp-head">
        <div>
            <p class="rp-eyebrow">Administración</p>
            <h1 class="rp-title">Reportes institucionales</h1>
            <p class="rp-sub">{{ $monthLabel }}</p>
        </div>
        <div class="rp-actions">
            <form id="monthForm" method="GET" action="{{ route('admin.reports.index') }}" class="rp-month">
                <a href="{{ route('admin.reports.index', ['month' => $prevMonth]) }}" title="Mes anterior">&larr;</a>
                <input id="month" name="month" type="month" value="{{ $month }}" required
                       onchange="document.getElementById('monthForm').submit()">
                <a href="{{ route('admin.reports.index', ['month' => $nextMonth]) }}" title="Mes siguiente">&rarr;</a>
            </form>
            <a class="rp-btn" href="{{ route('admin.reports.export', ['month' => $month]) }}">Descargar CSV</a>
        </div>
    </div>

    {{-- Indicadores: una sola fila compacta --}}
    <div class="rp-kpis">
        <div class="rp-kpi" style="--c:#334155"><span>Citas del mes</span><b data-count="{{ $total }}">{{ $total }}</b></div>
        <div class="rp-kpi" style="--c:#0ea5e9"><span>Citas para hoy</span><b data-count="{{ is_null($todayCount) ? '' : (int) $todayCount }}">{{ is_null($todayCount) ? '—' : (int) $todayCount }}</b></div>
        <div class="rp-kpi" style="--c:#f59e0b"><span>Pendientes</span><b data-count="{{ (int) $counts['pending'] }}">{{ (int) $counts['pending'] }}</b></div>
        <div class="rp-kpi" style="--c:#0d9488"><span>Confirmadas</span><b data-count="{{ (int) $counts['confirmed'] }}">{{ (int) $counts['confirmed'] }}</b></div>
        <div class="rp-kpi" style="--c:#16a34a"><span>Completadas</span><b data-count="{{ $completed }}">{{ $completed }}</b></div>
        <div class="rp-kpi" style="--c:#dc2626"><span>Citas canceladas</span><b data-count="{{ (int) $counts['cancelled'] }}">{{ (int) $counts['cancelled'] }}</b></div>
        <div class="rp-kpi" style="--c:#8b5cf6"><span>Médicos</span><b data-count="{{ $docCount }}">{{ $docCount }}</b></div>
        <div class="rp-kpi" style="--c:#6366f1"><span>Pacientes registrados</span><b data-count="{{ is_null($totalPatients) ? '' : (int) $totalPatients }}">{{ is_null($totalPatients) ? '—' : number_format($totalPatients) }}</b></div>
    </div>

    {{-- Gráficos pequeños, lado a lado --}}
    <div class="rp-grid">
        <article class="rp-card">
            <h2>Estado general</h2>
            <p class="rp-hint">Distribución de las citas del mes.</p>
            @if ($total > 0)
                <div class="rp-chart rp-donut"><canvas id="chartEstados"></canvas></div>
                <ul class="rp-legend">
                    @foreach ([
                        ['Pendientes',  $counts['pending'],   '#f59e0b'],
                        ['Confirmadas', $counts['confirmed'], '#0d9488'],
                        ['Completadas', $counts['completed'], '#16a34a'],
                        ['Canceladas',  $counts['cancelled'], '#dc2626'],
                    ] as [$name, $n, $color])
                        <li style="--c:{{ $color }}"><i></i>{{ $name }}<b>{{ $n }} ({{ round($n / $total * 100) }}%)</b></li>
                    @endforeach
                </ul>
            @else
                <p class="rp-empty">No hay citas en este mes.</p>
            @endif
        </article>

        <article class="rp-card">
            <div class="rp-rate"><small>Atención global</small><strong>{{ number_format($rate, 1) }}%</strong></div>
            <h2>Citas por médico</h2>
            <p class="rp-hint">Asignadas frente a completadas.</p>
            @if ($docCount > 0)
                <div class="rp-chart" style="height: {{ $docHeight }}px"><canvas id="chartMedicos"></canvas></div>
            @else
                <p class="rp-empty">No hay médicos registrados.</p>
            @endif
        </article>
    </div>

    {{-- Actividad diaria y tendencia --}}
    <div class="rp-grid tri">
        <article class="rp-card">
            <h2>Actividad de citas</h2>
            <p class="rp-hint">Citas por día en {{ $monthLabel }}.</p>
            <div class="rp-chart rp-line"><canvas id="chartActividad"></canvas></div>
        </article>
        <article class="rp-card">
            <h2>Citas por especialidad</h2>
            <p class="rp-hint">Especialidades con mayor número de citas.</p>
            @if (count($report['specialties']['labels']) > 0)
                <div class="rp-chart rp-line"><canvas id="chartEspecialidad"></canvas></div>
            @else
                <p class="rp-empty">Sin especialidades asignadas.</p>
            @endif
        </article>
        <article class="rp-card">
            <h2>Tendencia mensual</h2>
            <p class="rp-hint">Evolución de citas en los últimos 6 meses.</p>
            <div class="rp-chart rp-line"><canvas id="chartTendencia"></canvas></div>
        </article>
    </div>

    {{-- Tabla por médico --}}
    <div class="rp-card" style="padding:0; overflow:hidden">
        <div class="rp-tablehead">
            <div>
                <h2>Actividad por médico</h2>
                <p class="rp-hint" style="margin:2px 0 0">Citas asignadas y consultas médicas completadas en el mes seleccionado.</p>
            </div>
            @if ($docCount > 5)
                <input id="doctorFilter" type="search" placeholder="Buscar médico...">
            @endif
        </div>
        <div style="overflow-x:auto">
            <table class="rp-table" id="doctorTable">
                <thead>
                    <tr><th>Médico</th><th>Citas asignadas</th><th>Consultas completadas</th><th>Atención</th></tr>
                </thead>
                <tbody>
                @forelse ($report['doctors'] as $doctor)
                    @php
                        $pct = (float) $doctor->attendance_rate;
                        $barColor = $pct >= 70 ? '#22c55e' : ($pct >= 40 ? '#f59e0b' : '#ef4444');
                    @endphp
                    <tr>
                        <td><strong>{{ $doctor->user->name }}</strong></td>
                        <td>{{ number_format($doctor->appointments_count) }}</td>
                        <td>{{ number_format($doctor->completed_appointments_count) }}</td>
                        <td>
                            <span class="rp-bar"><i style="width:{{ min(100, $pct) }}%; background:{{ $barColor }}"></i></span>
                            <strong>{{ number_format($pct, 1) }}%</strong>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="rp-empty">No hay médicos registrados.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="rp-note">El indicador de atención representa consultas completadas sobre citas asignadas; no evalúa resultados clínicos ni calidad profesional.</p>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        Chart.defaults.font.family = 'ui-sans-serif, system-ui, sans-serif';
        Chart.defaults.font.size = 11;
        Chart.defaults.maintainAspectRatio = false;

        // Números con animación
        document.querySelectorAll('[data-count]').forEach(el => {
            if (el.dataset.count === '') return;
            const target = parseInt(el.dataset.count, 10) || 0, start = performance.now(), dur = 700;
            (function tick(now) {
                const p = Math.min((now - start) / dur, 1);
                el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
                if (p < 1) requestAnimationFrame(tick);
            })(start);
        });

        // Dona pequeña con el total al centro
        const elEstados = document.getElementById('chartEstados');
        if (elEstados) {
            new Chart(elEstados, {
                type: 'doughnut',
                data: {
                    labels: ['Pendientes', 'Confirmadas', 'Completadas', 'Canceladas'],
                    datasets: [{
                        data: [{{ (int) $counts['pending'] }}, {{ (int) $counts['confirmed'] }}, {{ (int) $counts['completed'] }}, {{ (int) $counts['cancelled'] }}],
                        backgroundColor: ['#f59e0b', '#0d9488', '#16a34a', '#dc2626'],
                        borderWidth: 0,
                    }],
                },
                options: { cutout: '68%', plugins: { legend: { display: false } } },
                plugins: [{
                    id: 'centerText',
                    afterDraw(chart) {
                        const { ctx, chartArea: { left, right, top, bottom } } = chart;
                        const cx = (left + right) / 2, cy = (top + bottom) / 2;
                        ctx.save();
                        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                        ctx.fillStyle = '#0f172a'; ctx.font = '800 24px ui-sans-serif, system-ui';
                        ctx.fillText({{ $total }}, cx, cy - 5);
                        ctx.fillStyle = '#64748b'; ctx.font = '11px ui-sans-serif, system-ui';
                        ctx.fillText('Total', cx, cy + 15);
                        ctx.restore();
                    },
                }],
            });
        }

        // Barras horizontales por médico
        const elMedicos = document.getElementById('chartMedicos');
        if (elMedicos) {
            new Chart(elMedicos, {
                type: 'bar',
                data: {
                    labels: @json($report['doctors']->map(fn ($d) => $d->user->name ?? 'Sin nombre')->values()),
                    datasets: [
                        { label: 'Asignadas',   data: @json($report['doctors']->pluck('appointments_count')->values()),           backgroundColor: '#0d9488', borderRadius: 5, barThickness: 14 },
                        { label: 'Completadas', data: @json($report['doctors']->pluck('completed_appointments_count')->values()), backgroundColor: '#16a34a', borderRadius: 5, barThickness: 14 },
                    ],
                },
                options: {
                    indexAxis: 'y',
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } },
                    scales: {
                        x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef2f6' } },
                        y: { grid: { display: false } },
                    },
                },
            });
        }

        // Actividad por día (línea suave)
        new Chart(document.getElementById('chartActividad'), {
            type: 'line',
            data: {
                labels: @json($report['daily']['labels']),
                datasets: [{
                    label: 'Citas', data: @json($report['daily']['data']),
                    borderColor: '#6366f1', backgroundColor: 'rgba(99,102,241,.12)',
                    fill: true, tension: .4, pointRadius: 2, pointHoverRadius: 5,
                }],
            },
            options: {
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef2f6' } },
                    x: { grid: { display: false }, ticks: { maxTicksLimit: 15 } },
                },
            },
        });

        // Citas por especialidad (barras horizontales)
        const elEsp = document.getElementById('chartEspecialidad');
        if (elEsp) {
            new Chart(elEsp, {
                type: 'bar',
                data: {
                    labels: @json($report['specialties']['labels']),
                    datasets: [{ data: @json($report['specialties']['data']), backgroundColor: '#22d3ee', borderRadius: 6, maxBarThickness: 36 }],
                },
                options: {
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef2f6' } },
                        x: { grid: { display: false } },
                    },
                },
            });
        }

        // Tendencia de 6 meses
        new Chart(document.getElementById('chartTendencia'), {
            type: 'line',
            data: {
                labels: @json($report['trend']['labels']),
                datasets: [{
                    label: 'Citas', data: @json($report['trend']['data']),
                    borderColor: '#16a34a', backgroundColor: 'rgba(22,163,74,.12)',
                    fill: true, tension: .4, pointRadius: 4, pointBackgroundColor: '#fff', pointBorderWidth: 2,
                }],
            },
            options: {
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef2f6' } },
                    x: { grid: { display: false } },
                },
            },
        });

        // Buscador de médicos
        const filter = document.getElementById('doctorFilter');
        if (filter) {
            filter.addEventListener('input', () => {
                const q = filter.value.toLowerCase();
                document.querySelectorAll('#doctorTable tbody tr').forEach(tr => {
                    tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
                });
            });
        }
    </script>
</section>
@endsection