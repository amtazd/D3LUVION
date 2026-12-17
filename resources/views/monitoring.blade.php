@extends('layouts.app')

@section('title', $nodeHilir->REGION ?? $nodeHulu->REGION ?? 'Monitoring Sensor')

@section('content')
@php
    $isStaffLoggedIn = session()->has('user_id');
@endphp

<style>
    /* Medium Compact Layout */
    .dashboard-grid {
        gap: 16px;
    }

    .main-column {
        gap: 12px !important;
    }

    .side-column {
        gap: 16px !important;
    }

    /* Padding Kotak yang Proporsional */
    .dashboard-grid .stat-card {
        padding: 12px 16px;
    }

    .dashboard-grid .status-card {
        padding: 16px 20px;
    }

    .widget-card {
        padding: 16px 20px;
        margin-bottom: 0;
    }

    .camera-card {
        padding: 12px 16px !important;
        margin: 0 !important;
    }

    /* Ukuran Font Menengah */
    .stat-card .value {
        font-size: 28px !important;
    }

    .stat-card .label {
        font-size: 12px;
        margin-bottom: 6px;
    }

    .section-title {
        font-size: 16px;
        margin-bottom: 12px !important;
        margin-top: 8px !important;
    }

    .status-card h2 {
        font-size: 18px;
        margin-bottom: 4px;
    }

    .status-card p {
        font-size: 13px;
        margin-bottom: 0;
    }

    .status-meta-row {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-top: 6px;
    }

    .node-last-update {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11px;
        opacity: 0.88;
        margin-top: 6px;
    }

    .battery-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11px;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.22);
        color: inherit;
    }

    /* Tinggi Peta dan Grafik Menengah */
    .map-container {
        height: 180px !important;
        border-radius: 8px;
    }

    .chart-card {
        min-height: 200px !important;
        padding: 16px !important;
    }

    .dashboard-grid .stats-grid {
        gap: 12px !important;
        margin-bottom: 8px !important;
    }

    /* Item lokasi mode read-only (publik) */
    .location-item.readonly-item {
        cursor: pointer;
    }
</style>

<div class="dashboard-grid">
    <!-- Main Column -->
    <div class="main-column">

        <!-- Status Cards -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 8px;">
            <div class="status-card interactive-card">
                <div>
                    <h2 id="huluRegionTitle">{{ $nodeHulu->REGION ?? 'Node Hulu' }}</h2>
                    <p id="huluSiteSubtitle">Hulu{{ isset($nodeHulu->SITE) ? ' • Site ' . $nodeHulu->SITE : '' }}</p>
                    <div class="status-meta-row">
                        <div class="online-badge" id="huluOnlineBadge">🟡 MEMUAT</div>
                        <span class="battery-chip" id="huluBatteryBadge"><i class="fas fa-battery-half"></i> --%</span>
                    </div>
                    <div class="node-last-update" id="huluLastUpdate">
                        <i class="fas fa-clock"></i> Update: --
                    </div>
                </div>
                <div class="status-badge" id="huluStatus">MENUNGGU</div>
            </div>

            <div class="status-card interactive-card">
                <div>
                    <h2 id="hilirRegionTitle">{{ $nodeHilir->REGION ?? 'Node Hilir' }}</h2>
                    <p id="hilirSiteSubtitle">Hilir{{ isset($nodeHilir->SITE) ? ' • Site ' . $nodeHilir->SITE : '' }}</p>
                    <div class="status-meta-row">
                        <div class="online-badge" id="hilirOnlineBadge">🟡 MEMUAT</div>
                        <span class="battery-chip" id="hilirBatteryBadge"><i class="fas fa-battery-half"></i> --%</span>
                    </div>
                    <div class="node-last-update" id="hilirLastUpdate">
                        <i class="fas fa-clock"></i> Update: --
                    </div>
                </div>
                <div class="status-badge" id="hilirStatus">MENUNGGU</div>
            </div>
        </div>

        <!-- Data Statistik Grouped -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
            <!-- Bagian Hulu -->
            <div style="background: rgba(255, 255, 255, 0.5); padding: 12px; border-radius: 12px; border: 1px dashed #cbd5e1;">
                <div class="section-title" style="margin-top: 0; margin-bottom: 12px; color: var(--success-color); font-size: 15px;">
                    <i class="fas fa-tint"></i> Sensor Node Hulu
                </div>

                <div class="stats-grid" style="grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="stat-card interactive-card">
                        <div class="label">Ketinggian (Cm)</div>
                        <div class="value" id="huluLevel">--</div>
                    </div>

                    <div class="stat-card interactive-card">
                        <div class="label">Arus (L/min)</div>
                        <div class="value red" id="huluFlow">--</div>
                    </div>

                    <div class="stat-card interactive-card">
                        <div class="label">Curah Hujan (mm/j)</div>
                        <div class="value" id="huluRain">--</div>
                    </div>

                    <div class="stat-card interactive-card">
                        <div class="label">Angin (km/j)</div>
                        <div class="value" id="huluWind">--</div>
                    </div>
                </div>
            </div>

            <!-- Bagian Hilir -->
            <div style="background: rgba(255, 255, 255, 0.5); padding: 12px; border-radius: 12px; border: 1px dashed #cbd5e1;">
                <div class="section-title" style="margin-top: 0; margin-bottom: 12px; color: var(--primary-blue); font-size: 15px;">
                    <i class="fas fa-water"></i> Sensor Node Hilir
                </div>

                <div class="stats-grid" style="grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="stat-card interactive-card">
                        <div class="label">Ketinggian (Cm)</div>
                        <div class="value" id="hilirLevel">--</div>
                    </div>

                    <div class="stat-card interactive-card">
                        <div class="label">Arus (L/min)</div>
                        <div class="value green" id="hilirFlow">--</div>
                    </div>

                    <div class="stat-card interactive-card">
                        <div class="label">Curah Hujan (mm/j)</div>
                        <div class="value" id="hilirRain">--</div>
                    </div>

                    <div class="stat-card interactive-card">
                        <div class="label">Angin (km/j)</div>
                        <div class="value" id="hilirWind">--</div>
                    </div>
                </div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 300px 1fr; gap: 16px;">
            <!-- Kiri: Webcam -->
            <div style="display: flex; flex-direction: column; gap: 16px;">
                <div class="interactive-card" style="margin: 0; flex: 1; position: relative; overflow: hidden; display: flex; flex-direction: column; padding: 0; border-radius: 12px; border: 1px solid rgba(229, 231, 235, 0.8);">
                    <div class="camera-header" style="position: absolute; top: 0; left: 0; right: 0; z-index: 10; background: rgba(0,0,0,0.6); padding: 8px 12px; border-radius: 8px 8px 0 0; color: white;">
                        <span>Webcam Hulu</span>
                        <span class="clockWidgetTime">--:--</span>
                    </div>

                    <div class="recording-dot" style="position: absolute; top: 12px; right: 12px; z-index: 10;"></div>

                    <div style="flex: 1; background: #000; display: flex; align-items: center; justify-content: center; min-height: 150px; border-radius: 8px;">
                        <img id="streamHulu" src="" alt="Live Feed Hulu" style="display: none; width: 100%; height: 100%; object-fit: cover; border-radius: 8px;">

                        <div id="placeholderHulu" style="text-align: center; color: white;">
                            <i class="fas fa-video fa-2x" style="opacity: 0.5; margin-bottom: 8px;"></i>
                            <p style="font-size: 12px; margin: 0;">Menunggu stream...</p>
                        </div>
                    </div>
                </div>

                <div class="interactive-card" style="margin: 0; flex: 1; position: relative; overflow: hidden; display: flex; flex-direction: column; padding: 0; border-radius: 12px; border: 1px solid rgba(229, 231, 235, 0.8);">
                    <div class="camera-header" style="position: absolute; top: 0; left: 0; right: 0; z-index: 10; background: rgba(0,0,0,0.6); padding: 8px 12px; border-radius: 8px 8px 0 0; color: white;">
                        <span>Webcam Hilir</span>
                        <span class="clockWidgetTime">--:--</span>
                    </div>

                    <div class="recording-dot" style="position: absolute; top: 12px; right: 12px; z-index: 10;"></div>

                    <div style="flex: 1; background: #000; display: flex; align-items: center; justify-content: center; min-height: 150px; border-radius: 8px;">
                        <img id="streamHilir" src="" alt="Live Feed Hilir" style="display: none; width: 100%; height: 100%; object-fit: cover; border-radius: 8px;">

                        <div id="placeholderHilir" style="text-align: center; color: white;">
                            <i class="fas fa-video fa-2x" style="opacity: 0.5; margin-bottom: 8px;"></i>
                            <p style="font-size: 12px; margin: 0;">Menunggu stream...</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kanan: Grafik Ketinggian Air 2 Node (Hulu & Hilir) -->
            <div class="chart-card interactive-card" style="margin: 0; min-height: 200px;">
                <div class="section-title" style="margin-bottom: 0;">Grafik Ketinggian Air (Hulu & Hilir)</div>

                <div style="display: flex; gap: 16px; align-items: center; flex-wrap: wrap;">
                    <span id="lastUpdateText" style="font-size: 13px; color: var(--text-secondary); background: white; padding: 6px 12px; border-radius: 6px; border: 1px solid var(--border-color);">
                        <i class="fas fa-clock"></i> Belum ada data
                    </span>

                    <div class="status-legend" style="margin: 0;">
                        <span><span style="display:inline-block; width:10px; height:10px; background:#2563eb; border-radius:50%;"></span> Hulu </span>
                        <span><span style="display:inline-block; width:10px; height:10px; background:#10b981; border-radius:50%;"></span> Hilir </span>
                        <span><span style="display:inline-block; width:10px; height:10px; background:#22c55e; border:1px solid #16a34a;"></span> Aman </span>
                        <span><span style="display:inline-block; width:10px; height:10px; background:#eab308; border:1px solid #ca8a04;"></span> Siaga </span>
                        <span><span style="display:inline-block; width:10px; height:10px; background:#ef4444; border:1px solid #dc2626;"></span> Darurat </span>
                    </div>
                </div>

                <div style="position: relative; height: 165px; width: 100%; margin-top: 8px;">
                    <canvas id="predictionChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Side Column -->
    <div class="side-column">
        <!-- Lokasi Lain (Dinamis dari LOCATIONS_DELUVION, klik untuk fetch sesuai NODE_ID / SITE) -->
        <div class="widget-card">
            <h3 class="section-title">Lokasi lain</h3>

            <div class="location-list">
                @forelse(($otherLocations ?? []) as $loc)
                    @php
                        $locName = $loc->REGION ?: ('Node ' . $loc->NODE_ID);
                    @endphp
                    <div class="location-item interactive-card {{ !$isStaffLoggedIn ? 'readonly-item' : '' }}"
                         style="cursor: pointer;"
                         onclick="selectLocationNode('{{ $loc->NODE_ID }}', '{{ addslashes((string) ($loc->SITE ?? '')) }}', '{{ addslashes((string) ($loc->REGION ?? '')) }}')">
                        <div class="location-icon"><i class="fas fa-map-marker-alt"></i></div>

                        <div class="location-info">
                            <h4>{{ $locName }}</h4>
                            <p>Site {{ $loc->SITE ?? '-' }} • Node {{ $loc->NODE_ID }}</p>
                        </div>
                    </div>
                @empty
                    <div class="location-item interactive-card {{ !$isStaffLoggedIn ? 'readonly-item' : '' }}"
                         style="cursor: pointer;"
                         onclick="selectLocationNode('', '', 'Puri Cinere Hijau')">
                        <div class="location-icon"><i class="fas fa-map-marker-alt"></i></div>

                        <div class="location-info">
                            <h4>Puri Cinere Hijau</h4>
                            <p>{{ $isStaffLoggedIn ? 'Klik untuk melihat detail sensor' : 'Titik pantau aktif' }}</p>
                        </div>
                    </div>

                    <div class="location-item interactive-card {{ !$isStaffLoggedIn ? 'readonly-item' : '' }}"
                         style="cursor: pointer;"
                         onclick="selectLocationNode('', '', 'Permata Depok Sektor Nilam')">
                        <div class="location-icon"><i class="fas fa-map-marker-alt"></i></div>

                        <div class="location-info">
                            <h4>Permata Depok Sektor Nilam</h4>
                            <p>{{ $isStaffLoggedIn ? 'Klik untuk melihat detail sensor' : 'Titik pantau aktif' }}</p>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Distribusi Titik Node -->
        <div class="widget-card interactive-card">
            <h3 class="section-title">Distribusi Titik Node</h3>

            <div class="node-badges">
                <span class="node-badge hulu interactive-card" id="badgeMapHulu" onclick="focusMap(huluCoords[0], huluCoords[1])">HULU</span>
                <span class="node-badge hilir interactive-card" id="badgeMapHilir" onclick="focusMap(hilirCoords[0], hilirCoords[1])">HILIR</span>
            </div>

            <div id="map" class="map-container"></div>
        </div>

        <!-- Time Widget -->
        <div style="margin-top: auto; padding: 20px;">
            <p style="color: var(--text-secondary); font-size: 14px;">Hari ini</p>

            <div class="time-widget interactive-card" id="clockWidget">
                <span class="clockWidgetTime">--:--</span>
                <span style="font-size:16px;">GMT+7</span>
            </div>
        </div>
    </div>
</div>

<script>
    const huluLevel = document.getElementById("huluLevel");
    const hilirLevel = document.getElementById("hilirLevel");
    const huluFlow = document.getElementById("huluFlow");
    const hilirFlow = document.getElementById("hilirFlow");
    const huluStatus = document.getElementById("huluStatus");
    const hilirStatus = document.getElementById("hilirStatus");

    // Data awal dari Laravel Controller (Supabase)
    let latestHuluLog = @json($latestHulu ?? null);
    let latestHilirLog = @json($latestHilir ?? null);
    let huluDevice = @json($huluStatus ?? null);
    let hilirDevice = @json($hilirStatus ?? null);
    let backendError = false;
    let fetching = false;
    let activeAbortController = null;
    let huluHistory = @json($huluHistory ?? []);
    let hilirHistory = @json($hilirHistory ?? []);
    let nodeHuluData = @json($nodeHulu ?? null);
    let nodeHilirData = @json($nodeHilir ?? null);

    // Filter parameter aktif berdasarkan card Lokasi Lain yang diklik
    let selectedNodeId = "";
    let selectedSite = "";
    let selectedRegion = "";

    // Koordinat dari LOCATIONS_DELUVION (fallback ke koordinat default jika kosong)
    let huluCoords = [
        nodeHuluData?.LATITUDE ? parseFloat(nodeHuluData.LATITUDE) : -6.342,
        nodeHuluData?.LONGITUDE ? parseFloat(nodeHuluData.LONGITUDE) : 106.738
    ];
    let hilirCoords = [
        nodeHilirData?.LATITUDE ? parseFloat(nodeHilirData.LATITUDE) : -6.350,
        nodeHilirData?.LONGITUDE ? parseFloat(nodeHilirData.LONGITUDE) : 106.745
    ];

    const ctx = document.getElementById("predictionChart");
    let chart = null;

    if (ctx && typeof Chart !== "undefined") {
        chart = new Chart(ctx.getContext("2d"), {
            type: "line",
            data: {
                labels: [],
                datasets: [
                    {
                        label: "Hulu (cm)",
                        data: [],
                        borderColor: "#2563eb",
                        backgroundColor: "rgba(37, 99, 235, 0.12)",
                        borderWidth: 2,
                        fill: true,
                        tension: 0.35,
                        spanGaps: true,
                        pointRadius: 3,
                        pointBackgroundColor: "#2563eb",
                        pointBorderColor: "#fff",
                    },
                    {
                        label: "Hilir (cm)",
                        data: [],
                        borderColor: "#10b981",
                        backgroundColor: "rgba(16, 185, 129, 0.12)",
                        borderWidth: 2,
                        fill: true,
                        tension: 0.35,
                        spanGaps: true,
                        pointRadius: 3,
                        pointBackgroundColor: "#10b981",
                        pointBorderColor: "#fff",
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: "index",
                    intersect: false
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        suggestedMax: 150,
                        grid: {
                            borderDash: [2, 4],
                            color: "#e5e7eb"
                        },
                        ticks: {
                            callback: (val) => `${val} cm`
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: true,
                        position: "top",
                        labels: {
                            boxWidth: 12,
                            font: {
                                size: 11,
                                weight: "600"
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: (context) => {
                                const val = context.parsed.y;
                                return `${context.dataset.label}: ${val !== null ? val + " cm" : "--"}`;
                            }
                        }
                    }
                }
            }
        });
    }

    function getRawLogTimestamp(logData) {
        if (!logData) return null;
        return logData.TIME_RAN || logData.TIME_STE || logData.TIME_RAB || logData.EXTRACTED || null;
    }

    function parseLogTime(value) {
        try {
            if (!value) return null;

        if (typeof value === "string") {
            let timestamp = value.trim()
                .replace(" ", "T")
                .replace(/(\.\d{3})\d+/, "$1")
                .replace(/(T.*[+-]\d{2})$/, "$1:00");

                if (!/(Z|[+-]\d{2}:?\d{2})$/i.test(timestamp)) {
                    timestamp += "Z";
                }

                return new Date(timestamp);
            }

            return new Date(value);
        } catch (error) {
            return null;
        }
    }

    function formatWibTimestamp(rawValue) {
        const parsed = parseLogTime(rawValue);
        if (!parsed || Number.isNaN(parsed.getTime())) {
            return rawValue ? String(rawValue) : "--";
        }

        return parsed.toLocaleString("id-ID", {
            timeZone: "Asia/Jakarta",
            day: "2-digit",
            month: "short",
            year: "numeric",
            hour: "2-digit",
            minute: "2-digit",
            second: "2-digit"
        }) + " WIB";
    }

    function isDeviceOnline(device) {
        return !backendError && device?.DEVICE_STATUS === "ONLINE";
    }

    function normalizeWaterStatus(status) {
        if (!status) return "OFFLINE";

        const value = String(status).trim().toLowerCase();
        if (value === "aman") return "AMAN";
        if (value === "siaga") return "SIAGA";
        if (value === "waspada") return "WASPADA";
        if (value === "darurat") return "DARURAT";

        return String(status).trim().toUpperCase();
    }

    function getWaterStatusColor(status) {
        const value = normalizeWaterStatus(status);
        if (value === "AMAN") return "var(--success-color)";
        if (value === "SIAGA") return "#eab308";
        if (value === "WASPADA") return "#f97316";
        if (value === "DARURAT") return "var(--danger-color)";

        return "#94a3b8";
    }

    function updateStatusBadge(element, isOnline, logData) {
        if (!element) return;
        const status = normalizeWaterStatus(logData?.WATER_STATUS);
        element.innerText = status;
        element.style.backgroundColor = getWaterStatusColor(status);
        element.title = "Status berdasarkan pembacaan terakhir, bukan jaminan kondisi saat ini";
    }

    function updateOnlineBadge(elementId, device) {
        const badge = document.getElementById(elementId);
        if (!badge) return;
        const online = isDeviceOnline(device);
        badge.innerText = backendError ? "⚠ KONEKSI DATA GAGAL" : !device ? "🟡 UNKNOWN" : online ? "🟢 ONLINE" : "🔴 OFFLINE";
        badge.style.backgroundColor = backendError || !device ? "#64748b" : online ? "rgba(255, 255, 255, 0.2)" : "var(--danger-color)";
    }

    function updateBatteryBadge(elementId, logData) {
        const badge = document.getElementById(elementId);
        if (!badge) return;

        const rawBatt = logData?.BATTERY;
        if (rawBatt === undefined || rawBatt === null || rawBatt === "") {
            badge.innerHTML = `<i class="fas fa-battery-empty"></i> N/A`;
            return;
        }

        const num = Number(String(rawBatt).replace("%", "").trim());
        if (Number.isNaN(num)) {
            badge.textContent = "N/A";
            return;
        }

        const pct = Math.max(0, Math.min(100, Math.round(num)));
        let icon = "fa-battery-full";
        if (pct < 20) icon = "fa-battery-quarter";
        else if (pct < 50) icon = "fa-battery-half";
        else if (pct < 85) icon = "fa-battery-three-quarters";

        badge.innerHTML = `<i class="fas ${icon}"></i> ${pct}%`;
    }

    function updateNodeLastUpdate(elementId, logData) {
        const el = document.getElementById(elementId);
        if (!el) return;

        const rawTimeRan = logData?.TIME_RAN ?? null;
        if (!rawTimeRan) {
            el.innerHTML = `<i class="fas fa-clock"></i> Update: --`;
            return;
        }

        el.innerHTML = `<i class="fas fa-clock"></i> Update: ${formatWibTimestamp(rawTimeRan)}`;
    }

    function setSensorValue(element, value, unit, device, field) {
        if (!element) return;
        const diagnostic = backendError || !device
            ? null
            : device.DEVICE_STATUS === "OFFLINE"
                ? false
                : isDeviceOnline(device)
                    ? device.SENSOR_ACTIVE?.[field] ?? null
                    : null;
        const hasData = value !== undefined && value !== null && value !== "";
        element.innerText = hasData ? `${value}${unit}` : "--";
        element.style.color = diagnostic === false ? "#ef4444" : diagnostic === true ? "" : "#64748b";
        const label = diagnostic === true ? "Online" : diagnostic === false ? "Offline" : "Unknown";
        element.title = `Sensor: ${label}; nilai pembacaan terakhir`;
        let note = element.parentElement.querySelector(".sensor-diagnostic");
        if (!note) {
            note = document.createElement("small");
            note.className = "sensor-diagnostic";
            element.after(note);
        }
        note.textContent = `Sensor: ${label}`;
    }

function updateCamera(node, logData) {
    const stream = document.getElementById(node === "hulu" ? "streamHulu" : "streamHilir");
    const placeholder = document.getElementById(node === "hulu" ? "placeholderHulu" : "placeholderHilir");

    if (!stream || !placeholder) return;

    const cameraUrl = logData?.PHOTO_URL || "";

    if (/^https:\/\//i.test(cameraUrl)) {
        stream.onload = function () {
            stream.style.display = "block";
            placeholder.style.display = "none";
        };

        stream.onerror = function () {
            stream.style.display = "none";
            placeholder.style.display = "block";
        };

        if (stream.getAttribute("src") !== cameraUrl) {
            stream.src = cameraUrl;
        } else if (stream.complete && stream.naturalWidth > 0) {
            stream.style.display = "block";
            placeholder.style.display = "none";
        }
    } else {
        stream.removeAttribute("src");
        stream.style.display = "none";
        placeholder.style.display = "block";
    }
}
    function updateLastUpdateText() {
        const lastUpdateEl = document.getElementById("lastUpdateText");
        if (!lastUpdateEl) return;

        const latestRaw = [latestHuluLog?.TIME_RAN, latestHilirLog?.TIME_RAN]
            .filter(Boolean)
            .map(raw => ({ raw, date: parseLogTime(raw) }))
            .filter(item => item.date && Number.isFinite(item.date.getTime()))
            .sort((a, b) => b.date.getTime() - a.date.getTime())[0] ?? null;

        if (latestRaw) {
            lastUpdateEl.innerHTML = `<i class="fas fa-clock"></i> Data Sensor Terakhir: ${formatWibTimestamp(latestRaw.raw)}`;
        } else {
            lastUpdateEl.innerHTML = `<i class="fas fa-clock"></i> Belum ada data`;
        }
    }

    function renderHistoryChart(huluRows, hilirRows) {
        if (!chart) return;

        const safeHulu = Array.isArray(huluRows) ? huluRows : [];
        const safeHilir = Array.isArray(hilirRows) ? hilirRows : [];

        // Gabungkan titik waktu unik dari Hulu & Hilir dalam urutan kronologis
        const timelineMap = new Map();

        const formatAxisTime = (dateObj) => {
            const wibStr = dateObj.toLocaleTimeString("id-ID", {
                timeZone: "Asia/Jakarta",
                hour: "2-digit",
                minute: "2-digit",
                hour12: false
            });
            return wibStr.replace(".", ":");
        };

        safeHulu.forEach((row) => {
            if (row.WATER_LEVEL === undefined || row.WATER_LEVEL === null || row.WATER_LEVEL === "") return;
            const dateObj = parseLogTime(getRawLogTimestamp(row));
            if (!dateObj || !Number.isFinite(dateObj.getTime())) return;

            const bucketKey = Math.floor(dateObj.getTime() / 60000);
            const entry = timelineMap.get(bucketKey) || {
                ts: dateObj.getTime(),
                label: formatAxisTime(dateObj),
                hulu: null,
                hilir: null
            };
            entry.hulu = Number(row.WATER_LEVEL);
            timelineMap.set(bucketKey, entry);
        });

        safeHilir.forEach((row) => {
            if (row.WATER_LEVEL === undefined || row.WATER_LEVEL === null || row.WATER_LEVEL === "") return;
            const dateObj = parseLogTime(getRawLogTimestamp(row));
            if (!dateObj || !Number.isFinite(dateObj.getTime())) return;

            const bucketKey = Math.floor(dateObj.getTime() / 60000);
            const entry = timelineMap.get(bucketKey) || {
                ts: dateObj.getTime(),
                label: formatAxisTime(dateObj),
                hulu: null,
                hilir: null
            };
            entry.hilir = Number(row.WATER_LEVEL);
            timelineMap.set(bucketKey, entry);
        });

        const sortedPoints = Array.from(timelineMap.values())
            .sort((a, b) => a.ts - b.ts)
            .slice(-15);

        chart.data.labels = sortedPoints.map(p => p.label);
        chart.data.datasets[0].label = nodeHuluData?.REGION
            ? `Hulu (${nodeHuluData.REGION})`
            : "Hulu (cm)";
        chart.data.datasets[1].label = nodeHilirData?.REGION
            ? `Hilir (${nodeHilirData.REGION})`
            : "Hilir (cm)";
        chart.data.datasets[0].data = sortedPoints.map(p => p.hulu);
        chart.data.datasets[1].data = sortedPoints.map(p => p.hilir);
        chart.update("none");
    }

    function syncSelectedLocationMetadata() {
        const huluTitle = document.getElementById("huluRegionTitle");
        const huluSub = document.getElementById("huluSiteSubtitle");
        const hilirTitle = document.getElementById("hilirRegionTitle");
        const hilirSub = document.getElementById("hilirSiteSubtitle");

        if (huluTitle && nodeHuluData) {
            huluTitle.innerText = nodeHuluData.REGION || selectedRegion || "Node Hulu";
        }
        if (huluSub && nodeHuluData) {
            huluSub.innerText = `Hulu${nodeHuluData.SITE ? ' • Site ' + nodeHuluData.SITE : ''}`;
        }

        if (hilirTitle) {
            hilirTitle.innerText = nodeHilirData?.REGION || nodeHuluData?.REGION || selectedRegion || "Node Hilir";
        }
        if (hilirSub) {
            hilirSub.innerText = `Hilir${nodeHilirData?.SITE ? ' • Site ' + nodeHilirData.SITE : ''}`;
        }

        huluCoords = [
            nodeHuluData?.LATITUDE ? parseFloat(nodeHuluData.LATITUDE) : -6.342,
            nodeHuluData?.LONGITUDE ? parseFloat(nodeHuluData.LONGITUDE) : 106.738
        ];
        hilirCoords = [
            nodeHilirData?.LATITUDE ? parseFloat(nodeHilirData.LATITUDE) : huluCoords[0],
            nodeHilirData?.LONGITUDE ? parseFloat(nodeHilirData.LONGITUDE) : huluCoords[1]
        ];

        if (leafletMap && typeof huluMarker !== "undefined" && typeof hilirMarker !== "undefined") {
            const huluLabel = nodeHuluData?.REGION
                ? `${nodeHuluData.REGION} (Site ${nodeHuluData.SITE ?? '-'})`
                : (nodeHuluData?.SITE ? `Site ${nodeHuluData.SITE}` : 'Node Hulu');
            const hilirLabel = nodeHilirData?.REGION
                ? `${nodeHilirData.REGION} (Site ${nodeHilirData.SITE ?? '-'})`
                : (nodeHilirData?.SITE ? `Site ${nodeHilirData.SITE}` : 'Node Hilir');

            huluMarker.setLatLng(huluCoords).setPopupContent(Object.assign(document.createElement("b"), { textContent: huluLabel }));
            hilirMarker.setLatLng(hilirCoords).setPopupContent(Object.assign(document.createElement("b"), { textContent: hilirLabel }));
            leafletMap.flyTo(huluCoords, 13, { duration: 1 });
        }
    }

    function refreshUI() {
        const isHuluOnline = isDeviceOnline(huluDevice);
        const isHilirOnline = isDeviceOnline(hilirDevice);

        setSensorValue(huluLevel, latestHuluLog?.WATER_LEVEL, " cm", huluDevice, "WATER_LEVEL");
        setSensorValue(huluFlow, latestHuluLog?.WATER_FLOW, " L/min", huluDevice, "WATER_FLOW");
        setSensorValue(document.getElementById("huluRain"), latestHuluLog?.RAIN_OMBROMETER, "", huluDevice, "RAIN_OMBROMETER");
        setSensorValue(document.getElementById("huluWind"), latestHuluLog?.WIND_ANEMOMETER, "", huluDevice, "WIND_ANEMOMETER");

        setSensorValue(hilirLevel, latestHilirLog?.WATER_LEVEL, " cm", hilirDevice, "WATER_LEVEL");
        setSensorValue(hilirFlow, latestHilirLog?.WATER_FLOW, " L/min", hilirDevice, "WATER_FLOW");
        setSensorValue(document.getElementById("hilirRain"), latestHilirLog?.RAIN_OMBROMETER, "", hilirDevice, "RAIN_OMBROMETER");
        setSensorValue(document.getElementById("hilirWind"), latestHilirLog?.WIND_ANEMOMETER, "", hilirDevice, "WIND_ANEMOMETER");

        updateOnlineBadge("huluOnlineBadge", huluDevice);
        updateOnlineBadge("hilirOnlineBadge", hilirDevice);

        updateBatteryBadge("huluBatteryBadge", latestHuluLog);
        updateBatteryBadge("hilirBatteryBadge", latestHilirLog);

        updateNodeLastUpdate("huluLastUpdate", latestHuluLog);
        updateNodeLastUpdate("hilirLastUpdate", latestHilirLog);

        updateStatusBadge(huluStatus, isHuluOnline, latestHuluLog);
        updateStatusBadge(hilirStatus, isHilirOnline, latestHilirLog);

        updateCamera("hulu", latestHuluLog);
        updateCamera("hilir", latestHilirLog);

        updateLastUpdateText();
        renderHistoryChart(huluHistory, hilirHistory);
    }

    // URL endpoint otomatis menyesuaikan status login staf vs publik
    const monitoringDataUrl = "{{ $isStaffLoggedIn ? route('monitoring.data') : route('public.monitoring.data') }}";

    function selectLocationNode(nodeId, site, region) {
        selectedNodeId = nodeId || "";
        selectedSite = site || "";
        selectedRegion = region || "";

        if (activeAbortController) {
            activeAbortController.abort();
            fetching = false;
        }

        fetchMonitoringData(true);
    }

    async function fetchMonitoringData(isLocationSwitch = false) {
        if (fetching) return;
        fetching = true;
        const controller = new AbortController();
        activeAbortController = controller;
        const timeout = setTimeout(() => controller.abort(), 8000);
        try {
            const url = new URL(monitoringDataUrl, window.location.origin);
            if (selectedNodeId) url.searchParams.set("node_id", selectedNodeId);
            if (selectedSite) url.searchParams.set("site", selectedSite);
            if (selectedRegion) url.searchParams.set("region", selectedRegion);

            const response = await fetch(url.toString(), {
                cache: "no-store",
                signal: controller.signal,
                headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" }
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const data = await response.json();
            if (!data || typeof data !== "object" || !("hulu" in data) || !("hilir" in data)) throw new Error("Invalid monitoring response");

            if (data.nodeHulu !== undefined) nodeHuluData = data.nodeHulu;
            if (data.nodeHilir !== undefined) nodeHilirData = data.nodeHilir;
            latestHuluLog = data.hulu;
            latestHilirLog = data.hilir;
            huluHistory = data.huluHistory ?? [];
            hilirHistory = data.hilirHistory ?? [];
            huluDevice = data.huluStatus ?? null;
            hilirDevice = data.hilirStatus ?? null;
            backendError = false;

            if (isLocationSwitch) {
                syncSelectedLocationMetadata();
            }
        } catch (error) {
            if (error.name !== "AbortError") {
                backendError = true;
                console.error("Gagal mengambil data monitoring:", error);
            }
        } finally {
            clearTimeout(timeout);
            if (activeAbortController === controller) {
                activeAbortController = null;
            }
            fetching = false;
            refreshUI();
        }
    }

    refreshUI();
    fetchMonitoringData(false);
    const pollingInterval = setInterval(() => fetchMonitoringData(false), 5000);

    window.addEventListener("beforeunload", () => {
        clearInterval(pollingInterval);
    });
</script>

<script>
    let leafletMap;
    let huluMarker;
    let hilirMarker;

    try {
        leafletMap = L.map("map").setView(huluCoords, 13);

        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            attribution: "© OpenStreetMap"
        }).addTo(leafletMap);

        const huluLabel = nodeHuluData?.REGION
            ? `${nodeHuluData.REGION} (Site ${nodeHuluData.SITE ?? '-'})`
            : (nodeHuluData?.SITE ? `Site ${nodeHuluData.SITE}` : 'Node Hulu');

        const hilirLabel = nodeHilirData?.REGION
            ? `${nodeHilirData.REGION} (Site ${nodeHilirData.SITE ?? '-'})`
            : (nodeHilirData?.SITE ? `Site ${nodeHilirData.SITE}` : 'Node Hilir');

        huluMarker = L.circleMarker(huluCoords, {
            color: "#22c55e",
            radius: 8,
            fillOpacity: 0.8
        }).addTo(leafletMap).bindPopup(Object.assign(document.createElement("b"), {textContent: huluLabel}));

        hilirMarker = L.circleMarker(hilirCoords, {
            color: "#ef4444",
            radius: 8,
            fillOpacity: 0.8
        }).addTo(leafletMap).bindPopup(Object.assign(document.createElement("b"), {textContent: hilirLabel}));

        setInterval(() => {
            huluMarker.setRadius(huluMarker.options.radius === 8 ? 11 : 8);
            hilirMarker.setRadius(hilirMarker.options.radius === 8 ? 11 : 8);
        }, 1000);
    } catch (error) {
        console.error("Gagal memuat Map:", error);
    }

    function focusMap(lat, lng) {
        if (leafletMap) {
            leafletMap.flyTo([lat, lng], 16, {
                duration: 1.5
            });
        }
    }

    function updateTime() {
        const now = new Date();
        const timeStr = `${String(now.getHours()).padStart(2, "0")}:${String(now.getMinutes()).padStart(2, "0")}`;

        document.querySelectorAll(".clockWidgetTime").forEach(el => {
            el.innerText = timeStr;
        });
    }

    setInterval(updateTime, 1000);
    updateTime();
</script>
@endsection