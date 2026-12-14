@extends('layouts.app')

@section('title', 'Kelola Sensor & Perangkat')

@section('content')
<style>
    .devices-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        margin-bottom: 24px;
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

    .panel-section-title {
        font-size: 13px;
        font-weight: 700;
        color: var(--text-secondary);
        text-transform: uppercase;
        margin-bottom: 14px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .devices-card-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
        gap: 20px;
        align-items: stretch;
    }

    @media (max-width: 640px) {
        .devices-card-grid {
            grid-template-columns: 1fr;
        }
    }

    .admin-node-card {
        background: var(--card-bg, #ffffff);
        border: 1px solid var(--border-color, #e5e7eb);
        border-radius: 14px;
        padding: 20px;
        position: relative;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 14px;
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
        background: var(--primary-blue, #2563eb);
        transition: background 0.3s;
    }

    .admin-node-card.node-1::before {
        background: var(--success-color, #22c55e);
    }

    .admin-node-card.node-2::before {
        background: var(--danger-color, #ef4444);
    }

    .admin-node-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 18px -3px rgba(0, 0, 0, 0.07);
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
        margin: 6px 0 3px 0;
    }

    .node-title-area p {
        margin: 0;
        font-size: 12px;
        font-weight: 600;
        color: var(--text-secondary);
        font-family: monospace;
    }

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

    .device-health-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 14px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .battery-row {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .battery-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 12px;
        font-weight: 700;
        color: var(--text-primary);
    }

    .battery-label {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: var(--text-secondary);
    }

    .battery-bar-track {
        width: 100%;
        height: 8px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
    }

    .battery-bar-fill {
        height: 100%;
        border-radius: 999px;
        transition: width 0.35s ease, background 0.35s ease;
    }

    .battery-high { background: #22c55e; }
    .battery-mid  { background: #f59e0b; }
    .battery-low  { background: #ef4444; }
    .battery-none { background: #94a3b8; }

    .maintenance-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
        padding-top: 8px;
        border-top: 1px dashed #cbd5e1;
        font-size: 12px;
    }

    .maint-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 11px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 8px;
        white-space: nowrap;
    }

    .maint-pill.needed {
        background: #fef3c7;
        color: #b45309;
        border: 1px solid #fde68a;
    }

    .maint-pill.ok {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }

    .maint-reason {
        font-size: 11px;
        color: var(--text-secondary);
        text-align: right;
        line-height: 1.4;
    }

    .mini-status-list {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        padding-top: 10px;
        border-top: 1px dashed var(--border-color, #e5e7eb);
    }

    .sensor-mini-tag {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 11px;
        font-weight: 600;
        padding: 3px 7px;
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

    .form-group label .req {
        color: #ef4444;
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

    .modal-error-box {
        display: none;
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
        border-radius: 10px;
        padding: 10px 12px;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 14px;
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
            <p>Pantau kondisi baterai, status perangkat, dan kebutuhan maintenance setiap node secara real-time.</p>
        </div>

        <button type="button" class="add-device-top-btn" id="addDeviceBtn">
            <i class="fas fa-plus"></i>
            Tambah Perangkat
        </button>
    </div>

    <div class="panel-section-title">
        <i class="fas fa-microchip"></i> Daftar Node Terhubung
    </div>

    <div id="nodeList" class="devices-card-grid">
        <div class="admin-node-card">
            <div class="node-header-row">
                <div class="node-title-area">
                    <span class="badge">LOADING</span>
                    <h3>Memuat data node...</h3>
                    <p>Mengambil data perangkat dari database Supabase.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Perangkat -->
<div id="addDeviceModal" class="modal-overlay" style="display: none;">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Tambah Perangkat Baru</h3>
            <button type="button" id="closeAddDeviceModal" class="modal-close">&times;</button>
        </div>

        <div class="modal-note">
            <strong>Node ID</strong> akan dibuat otomatis oleh sistem secara berurutan. Masukkan nomor situs dan nama lokasi perangkat baru.
        </div>

        <div id="modalErrorBox" class="modal-error-box"></div>

        <form id="addDeviceForm">
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="newSite">Situs (SITE) <span class="req">*</span></label>
                    <input type="number" id="newSite" name="site" class="form-control" placeholder="Contoh: 1" min="1" required>
                </div>

                <div class="form-group">
                    <label for="newLocation">Kota Penempatan (Judul Card) <span class="req">*</span></label>
                    <input type="text" id="newLocation" name="location" class="form-control" placeholder="Contoh: PNJ" required>
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="newLatitude">Latitude</label>
                    <input type="text" id="newLatitude" name="latitude" class="form-control" placeholder="Opsional (mis. -6.3421)">
                </div>

                <div class="form-group">
                    <label for="newLongitude">Longitude</label>
                    <input type="text" id="newLongitude" name="longitude" class="form-control" placeholder="Opsional (mis. 106.7382)">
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
    const CSRF_TOKEN = "{{ csrf_token() }}";
    const URL_DEVICES_DATA = "{{ url('/devices/data') }}";
    const URL_STORE_DEVICE = "{{ url('/devices') }}";
    let backendAvailable = false;
    let requestPending = false;

    let latestNodes = [];

    const nodeList = document.getElementById("nodeList");
    const addDeviceBtn = document.getElementById("addDeviceBtn");
    const addDeviceModal = document.getElementById("addDeviceModal");
    const closeAddDeviceModal = document.getElementById("closeAddDeviceModal");
    const addDeviceForm = document.getElementById("addDeviceForm");
    const saveDeviceBtn = document.getElementById("saveDeviceBtn");
    const modalErrorBox = document.getElementById("modalErrorBox");

    function showModalError(message) {
        if (!modalErrorBox) return;
        modalErrorBox.textContent = message;
        modalErrorBox.style.display = "block";
    }

    function clearModalError() {
        if (!modalErrorBox) return;
        modalErrorBox.textContent = "";
        modalErrorBox.style.display = "none";
    }

    function formatNodeBadge(node) {
        const rawId = node.NODE_ID ?? "";
        const numeric = Number(rawId);

        if (rawId !== "" && !Number.isNaN(numeric)) {
            return `DEL-${String(numeric).padStart(3, "0")}`;
        }

        return String(rawId || "NODE").toUpperCase();
    }

    function formatNodeTitle(node) {
        const rawTitle = String(node.REGION || node.LOCATION || "").trim();
        return rawTitle || `Node ${node.NODE_ID ?? "-"}`;
    }

    function formatNodeSubtitle(node) {
        const nodeId = node.NODE_ID ?? "-";
        const site   = node.SITE ?? "-";
        return `NODE ID: ${nodeId} • SITE: ${site}`;
    }



    function isNodeActive(node) {
        if (!backendAvailable) return null;

        if (node.DEVICE_STATUS === "ONLINE") return true;
        if (node.DEVICE_STATUS === "OFFLINE") return false;

        return null;
    }

    function hasValue(val) {
        return val !== undefined && val !== null && val !== "";
    }

    function getSensorStatuses(node, nodeActive) {
        const map = node.SENSOR_ACTIVE || {};

        function diagnostic(field) {
            if (nodeActive === false) return false;
            if (nodeActive !== true) return null;
            return typeof map[field] === "boolean"
                ? map[field]
                : null;
        }

        return {
            lvl: diagnostic("WATER_LEVEL"),
            flow: diagnostic("WATER_FLOW"),
            rain: diagnostic("RAIN_OMBROMETER"),
            wind: diagnostic("WIND_ANEMOMETER"),
            siren: diagnostic("SIRINE_STATUS")
        };
    }

    function getBatteryInfo(node) {
        const rawBatt =
            isNodeActive(node) === true &&
            node.SENSOR_ACTIVE?.BATTERY === true
                ? node.BATTERY
                : null;
        let percent = null;

        if (hasValue(rawBatt)) {
            const num = Number(String(rawBatt).replace("%", "").trim());
            if (!Number.isNaN(num)) {
                percent = Math.max(0, Math.min(100, Math.round(num)));
            }
        }

        if (percent === null) {
            return {
                percent: null,
                label: "Tidak tersedia",
                barClass: "battery-none",
                iconClass: "fa-battery-empty",
                iconColor: "#94a3b8",
                width: 0
            };
        }

        if (percent >= 50) {
            return {
                percent,
                label: `${percent}%`,
                barClass: "battery-high",
                iconClass: percent >= 85 ? "fa-battery-full" : "fa-battery-three-quarters",
                iconColor: "#16a34a",
                width: percent
            };
        }

        if (percent >= 20) {
            return {
                percent,
                label: `${percent}%`,
                barClass: "battery-mid",
                iconClass: "fa-battery-half",
                iconColor: "#d97706",
                width: percent
            };
        }

        return {
            percent,
            label: `${percent}% (Low)`,
            barClass: "battery-low",
            iconClass: "fa-battery-quarter",
            iconColor: "#dc2626",
            width: percent
        };
    }

    function getMaintenanceStatus(node, active, batteryInfo, sensors) {
        if (active === null) {
            return {
                needed: null,
                reason: "Status perangkat belum dapat diverifikasi"
            };
        }

        if (
            node.NEEDS_MAINTENANCE === true ||
            String(node.MAINTENANCE_STATUS || "").toUpperCase() === "NEEDED"
        ) {
            return {
                needed: true,
                reason: node.MAINTENANCE_NOTE || "Ditandai perlu pengecekan"
            };
        }

        if (active === false) {
            return {
                needed: true,
                reason: "Node offline, heartbeat tidak tersedia"
            };
        }

        const issues = [];

        if (batteryInfo.percent !== null && batteryInfo.percent < 25) {
            issues.push(`Baterai lemah (${batteryInfo.percent}%)`);
        }

        const labels = {
            lvl: "Water Level",
            flow: "Water Flow",
            rain: "Rain",
            wind: "Wind",
            siren: "Siren"
        };

        const failed = Object.keys(labels)
            .filter(key => sensors[key] === false)
            .map(key => labels[key]);

        if (failed.length > 0) {
            issues.push(`Sensor ${failed.join(", ")} perlu diperiksa`);
        }

        if (issues.length > 0) {
            return {
                needed: true,
                reason: issues.join("; ")
            };
        }

        if (
            Object.values(sensors).some(value => value === null) ||
            batteryInfo.percent === null
        ) {
            return {
                needed: null,
                reason: "Diagnostik perangkat belum lengkap"
            };
        }

        return {
            needed: false,
            reason: "Semua sistem normal"
        };
    }

    function getMiniTagHtml(label, isAvailable) {
        const state = isAvailable === true
            ? "online"
            : isAvailable === false ? "offline" : "";

        const icon = isAvailable === true
            ? "fa-check-circle"
            : isAvailable === false
                ? "fa-times-circle"
                : "fa-question-circle";

        const text = isAvailable === true
            ? "Online"
            : isAvailable === false ? "Off" : "Unknown";

        return `
            <span class="sensor-mini-tag ${state}">
                <i class="fas ${icon}"></i>
                ${label}: ${text}
            </span>
        `;
    }

    function escapeHtml(value) {
        const element = document.createElement("div");
        element.textContent = String(value ?? "");
        return element.innerHTML;
    }

    function renderNodeCards() {
        if (!nodeList) return;

        const sortedNodes = [...latestNodes].sort((a, b) => {
            const aId = Number(a.NODE_ID ?? 9999);
            const bId = Number(b.NODE_ID ?? 9999);
            if (!Number.isNaN(aId) && !Number.isNaN(bId)) {
                return aId - bId;
            }
            return String(a.NODE_ID).localeCompare(String(b.NODE_ID));
        });

        if (sortedNodes.length === 0) {
            nodeList.innerHTML = `
                <div class="admin-node-card">
                    <div class="node-header-row">
                        <div class="node-title-area">
                            <span class="badge">NO DATA</span>
                            <h3>Belum ada node terdaftar</h3>
                            <p>Klik "Tambah Perangkat" untuk mendaftarkan node ke LOCATIONS_DELUVION.</p>
                        </div>
                    </div>
                </div>
            `;
            return;
        }

        nodeList.innerHTML = sortedNodes.map((node) => {
            const nodeIdStr = String(node.NODE_ID ?? "").trim();
            const accentClass = nodeIdStr === "1" ? "node-1" : (nodeIdStr === "2" ? "node-2" : "");

            const active = isNodeActive(node);
            const battery = getBatteryInfo(node);
            const sensors = getSensorStatuses(node, active);
            const maintenance = getMaintenanceStatus(node, active, battery, sensors);

            return `
                <div class="admin-node-card ${accentClass}">
                    <div class="node-header-row">
                        <div class="node-title-area">
                            <span class="badge">${escapeHtml(formatNodeBadge(node))}</span>
                            <h3>${escapeHtml(formatNodeTitle(node))}</h3>
                            <p>${escapeHtml(formatNodeSubtitle(node))}</p>
                        </div>
                        <div class="status-badge ${active === true ? "online" : active === false ? "offline" : ""}">
                            ${active === true ? "ONLINE" : active === false ? "OFFLINE" : "UNKNOWN"}
                        </div>
                    </div>

                    <div class="device-health-box">
                        <div class="battery-row">
                            <div class="battery-header">
                                <span class="battery-label">
                                    <i class="fas ${battery.iconClass}" style="color: ${battery.iconColor}; font-size: 14px;"></i>
                                    Kapasitas Baterai
                                </span>
                                <span style="color: ${battery.iconColor};">${battery.label}</span>
                            </div>
                            <div class="battery-bar-track">
                                <div class="battery-bar-fill ${battery.barClass}" style="width: ${battery.width}%;"></div>
                            </div>
                        </div>

                        <div class="maintenance-row">
                            <span class="maint-pill ${maintenance.needed === true ? "needed" : maintenance.needed === false ? "ok" : ""}">
                                <i class="fas ${maintenance.needed === true ? "fa-tools" : maintenance.needed === false ? "fa-check-shield" : "fa-question-circle"}"></i>
                                ${maintenance.needed === true ? "Perlu Maintenance" : maintenance.needed === false ? "Tidak Perlu Maintenance" : "Belum Terverifikasi"}
                            </span>
                            <span class="maint-reason">${escapeHtml(maintenance.reason)}</span>
                        </div>
                    </div>

                    <div class="mini-status-list">
                        ${getMiniTagHtml("Lvl", sensors.lvl)}
                        ${getMiniTagHtml("Flow", sensors.flow)}
                        ${getMiniTagHtml("Rain", sensors.rain)}
                        ${getMiniTagHtml("Wind", sensors.wind)}
                        ${getMiniTagHtml("Siren", sensors.siren)}
                    </div>
                </div>
            `;
        }).join("");
    }

    async function fetchDevicesData() {
        if (requestPending) return;
        requestPending = true;

        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 8000);

        try {
            const response = await fetch(URL_DEVICES_DATA, {
                headers: { "Accept": "application/json" },
                cache: "no-store",
                signal: controller.signal
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const result = await response.json();
            if (!Array.isArray(result.nodes)) {
                throw new Error("Invalid devices response");
            }

            latestNodes = result.nodes;
            backendAvailable = true;
            renderNodeCards();
        } catch (err) {
            console.error("Gagal memuat data perangkat:", err);
            backendAvailable = false;

            if (latestNodes.length > 0) {
                renderNodeCards();
            }
            if (latestNodes.length === 0 && nodeList) {
                nodeList.innerHTML = `
                    <div class="admin-node-card">
                        <div class="node-header-row">
                            <div class="node-title-area">
                                <span class="badge">ERROR</span>
                                <h3>Gagal memuat data</h3>
                                <p>Periksa route /devices/data atau koneksi database.</p>
                            </div>
                        </div>
                    </div>
                `;
            }
        } finally {
            clearTimeout(timeout);
            requestPending = false;
        }
    }

    function openAddDeviceModal() {
        clearModalError();
        if (addDeviceModal) {
            addDeviceModal.style.display = "flex";
        }
    }

    function closeModal() {
        clearModalError();
        if (addDeviceModal) {
            addDeviceModal.style.display = "none";
        }
    }

    if (addDeviceBtn) {
        addDeviceBtn.addEventListener("click", openAddDeviceModal);
    }

    if (closeAddDeviceModal) {
        closeAddDeviceModal.addEventListener("click", closeModal);
    }

    if (addDeviceModal) {
        addDeviceModal.addEventListener("click", (e) => {
            if (e.target === addDeviceModal) {
                closeModal();
            }
        });
    }

    if (addDeviceForm) {
        addDeviceForm.addEventListener("submit", async (e) => {
            e.preventDefault();
            clearModalError();

            const payload = {
                site: document.getElementById("newSite").value.trim(),
                region: document.getElementById("newLocation").value.trim(),
                latitude: document.getElementById("newLatitude").value.trim() || null,
                longitude: document.getElementById("newLongitude").value.trim() || null,
            };

            saveDeviceBtn.disabled = true;
            saveDeviceBtn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Menyimpan...`;

            try {
                const response = await fetch(URL_STORE_DEVICE, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-CSRF-TOKEN": CSRF_TOKEN
                    },
                    body: JSON.stringify(payload)
                });

                const data = await response.json();

                if (!response.ok) {
                    if (data.errors) {
                        const firstField = Object.keys(data.errors)[0];
                        throw new Error(data.errors[firstField][0]);
                    }
                    throw new Error(data.message || "Gagal menyimpan perangkat.");
                }

                addDeviceForm.reset();
                closeModal();
                await fetchDevicesData();
            } catch (err) {
                console.error("Error simpan perangkat:", err);
                showModalError(err.message || "Terjadi kesalahan saat menyimpan perangkat.");
            } finally {
                saveDeviceBtn.disabled = false;
                saveDeviceBtn.innerHTML = `<i class="fas fa-save"></i> Simpan Perangkat`;
            }
        });
    }

    fetchDevicesData();
    setInterval(fetchDevicesData, 5000);
</script>
@endsection
