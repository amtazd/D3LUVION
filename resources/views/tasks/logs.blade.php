@extends('layouts.app')

@section('title', 'Aktivitas Log')

@section('content')
<style>
    .logs-card {
        background: #ffffff;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
        border: 1px solid #e2e8f0;
    }

    .logs-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        margin-bottom: 22px;
        flex-wrap: wrap;
    }

    .logs-tabs {
        display: flex;
        gap: 28px;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 20px;
        overflow-x: auto;
    }

    .logs-tab-btn {
        border: none;
        background: transparent;
        padding: 12px 0;
        color: #64748b;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        border-bottom: 2px solid transparent;
    }

    .logs-tab-btn.active {
        color: var(--primary-blue);
        border-bottom-color: var(--primary-blue);
    }

    .logs-pane {
        display: none;
    }

    .logs-pane.active {
        display: block;
    }

    .logs-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 18px;
    }

    .logs-description {
        color: var(--text-secondary);
        font-size: 14px;
        margin: 0;
    }

    .logs-select {
        padding: 8px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background: #ffffff;
        color: var(--text-primary);
        font-size: 14px;
        min-width: 180px;
        outline: none;
    }

    .logs-table-wrapper {
        width: 100%;
        overflow-x: auto;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
    }

    .logs-table {
        width: 100%;
        min-width: 940px;
        border-collapse: collapse;
        font-size: 14px;
    }

    .logs-table thead {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }

    .logs-table th,
    .logs-table td {
        padding: 12px 14px;
        text-align: left;
        white-space: nowrap;
        border-bottom: 1px solid #e2e8f0;
    }

    .logs-table th {
        color: #475569;
        font-size: 13px;
        font-weight: 700;
    }

    .logs-table td {
        color: #1e293b;
    }

    .logs-pagination {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 16px;
        padding: 10px 14px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
    }

    .logs-pagination-info {
        font-size: 13px;
        color: #475569;
        font-weight: 600;
    }

    .logs-pagination-controls {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .page-nav-btn {
        min-width: 34px;
        height: 34px;
        padding: 0 10px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.15s ease;
    }

    .page-nav-btn:hover:not(:disabled) {
        border-color: var(--primary-blue);
        color: var(--primary-blue);
        background: #eff6ff;
    }

    .page-nav-btn.active {
        background: var(--primary-blue);
        border-color: var(--primary-blue);
        color: #ffffff;
    }

    .page-nav-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    .activity-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .activity-card {
        display: grid;
        grid-template-columns: 46px 1fr;
        gap: 12px;
        padding: 14px;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
    }

    .activity-icon {
        width: 46px;
        height: 46px;
        border-radius: 14px;
        background: #eff6ff;
        color: var(--primary-blue);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .activity-title {
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 6px;
        word-break: break-word;
    }

    .activity-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        color: #64748b;
        font-size: 12px;
        margin-bottom: 8px;
    }

    .activity-detail {
        background: #f8fafc;
        border-radius: 10px;
        padding: 10px;
        color: #475569;
        font-size: 13px;
        word-break: break-word;
        white-space: pre-wrap;
    }

    .image-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
        gap: 16px;
    }

    .image-card {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        background: #ffffff;
    }

    .image-card img {
        width: 100%;
        height: 180px;
        object-fit: cover;
        display: block;
        background: #f1f5f9;
    }

    .image-card-body {
        padding: 12px;
    }

    .image-title {
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 4px;
    }

    .image-meta {
        color: #64748b;
        font-size: 13px;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 800;
    }

    .empty-box {
        width: 100%;
        padding: 44px 20px;
        text-align: center;
        color: #64748b;
    }

    .export-btn {
        width: auto;
        padding: 8px 16px;
        background: var(--bg-color);
        color: var(--primary-blue);
        border: 1px solid var(--primary-blue);
    }

    @media (max-width: 768px) {
        .logs-card {
            padding: 18px;
        }

        .logs-header {
            align-items: stretch;
        }

        .export-btn {
            width: 100%;
            justify-content: center;
        }

        .logs-toolbar {
            align-items: stretch;
        }

        .logs-select {
            width: 100%;
        }

        .activity-card {
            grid-template-columns: 1fr;
        }

        .image-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="logs-card">
    <div class="logs-header">
        <h2 class="section-title" style="margin: 0;">Log Sistem & Riwayat Deteksi</h2>

        <button type="button" class="btn-primary export-btn" onclick="exportCurrentLogCSV()">
            <i class="fas fa-file-export"></i> Ekspor CSV
        </button>
    </div>

    <div class="logs-tabs">
        <button type="button" class="logs-tab-btn active" data-tab="webLogs">Log Aktivitas Web</button>
        <button type="button" class="logs-tab-btn" data-tab="sensorLogs">Log Sensor</button>
        <button type="button" class="logs-tab-btn" data-tab="imageLogs">Log Gambar</button>
    </div>

    <div id="webLogs" class="logs-pane active">
        <div class="logs-toolbar">
            <p class="logs-description">
                Riwayat perubahan data dan aktivitas admin pada sistem.
            </p>

            <select id="webSourceFilter" class="logs-select">
                <option value="all">Semua Tabel / Modul</option>
            </select>
        </div>

        <div id="webLogsContainer" class="activity-list">
            <div class="empty-box">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Memuat log aktivitas web...</p>
            </div>
        </div>
    </div>

    <div id="sensorLogs" class="logs-pane">
        <div class="logs-toolbar">
            <p class="logs-description">
                Riwayat pembacaan sensor ketinggian air, arus, curah hujan, dan angin (maks. 500 data terakhir).
            </p>

            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <select id="sensorNodeFilter" class="logs-select">
                    <option value="all">Semua Node</option>
                </select>

                <select id="sensorStatusFilter" class="logs-select">
                    <option value="all">Semua Status</option>
                    <option value="AMAN">Aman</option>
                    <option value="SIAGA">Siaga</option>
                    <option value="WASPADA">Waspada</option>
                    <option value="DARURAT">Darurat</option>
                    <option value="NO DATA">No Data</option>
                </select>
            </div>
        </div>

        <div id="sensorLogsContainer">
            <div class="empty-box">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Memuat log sensor...</p>
            </div>
        </div>
    </div>

    <div id="imageLogs" class="logs-pane">
        <div class="logs-toolbar">
            <p class="logs-description">
                Riwayat tangkapan gambar dari sensor kamera node.
            </p>

            <select id="imageNodeFilter" class="logs-select">
                <option value="all">Semua Node</option>
            </select>
        </div>

        <div id="imageLogsContainer" class="image-grid">
            <div class="empty-box" style="grid-column: 1 / -1;">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Memuat log gambar...</p>
            </div>
        </div>
    </div>
</div>

<script>
    window.activeLogTab = "webLogs";

    document.querySelectorAll(".logs-tab-btn").forEach((button) => {
        button.addEventListener("click", function() {
            const targetTab = this.dataset.tab;
            window.activeLogTab = targetTab;

            document.querySelectorAll(".logs-tab-btn").forEach((btn) => {
                btn.classList.remove("active");
            });

            document.querySelectorAll(".logs-pane").forEach((pane) => {
                pane.classList.remove("active");
            });

            this.classList.add("active");

            const pane = document.getElementById(targetTab);
            if (pane) {
                pane.classList.add("active");
            }
        });
    });

    function escapeHtml(value) {
        return String(value ?? "")
            .replaceAll("&", "&amp;")
            .replaceAll("<", "&lt;")
            .replaceAll(">", "&gt;")
            .replaceAll('"', "&quot;")
            .replaceAll("'", "&#039;");
    }

    function safeCsv(value) {
        const text = String(value ?? "").replaceAll('"', '""');
        if (/^[=+\-@]/.test(text)) {
            return `"'${text}"`;
        }
        return `"${text}"`;
    }

    const webLogsContainer = document.getElementById("webLogsContainer");
    const sensorLogsContainer = document.getElementById("sensorLogsContainer");
    const imageLogsContainer = document.getElementById("imageLogsContainer");

    const webSourceFilter = document.getElementById("webSourceFilter");
    const sensorNodeFilter = document.getElementById("sensorNodeFilter");
    const sensorStatusFilter = document.getElementById("sensorStatusFilter");
    const imageNodeFilter = document.getElementById("imageNodeFilter");

    const SENSOR_MAX_ROWS = 500;
    const SENSOR_PER_PAGE = 100;
    let sensorCurrentPage = 1;

    let webLogs = [];
    let sensorLogs = [];
    let nodeOptions = new Map();
    let sourceOptions = new Set();

    function normalizeIsoString(value) {
        const raw = String(value).trim().replace(" ", "T");
        const normalized = raw
            .replace(/(\.\d{3})\d+/, "$1")
            .replace(/(T.*[+-]\d{2})$/, "$1:00");
        return /(?:Z|[+-]\d{2}:?\d{2})$/i.test(normalized)
            ? normalized : normalized + "Z";
    }

    function parseTime(value) {
        if (!value) return 0;

        const parsed = new Date(normalizeIsoString(value)).getTime();
        return Number.isFinite(parsed) ? parsed : 0;
    }

    function formatTime(value) {
        if (!value) return "-";

        const parsed = new Date(normalizeIsoString(value));
        if (Number.isNaN(parsed.getTime())) {
            return String(value);
        }

        return parsed.toLocaleString("id-ID", {
            timeZone: "Asia/Jakarta",
            day: "2-digit",
            month: "short",
            year: "numeric",
            hour: "2-digit",
            minute: "2-digit",
            second: "2-digit"
        });
    }

    function normalizeText(value, fallback = "-") {
        if (value === undefined || value === null || value === "") {
            return fallback;
        }
        return String(value);
    }

    function normalizeNodeId(value) {
        if (value === undefined || value === null || value === "") {
            return "unknown";
        }
        return String(value).trim();
    }

    function normalizeStatus(value) {
        const status = String(value ?? "").trim().toUpperCase();

        if (status === "AMAN") return "AMAN";
        if (status === "SIAGA") return "SIAGA";
        if (status === "WASPADA") return "WASPADA";
        if (status === "DARURAT") return "DARURAT";

        return "NO DATA";
    }

    function getStatusStyle(status) {
        const value = normalizeStatus(status);

        if (value === "AMAN") {
            return { bg: "#dcfce7", color: "#166534", icon: "fa-check-circle" };
        }
        if (value === "SIAGA") {
            return { bg: "#fef9c3", color: "#854d0e", icon: "fa-exclamation-circle" };
        }
        if (value === "WASPADA") {
            return { bg: "#ffedd5", color: "#9a3412", icon: "fa-triangle-exclamation" };
        }

        if (value === "DARURAT") {
            return { bg: "#fee2e2", color: "#991b1b", icon: "fa-triangle-exclamation" };
        }
        return { bg: "#e2e8f0", color: "#475569", icon: "fa-circle-question" };
    }

    function registerNodeLocation(loc) {
        const nodeId = normalizeNodeId(loc.NODE_ID ?? loc.node_id);
        if (nodeId === "unknown") return;

        const site = String(loc.SITE ?? loc.site ?? "").trim();
        const location = String(loc.REGION ?? loc.region ?? loc.LOCATION ?? loc.location ?? "").trim();
        const existing = nodeOptions.get(nodeId) || { id: nodeId, site: "", location: "" };

        const merged = {
            id: nodeId,
            site: site || existing.site,
            location: location || existing.location,
        };

        let label = `Node ${nodeId}`;
        if (merged.site) {
            label += ` - Site ${merged.site}`;
        }
        if (merged.location) {
            label += ` (${merged.location})`;
        }

        merged.label = label;
        nodeOptions.set(nodeId, merged);
    }

    function getNodeDisplayInfo(nodeId) {
        const normalized = normalizeNodeId(nodeId);
        const master = nodeOptions.get(normalized);

        if (master) {
            return {
                label: master.label,
                placement: master.location || "-",
            };
        }

        return {
            label: `Node ${normalized}`,
            placement: "-",
        };
    }

    function refreshNodeDropdowns() {
        const currentSensor = sensorNodeFilter ? sensorNodeFilter.value : "all";
        const currentImage = imageNodeFilter ? imageNodeFilter.value : "all";

        const nodes = Array.from(nodeOptions.values()).sort((a, b) => {
            return a.label.localeCompare(b.label, "id");
        });

        [sensorNodeFilter, imageNodeFilter].forEach((select) => {
            if (!select) return;

            select.innerHTML = `<option value="all">Semua Node</option>`;

            nodes.forEach((node) => {
                const option = document.createElement("option");
                option.value = node.id;
                option.textContent = node.label;
                select.appendChild(option);
            });
        });

        if (sensorNodeFilter && Array.from(sensorNodeFilter.options).some(opt => opt.value === currentSensor)) {
            sensorNodeFilter.value = currentSensor;
        }

        if (imageNodeFilter && Array.from(imageNodeFilter.options).some(opt => opt.value === currentImage)) {
            imageNodeFilter.value = currentImage;
        }
    }

    function refreshSourceDropdown() {
        if (!webSourceFilter) return;

        const currentSource = webSourceFilter.value || "all";
        webSourceFilter.innerHTML = `<option value="all">Semua Tabel / Modul</option>`;

        Array.from(sourceOptions)
            .sort((a, b) => a.localeCompare(b, "id"))
            .forEach((source) => {
                const option = document.createElement("option");
                option.value = source;
                option.textContent = source;
                webSourceFilter.appendChild(option);
            });

        if (Array.from(webSourceFilter.options).some(opt => opt.value === currentSource)) {
            webSourceFilter.value = currentSource;
        }
    }

    function mapSensorLog(row) {
        const nodeId = normalizeNodeId(row.NODE_ID ?? row.node_id);
        registerNodeLocation({ NODE_ID: nodeId });

        const info = getNodeDisplayInfo(nodeId);
        const rawTime = row.TIME_RAN || row.TIME_RAB || row.TIME_STE || row.EXTRACTED || null;

        const status = normalizeStatus(row.WATER_STATUS);

        return {
            id: row.IDM ?? "-",
            timeRaw: rawTime,
            timeMs: parseTime(rawTime),
            waktu: formatTime(rawTime),
            node_id: nodeId,
            node: info.label,
            penempatan: info.placement,
            water_level: row.WATER_LEVEL ?? "-",
            water_flow: row.WATER_FLOW ?? "-",
            ombrometer: row.RAIN_OMBROMETER ?? "-",
            anemometer: row.WIND_ANEMOMETER ?? "-",
            water_status: status,
            image_url: row.PHOTO_URL || ""
        };
    }

    function mapWebLog(row) {
        const affectedColumn = normalizeText(row.affected_column, "SYSTEM");
        const affectedField = normalizeText(row.affected_field, "ACTIVITY");
        sourceOptions.add(affectedColumn);

        const username = normalizeText(row.USERNAME, row.editedBy ? `User (${row.editedBy})` : "System");
        const role = row.USER_ROLE ? ` [${row.USER_ROLE}]` : "";

        return {
            id: row.ID_AUDIT ?? "-",
            action: `${affectedField} • ${affectedColumn}`,
            admin_user: `${username}${role}`,
            created_at: row.lastUpdated,
            timeMs: parseTime(row.lastUpdated),
            waktu: formatTime(row.lastUpdated),
            details: normalizeText(row.notes, "-"),
            source: affectedColumn,
            edited_by: normalizeText(row.editedBy, "-")
        };
    }

    function renderWebLogs() {
        if (!webLogsContainer) return;

        const selectedSource = webSourceFilter ? webSourceFilter.value : "all";
        let rows = webLogs;

        if (selectedSource !== "all") {
            rows = rows.filter(row => row.source === selectedSource);
        }

        if (rows.length === 0) {
            webLogsContainer.innerHTML = `
                <div class="empty-box">
                    <i class="far fa-folder-open" style="font-size: 34px; margin-bottom: 12px;"></i>
                    <p>Aktivitas log web masih kosong.</p>
                </div>
            `;
            return;
        }

        let html = "";

        rows.slice(0, 100).forEach((row) => {
            html += `
                <div class="activity-card">
                    <div class="activity-icon">
                        <i class="fas fa-user-shield"></i>
                    </div>

                    <div>
                        <div class="activity-title">${escapeHtml(row.action)}</div>

                        <div class="activity-meta">
                            <span><i class="far fa-clock"></i> ${escapeHtml(row.waktu)}</span>
                            <span><i class="far fa-user"></i> ${escapeHtml(row.admin_user)}</span>
                            <span><i class="fas fa-database"></i> ${escapeHtml(row.source)}</span>
                        </div>

                        <div class="activity-detail">${escapeHtml(row.details)}</div>
                    </div>
                </div>
            `;
        });

        webLogsContainer.innerHTML = html;
    }

    window.goToSensorPage = function(page) {
        sensorCurrentPage = page;
        renderSensorLogs();
    };

    function renderSensorLogs() {
        if (!sensorLogsContainer) return;

        const selectedNode = sensorNodeFilter ? sensorNodeFilter.value : "all";
        const selectedStatus = sensorStatusFilter ? sensorStatusFilter.value : "all";

        let rows = sensorLogs;

        if (selectedNode !== "all") {
            rows = rows.filter(row => row.node_id === selectedNode);
        }

        if (selectedStatus !== "all") {
            rows = rows.filter(row => row.water_status === selectedStatus);
        }

        // Ambil maksimal 500 data terakhir
        const cappedRows = rows.slice(0, SENSOR_MAX_ROWS);

        if (cappedRows.length === 0) {
            sensorLogsContainer.innerHTML = `
                <div class="empty-box">
                    <i class="fas fa-filter" style="font-size: 28px; margin-bottom: 12px;"></i>
                    <p>Tidak ada log sensor sesuai filter.</p>
                </div>
            `;
            return;
        }

        const totalRows = cappedRows.length;
        const totalPages = Math.max(1, Math.ceil(totalRows / SENSOR_PER_PAGE));

        if (sensorCurrentPage > totalPages) {
            sensorCurrentPage = totalPages;
        }
        if (sensorCurrentPage < 1) {
            sensorCurrentPage = 1;
        }

        const startIndex = (sensorCurrentPage - 1) * SENSOR_PER_PAGE;
        const endIndex = Math.min(startIndex + SENSOR_PER_PAGE, totalRows);
        const pageRows = cappedRows.slice(startIndex, endIndex);

        let html = `
            <div class="logs-table-wrapper">
                <table class="logs-table">
                    <thead>
                        <tr>
                            <th style="width: 60px;">No</th>
                            <th>Waktu</th>
                            <th>Node</th>
                            <th>Lokasi</th>
                            <th>Ketinggian</th>
                            <th>Arus</th>
                            <th>Curah Hujan</th>
                            <th>Angin</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
        `;

        pageRows.forEach((row, index) => {
            const style = getStatusStyle(row.water_status);
            const rowNumber = startIndex + index + 1;

            html += `
                <tr>
                    <td><strong>${rowNumber}</strong></td>
                    <td>${escapeHtml(row.waktu)}</td>
                    <td><strong>${escapeHtml(row.node)}</strong></td>
                    <td>${escapeHtml(row.penempatan)}</td>
                    <td>${escapeHtml(row.water_level)} cm</td>
                    <td>${escapeHtml(row.water_flow)} L/min</td>
                    <td>${escapeHtml(row.ombrometer)} mm/j</td>
                    <td>${escapeHtml(row.anemometer)} km/j</td>
                    <td>
                        <span class="status-badge" style="background: ${style.bg}; color: ${style.color};">
                            <i class="fas ${style.icon}"></i>
                            ${escapeHtml(row.water_status)}
                        </span>
                    </td>
                </tr>
            `;
        });

        html += `
                    </tbody>
                </table>
            </div>
        `;

        let pageButtons = "";
        for (let p = 1; p <= totalPages; p++) {
            pageButtons += `
                <button type="button"
                        class="page-nav-btn ${p === sensorCurrentPage ? 'active' : ''}"
                        onclick="goToSensorPage(${p})">
                    ${p}
                </button>
            `;
        }

        html += `
            <div class="logs-pagination">
                <div class="logs-pagination-info">
                    Menampilkan ${startIndex + 1}–${endIndex} dari ${totalRows} data terakhir (Halaman ${sensorCurrentPage} dari ${totalPages})
                </div>

                <div class="logs-pagination-controls">
                    <button type="button"
                            class="page-nav-btn"
                            ${sensorCurrentPage <= 1 ? 'disabled' : ''}
                            onclick="goToSensorPage(${sensorCurrentPage - 1})"
                            title="Halaman Sebelumnya">
                        <i class="fas fa-chevron-left"></i>
                    </button>

                    ${pageButtons}

                    <button type="button"
                            class="page-nav-btn"
                            ${sensorCurrentPage >= totalPages ? 'disabled' : ''}
                            onclick="goToSensorPage(${sensorCurrentPage + 1})"
                            title="Halaman Berikutnya">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>
        `;

        sensorLogsContainer.innerHTML = html;
    }

    function renderImageLogs() {
        if (!imageLogsContainer) return;

        const selectedNode = imageNodeFilter ? imageNodeFilter.value : "all";
        let rows = sensorLogs.filter(row => row.image_url);

        if (selectedNode !== "all") {
            rows = rows.filter(row => row.node_id === selectedNode);
        }

        if (rows.length === 0) {
            imageLogsContainer.innerHTML = `
                <div class="empty-box" style="grid-column: 1 / -1;">
                    <i class="far fa-images" style="font-size: 34px; margin-bottom: 12px;"></i>
                    <p>Belum ada log gambar untuk filter ini.</p>
                </div>
            `;
            return;
        }

        let html = "";

        rows.slice(0, 80).forEach((row) => {
            html += `
                <div class="image-card">
                    <a href="${escapeHtml(row.image_url)}" target="_blank" rel="noopener noreferrer">
                        <img src="${escapeHtml(row.image_url)}" alt="${escapeHtml(row.node)}" loading="lazy">
                    </a>

                    <div class="image-card-body">
                        <div class="image-title">${escapeHtml(row.node)}</div>
                        <div class="image-meta">
                            ${escapeHtml(row.penempatan)} • ${escapeHtml(row.water_status)}
                        </div>
                        <div class="image-meta">
                            ${escapeHtml(row.waktu)}
                        </div>
                    </div>
                </div>
            `;
        });

        imageLogsContainer.innerHTML = html;
    }

    function renderAll() {
        refreshNodeDropdowns();
        refreshSourceDropdown();
        renderWebLogs();
        renderSensorLogs();
        renderImageLogs();
    }

    const logsDataUrl = "{{ route('logs.data') }}";

    async function fetchLogsData() {
        try {
            const response = await fetch(logsDataUrl, {
                cache: "no-store",
                headers: {
                    "Accept": "application/json",
                    "X-Requested-With": "XMLHttpRequest"
                }
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const payload = await response.json();

            nodeOptions = new Map();
            sourceOptions = new Set();

            if (Array.isArray(payload.locations)) {
                payload.locations.forEach(loc => registerNodeLocation(loc));
            }

            const rawSensors = Array.isArray(payload.sensorLogs) ? payload.sensorLogs : [];
            sensorLogs = rawSensors.map(mapSensorLog).sort((a, b) => b.timeMs - a.timeMs);

            const rawWeb = Array.isArray(payload.webLogs) ? payload.webLogs : [];
            webLogs = rawWeb.map(mapWebLog).sort((a, b) => b.timeMs - a.timeMs);

            renderAll();
        } catch (error) {
            console.error("Gagal memuat data logs:", error);

            webLogsContainer.innerHTML = `
                <div class="empty-box" style="color: #b91c1c;">
                    <p>Gagal memuat log aktivitas web dari server.</p>
                </div>
            `;

            sensorLogsContainer.innerHTML = `
                <div class="empty-box" style="color: #b91c1c;">
                    <p>Gagal memuat log sensor dari server.</p>
                </div>
            `;
        }
    }

    if (webSourceFilter) {
        webSourceFilter.addEventListener("change", renderWebLogs);
    }

    if (sensorNodeFilter) {
        sensorNodeFilter.addEventListener("change", () => {
            sensorCurrentPage = 1;
            renderSensorLogs();
        });
    }

    if (sensorStatusFilter) {
        sensorStatusFilter.addEventListener("change", () => {
            sensorCurrentPage = 1;
            renderSensorLogs();
        });
    }

    if (imageNodeFilter) {
        imageNodeFilter.addEventListener("change", renderImageLogs);
    }

    window.exportCurrentLogCSV = function() {
        let rows = [];
        let filename = "log_deluvion.csv";
        let header = "";

        if (window.activeLogTab === "webLogs") {
            rows = webLogs;
            filename = `log_aktivitas_web_${Date.now()}.csv`;
            header = "Waktu;Aksi;Admin;Tabel/Modul;Catatan\n";

            let csv = "\uFEFF" + header;

            rows.forEach((row) => {
                csv += [
                    safeCsv(row.waktu),
                    safeCsv(row.action),
                    safeCsv(row.admin_user),
                    safeCsv(row.source),
                    safeCsv(row.details)
                ].join(";") + "\n";
            });

            downloadCSV(csv, filename);
            return;
        }

        if (window.activeLogTab === "sensorLogs") {
            rows = sensorLogs.slice(0, SENSOR_MAX_ROWS);
            filename = `log_sensor_${Date.now()}.csv`;
            header = "No;Waktu;Node;Node ID;Lokasi;Ketinggian;Arus;Curah Hujan;Angin;Status\n";

            let csv = "\uFEFF" + header;

            rows.forEach((row, index) => {
                csv += [
                    safeCsv(index + 1),
                    safeCsv(row.waktu),
                    safeCsv(row.node),
                    safeCsv(row.node_id),
                    safeCsv(row.penempatan),
                    safeCsv(row.water_level),
                    safeCsv(row.water_flow),
                    safeCsv(row.ombrometer),
                    safeCsv(row.anemometer),
                    safeCsv(row.water_status)
                ].join(";") + "\n";
            });

            downloadCSV(csv, filename);
            return;
        }

        if (window.activeLogTab === "imageLogs") {
            rows = sensorLogs.filter(row => row.image_url);
            filename = `log_gambar_${Date.now()}.csv`;
            header = "Waktu;Node;Node ID;Lokasi;Image URL\n";

            let csv = "\uFEFF" + header;

            rows.forEach((row) => {
                csv += [
                    safeCsv(row.waktu),
                    safeCsv(row.node),
                    safeCsv(row.node_id),
                    safeCsv(row.penempatan),
                    safeCsv(row.image_url)
                ].join(";") + "\n";
            });

            downloadCSV(csv, filename);
        }
    };

    function downloadCSV(csv, filename) {
        const blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
        const url = URL.createObjectURL(blob);
        const link = document.createElement("a");

        link.href = url;
        link.download = filename;
        link.style.display = "none";

        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);

        URL.revokeObjectURL(url);
    }

    fetchLogsData();
    const logsPollingInterval = setInterval(fetchLogsData, 5000);

    window.addEventListener("beforeunload", () => {
        clearInterval(logsPollingInterval);
    });
</script>
@endsection