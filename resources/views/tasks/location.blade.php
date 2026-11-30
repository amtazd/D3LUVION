@extends('layouts.app')

@section('title', 'Kelola Sensor & Perangkat')

@section('content')
<style>
    .devices-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        margin-bottom: 20px;
        flex-wrap: wrap;
        position: relative;
        z-index: 5;
    }

    .devices-page-header h2 {
        margin: 0;
        font-size: 22px;
        color: var(--text-primary);
    }

    .devices-page-header p {
        margin: 6px 0 0;
        font-size: 13px;
        color: var(--text-secondary);
    }

    .add-device-top-btn {
        background: var(--primary-blue, #2563eb);
        color: #ffffff;
        border: none;
        padding: 11px 16px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 10px 20px rgba(37, 99, 235, 0.18);
        transition: all 0.2s ease;
        white-space: nowrap;
        position: relative;
        z-index: 10;
        pointer-events: auto;
    }

    .add-device-top-btn:hover {
        background: #1d4ed8;
        transform: translateY(-1px);
    }

    .admin-grid {
        display: grid;
        grid-template-columns: 1fr 1.5fr;
        gap: 24px;
        align-items: start;
        margin-top: 16px;
    }

    @media (max-width: 992px) {
        .admin-grid {
            grid-template-columns: 1fr;
        }
    }

    .admin-node-card {
        background: var(--card-bg, #ffffff);
        border: 1px solid var(--border-color, #e5e7eb);
        border-radius: 14px;
        padding: 20px;
        cursor: pointer;
        position: relative;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        display: flex;
        flex-direction: column;
        gap: 12px;
        overflow: hidden;
    }

    .admin-node-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 6px;
        height: 100%;
        border-top-left-radius: 14px;
        border-bottom-left-radius: 14px;
        background: #9ca3af;
        transition: background 0.3s;
    }

    .admin-node-card.node-1::before {
        background: var(--success-color, #22c55e);
    }

    .admin-node-card.node-2::before {
        background: var(--danger-color, #ef4444);
    }

    .admin-node-card.active {
        border-color: var(--primary-blue, #2563eb);
        box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.1), 0 4px 6px -2px rgba(37, 99, 235, 0.05);
    }

    .admin-node-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
    }

    .node-header-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
    }

    .node-title-area h3 {
        font-size: 16px;
        font-weight: 700;
        color: var(--text-primary);
        margin: 6px 0 2px 0;
    }

    .node-title-area p {
        margin: 0;
        font-size: 12px;
        color: var(--text-secondary);
        word-break: break-all;
    }

    .node-title-area span.badge,
    .badge {
        font-size: 11px;
        font-weight: 700;
        background: #f3f4f6;
        color: #4b5563;
        padding: 2px 8px;
        border-radius: 4px;
        font-family: monospace;
        display: inline-flex;
        align-items: center;
        width: fit-content;
    }

    .mini-status-list {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 6px;
        padding-top: 10px;
        border-top: 1px dashed var(--border-color, #e5e7eb);
    }

    .sensor-mini-tag {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 11px;
        font-weight: 600;
        padding: 2px 6px;
        border-radius: 6px;
        background: #f3f4f6;
        color: #4b5563;
    }

    .sensor-mini-tag.online {
        background: #dcfce7;
        color: #15803d;
    }

    .sensor-mini-tag.offline {
        background: #fee2e2;
        color: #b91c1c;
    }

    .control-panel-card {
        background: #ffffff;
        border: 1px solid var(--border-color, #e5e7eb);
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
        min-height: 480px;
        display: flex;
        flex-direction: column;
        transition: all 0.3s;
    }

    .blank-state {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        flex: 1;
        color: var(--text-secondary);
        text-align: center;
        padding: 40px;
    }

    .blank-state i {
        font-size: 48px;
        color: #cbd5e1;
        margin-bottom: 16px;
    }

    .panel-header {
        border-bottom: 1px solid var(--border-color, #e5e7eb);
        padding-bottom: 16px;
        margin-bottom: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
    }

    .panel-header h2 {
        font-size: 18px;
        font-weight: 700;
        color: var(--text-primary);
        margin: 6px 0 0;
    }

    .sensor-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .sensor-table {
        width: 100%;
        min-width: 620px;
        border-collapse: collapse;
        margin-bottom: 24px;
    }

    .sensor-table th {
        text-align: left;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--text-secondary);
        padding: 10px 12px;
        border-bottom: 2px solid #f1f5f9;
    }

    .sensor-table td {
        padding: 14px 12px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 13px;
        vertical-align: middle;
    }

    .sensor-name-cell {
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: 600;
        color: var(--text-primary);
    }

    .sensor-name-cell i {
        color: var(--primary-blue, #2563eb);
        font-size: 16px;
        width: 20px;
        text-align: center;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 12px;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .status-badge.online {
        background: #dcfce7;
        color: #15803d;
    }

    .status-badge.offline {
        background: #fee2e2;
        color: #b91c1c;
    }

    .panel-section-title {
        font-size: 13px;
        font-weight: 700;
        color: var(--text-secondary);
        text-transform: uppercase;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .actuator-box {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        background: #f8fafc;
        padding: 16px 20px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
    }

    .sirene-button {
        padding: 12px 28px;
        border-radius: 8px;
        border: 2px solid #cbd5e1;
        background: #94a3b8;
        color: white;
        font-weight: bold;
        font-size: 14px;
        cursor: pointer;
        transition: all 0.2s;
        min-width: 140px;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
    }

    .sirene-button:disabled {
        opacity: 0.65;
        cursor: not-allowed;
    }

    .modal-overlay {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.55);
        z-index: 9999;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .modal-card {
        background: #ffffff;
        width: 100%;
        max-width: 560px;
        border-radius: 18px;
        padding: 24px;
        box-shadow: 0 20px 60px rgba(15, 23, 42, 0.25);
        max-height: 90vh;
        overflow-y: auto;
    }

    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 18px;
        gap: 16px;
    }

    .modal-header h3 {
        margin: 0;
        font-size: 20px;
        font-weight: 800;
        color: var(--text-primary);
    }

    .modal-close {
        border: none;
        background: transparent;
        font-size: 28px;
        cursor: pointer;
        color: #64748b;
        line-height: 1;
    }

    .form-grid-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
        margin-bottom: 14px;
    }

    .form-group label {
        font-size: 12px;
        font-weight: 700;
        color: var(--text-secondary);
    }

    .form-control {
        width: 100%;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        padding: 10px 12px;
        font-size: 13px;
        outline: none;
        background: #ffffff;
        color: var(--text-primary);
    }

    .form-control:focus {
        border-color: var(--primary-blue, #2563eb);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .modal-note {
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        border-radius: 12px;
        padding: 12px;
        font-size: 12px;
        line-height: 1.5;
        margin-bottom: 16px;
    }

    .modal-save-btn {
        width: 100%;
        background: var(--primary-blue, #2563eb);
        color: white;
        border: none;
        padding: 12px 16px;
        border-radius: 10px;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-top: 4px;
    }

    .modal-save-btn:disabled {
        background: #94a3b8;
        cursor: not-allowed;
    }

    @media (max-width: 640px) {
        .devices-page-header {
            flex-direction: column;
            align-items: stretch;
        }

        .add-device-top-btn {
            width: 100%;
            justify-content: center;
        }

        .control-panel-card {
            padding: 18px;
        }

        .panel-header {
            align-items: flex-start;
            flex-direction: column;
        }

        .actuator-box {
            flex-direction: column;
            align-items: stretch;
        }

        .sirene-button {
            width: 100%;
        }

        .form-grid-2 {
            grid-template-columns: 1fr;
        }

        .modal-card {
            padding: 18px;
            border-radius: 14px;
        }
    }
</style>

<div class="devices-container">
    <div class="devices-page-header">
        <div>
            <h2 class="section-title">Pusat Manajemen Sensor & Perangkat</h2>
            <p>Data perangkat dari LOCATIONS_DELUVION dan pembacaan terbaru MONITORING_JAKARTA_DELUVION.</p>
        </div>

        <button type="button" class="add-device-top-btn" id="addDeviceBtn">
            <i class="fas fa-plus"></i>
            Tambah Perangkat
        </button>
    </div>

    <div class="admin-grid">
        <div style="display: flex; flex-direction: column; gap: 16px;">
            <div class="panel-section-title">
                <i class="fas fa-microchip"></i> Daftar Node Terhubung
            </div>

            <div id="nodeList" style="display: flex; flex-direction: column; gap: 16px;">
                <div class="admin-node-card">
                    <div class="node-header-row">
                        <div class="node-title-area">
                            <span class="badge">LOADING</span>
                            <h3>Memuat data node...</h3>
                            <p>Mengambil data dari Supabase.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="control-panel-card" id="controlPanel">
            <div class="blank-state" id="panelBlankState">
                <i class="fas fa-sliders-h"></i>
                <h3>Panel Kontrol Belum Terpilih</h3>
                <p>
                    Klik salah satu kartu node di sebelah kiri untuk melihat rincian sensor,
                    status perangkat, dan kontrol sirine.
                </p>
            </div>

            <div id="panelActiveState" style="display: none; flex-direction: column; flex: 1;">
                <div class="panel-header">
                    <div>
                        <span class="badge" id="panelNodeId" style="background: #e0f2fe; color: #0369a1;">
                            NODE
                        </span>
                        <h2 id="panelNodeTitle">Detail Perangkat</h2>
                        <p id="panelNodeLocation" style="margin: 4px 0 0; font-size: 12px; color: var(--text-secondary); word-break: break-all;">
                            -
                        </p>
                    </div>
                    <div class="status-badge offline" id="panelOverallBadge">OFFLINE</div>
                </div>

                <div class="panel-section-title">
                    <i class="fas fa-tasks"></i> Status & Detail Sensor Individu
                </div>

                <div class="sensor-table-wrapper">
                    <table class="sensor-table">
                        <thead>
                            <tr>
                                <th>Sensor</th>
                                <th>Nilai Real-time</th>
                                <th>Status Alat</th>
                            </tr>
                        </thead>
                        <tbody id="sensorTableBody"></tbody>
                    </table>
                </div>

                <div id="actuatorControlSection"
                    style="display: block; margin-top: 16px; border-top: 1px dashed var(--border-color); padding-top: 24px;">
                    <div class="panel-section-title">
                        <i class="fas fa-volume-up"></i> Kontrol Aktuator Sirine
                    </div>

                    <div class="actuator-box">
                        <div>
                            <h4 style="margin: 0 0 6px 0; font-size: 15px; color: var(--text-primary);">
                                Sirine Manual Darurat
                            </h4>
                            <p style="margin: 0; font-size: 12px; color: var(--text-secondary);">
                                Mengubah nilai SIRINE_STATUS pada baris terbaru MONITORING_JAKARTA_DELUVION.
                            </p>
                        </div>

                        <button type="button" id="sireneToggleButtonDevice" class="sirene-button">
                            MATI
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="addDeviceModal" class="modal-overlay" style="display: none;">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Tambah Perangkat Baru</h3>
            <button type="button" id="closeAddDeviceModal" class="modal-close">&times;</button>
        </div>

        <div class="modal-note">
            Menambahkan node baru ke tabel <strong>LOCATIONS_DELUVION</strong> dan inisialisasi data awal ke
            <strong>MONITORING_JAKARTA_DELUVION</strong>.
        </div>

        <form id="addDeviceForm">
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="newNodeId">NODE_ID</label>
                    <input type="text" id="newNodeId" class="form-control" placeholder="Contoh: 3" required>
                </div>

                <div class="form-group">
                    <label for="newSite">SITE</label>
                    <input type="text" id="newSite" class="form-control" placeholder="Contoh: 001" required>
                </div>
            </div>

            <div class="form-group">
                <label for="newLocation">LOCATION</label>
                <input type="text" id="newLocation" class="form-control" placeholder="Contoh: DEPOK" required>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="newLatitude">LATITUDE</label>
                    <input type="text" id="newLatitude" class="form-control" placeholder="Opsional">
                </div>

                <div class="form-group">
                    <label for="newLongitude">LONGITUDE</label>
                    <input type="text" id="newLongitude" class="form-control" placeholder="Opsional">
                </div>
            </div>

            <button type="submit" class="modal-save-btn" id="saveDeviceBtn">
                <i class="fas fa-save"></i>
                Simpan Perangkat
            </button>
        </form>
    </div>
</div>

<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";
    const devicesDataUrl = "{{ route('devices.data') }}";
    const storeDeviceUrl = "{{ route('devices.store') }}";
    const toggleSireneBaseUrl = "{{ url('/devices') }}";

    let selectedNodeId = null;
    let latestNodes = new Map();

    const nodeList = document.getElementById("nodeList");
    const sireneBtn = document.getElementById("sireneToggleButtonDevice");

    const addDeviceBtn = document.getElementById("addDeviceBtn");
    const addDeviceModal = document.getElementById("addDeviceModal");
    const closeAddDeviceModal = document.getElementById("closeAddDeviceModal");
    const addDeviceForm = document.getElementById("addDeviceForm");
    const saveDeviceBtn = document.getElementById("saveDeviceBtn");

    function escapeHtml(value) {
        return String(value ?? "")
            .replaceAll("&", "&amp;")
            .replaceAll("<", "&lt;")
            .replaceAll(">", "&gt;")
            .replaceAll('"', "&quot;")
            .replaceAll("'", "&#039;");
    }

    function formatNodeBadge(node) {
        const nodeId = String(node.NODE_ID ?? "-").trim();
        const site = String(node.SITE ?? "").trim();
        return site ? `NODE ${nodeId} • SITE ${site}` : `NODE ${nodeId}`; }  function formatNodeName(node) { const nodeId = String(node.NODE_ID ?? "-").trim(); const location = String(node.LOCATION ?? "").trim(); return location ? `Node ${nodeId} (${location})` : `Node ${nodeId}`;
    }

    function formatLocation(node) {
        const parts = [];
        if (node.LOCATION) parts.push(`LOCATION: ${node.LOCATION}`); if (node.SITE) parts.push(`SITE: ${node.SITE}`);
        if (node.LATITUDE || node.LONGITUDE) {
            parts.push(`KOORDINAT: ${node.LATITUDE ?? '-'}, ${node.LONGITUDE ?? '-'}`);
        }
        if (node.IDM !== null && node.IDM !== undefined) {
            parts.push(`IDM TERAKHIR: #\${node.IDM}`);
        }
        return parts.length > 0 ? parts.join(" • ") : "Belum ada metadata lokasi";
    }

    function isNodeActive(node) {
        if (node.IDM === null || node.IDM === undefined) {
            return false;
        }
        const sync = String(node.SYNC_STATUS ?? "").toLowerCase();
        return sync === "sent" || sync === "initial" || sync === "manual_siren" || node.WATER_LEVEL !== null;
    }

    function getMiniTagHtml(label, isAvailable) {
        return `
            <span class="sensor-mini-tag \${isAvailable ? "online" : "offline"}">
                <i class="fas \${isAvailable ? "fa-check-circle" : "fa-times-circle"}"></i>
                ${label}:${isAvailable ? "Ada" : "Null"}
            </span>
        `;
    }

    function renderNodeCards() {
        if (!nodeList) return;

        const nodes = Array.from(latestNodes.values()).sort((a, b) => {
            const aId = Number(a.NODE_ID ?? 9999);
            const bId = Number(b.NODE_ID ?? 9999);

            if (!Number.isNaN(aId) && !Number.isNaN(bId)) {
                return aId - bId;
            }
            return String(a.NODE_ID).localeCompare(String(b.NODE_ID));
        });

        if (nodes.length === 0) {
            nodeList.innerHTML = `
                <div class="admin-node-card">
                    <div class="node-header-row">
                        <div class="node-title-area">
                            <span class="badge">NO DATA</span>
                            <h3>Belum ada node terdaftar</h3>
                            <p>Klik tombol "Tambah Perangkat" untuk mendaftarkan node baru.</p>
                        </div>
                    </div>
                </div>
            `;
            return;
        }

        nodeList.innerHTML = nodes.map((node) => {
            const nodeId = String(node.NODE_ID);
            const isActive = isNodeActive(node);
            const isSelected = selectedNodeId === nodeId;

            const hasWaterLevel = node.WATER_LEVEL !== undefined && node.WATER_LEVEL !== null;
            const hasWaterFlow = node.WATER_FLOW !== undefined && node.WATER_FLOW !== null;
            const hasRain = node.RAIN_OMBROMETER !== undefined && node.RAIN_OMBROMETER !== null;
            const hasWind = node.WIND_ANEMOMETER !== undefined && node.WIND_ANEMOMETER !== null;
            const hasSirene = node.SIRINE_STATUS !== undefined && node.SIRINE_STATUS !== null;

            return `
                <div class="admin-node-card node-${escapeHtml(nodeId)}${isSelected ? "active" : ""}"
                    data-node-id="\${escapeHtml(nodeId)}"
                    onclick="selectNode('\${escapeHtml(nodeId)}')">
                    <div class="node-header-row">
                        <div class="node-title-area">
                            <span class="badge">\${escapeHtml(formatNodeBadge(node))}</span>
                            <h3>\${escapeHtml(formatNodeName(node))}</h3>
                            <p>\${escapeHtml(formatLocation(node))}</p>
                        </div>
                        <div class="status-badge \${