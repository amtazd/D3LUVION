<?php

namespace App\Http\Controllers;

use App\Services\DeviceAvailabilityService;
use App\Services\PhotoStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    private const TABLE_MONITORING = 'RECORDS_MONITORING_DELUVION';
    private const TABLE_LOCATIONS  = 'LOCATIONS_DELUVION';
    private const TABLE_QOS        = 'QOS_DELUVION';
    private const TABLE_AUDIT      = 'AUDIT_TRAIL_DELUVION';
    private const TABLE_USERS      = 'USER_ACCESS';

    private const HULU_NODE_ID     = '1';
    private const HILIR_NODE_ID    = '2';

    public function __construct(
        private readonly DeviceAvailabilityService $deviceAvailability,
        private readonly PhotoStorageService $photoStorage
    ) {
    }

    public function monitoring(Request $request)
    {
        $site    = trim((string) $request->query('site', ''));
        $region  = trim((string) $request->query('region', ''));
        $nodeId  = trim((string) $request->query('node_id', ''));
        $payload = $this->getMonitoringSensorData($site, $region, $nodeId);

        return view('monitoring', [
            'latestHulu'     => $payload['hulu'],
            'latestHilir'    => $payload['hilir'],
            'huluHistory'    => $payload['huluHistory'],
            'nodeHulu'       => $payload['nodeHulu'],
            'nodeHilir'      => $payload['nodeHilir'],
            'otherLocations' => $payload['otherLocations'],
            'huluStatus'     => $payload['huluStatus'],
            'hilirStatus'    => $payload['hilirStatus'],
        ]);
    }

    public function monitoringData(Request $request)
    {
        $site   = trim((string) $request->query('site', ''));
        $region = trim((string) $request->query('region', ''));
        $nodeId = trim((string) $request->query('node_id', ''));

        return response()->json($this->getMonitoringSensorData($site, $region, $nodeId));
    }

    private function getLatestNodeRecordWithCamera(?string $nodeId): ?object
    {
        if (!$nodeId) {
            return null;
        }

        $latest = DB::table(self::TABLE_MONITORING)
            ->where('NODE_ID', $nodeId)
            ->orderByRaw('"TIME_RAN" DESC NULLS LAST')
            ->orderByDesc('IDM')
            ->first();

        if (!$latest) {
            return null;
        }

        $photo = DB::table(self::TABLE_MONITORING)
            ->where('NODE_ID', $nodeId)
            ->whereNotNull('CAM_MONITOR')
            ->whereRaw(
                '"CAM_MONITOR" ~* ?',
                ['^node_[^/]+/[0-9]{4}/[0-9]{2}/[0-9]{2}/[^/]+[.]jpg$']
            )
            ->orderByRaw('"TIME_RAN" DESC NULLS LAST')
            ->orderByDesc('IDM')
            ->first(['CAM_MONITOR', 'TIME_RAN']);

        $latest->PHOTO_URL = $this->photoStorage
            ->publicUrl($photo->CAM_MONITOR ?? null);

        $latest->PHOTO_TIME_RAN = $photo->TIME_RAN ?? null;

        if (empty(trim((string) ($latest->CAM_MONITOR ?? ''))) && $photo) {
            $latest->CAM_MONITOR = $photo->CAM_MONITOR;
        }

        return $latest;
    }

    private function getMonitoringSensorData(string $site = '', string $region = '', string $nodeId = ''): array
    {
        $nodeHulu  = null;
        $nodeHilir = null;

        // 1. Jika user memilih card di "Lokasi lain" (berdasarkan SITE, REGION, atau NODE_ID)
        if ($site !== '' || $region !== '' || $nodeId !== '') {
            $query = DB::table(self::TABLE_LOCATIONS)
                ->orderByRaw('CAST("NODE_ID" AS INTEGER) ASC');

            if ($site !== '') {
                $query->whereRaw('LOWER(TRIM("SITE")) = ?', [strtolower($site)]);
            } elseif ($region !== '') {
                $query->whereRaw('LOWER(TRIM("REGION")) = ?', [strtolower($region)]);
            } elseif ($nodeId !== '') {
                $query->where('NODE_ID', $nodeId);
            }

            $matchedNodes = $query->get();

            if ($matchedNodes->isNotEmpty()) {
                // Pisahkan Hulu & Hilir berdasarkan kata kunci di REGION/SITE, atau urutan NODE_ID pertama & kedua
                $nodeHulu = $matchedNodes->first(function ($n) {
                    $label = strtolower((string) (($n->REGION ?? '') . ' ' . ($n->SITE ?? '')));
                    return str_contains($label, 'hulu');
                }) ?? $matchedNodes->first();

                $nodeHilir = $matchedNodes->first(function ($n) use ($nodeHulu) {
                    if ($nodeHulu && (string) $n->NODE_ID === (string) $nodeHulu->NODE_ID) {
                        return false;
                    }
                    $label = strtolower((string) (($n->REGION ?? '') . ' ' . ($n->SITE ?? '')));
                    return str_contains($label, 'hilir');
                }) ?? $matchedNodes->first(function ($n) use ($nodeHulu) {
                    return !$nodeHulu || (string) $n->NODE_ID !== (string) $nodeHulu->NODE_ID;
                });
            }
        }

        // 2. Fallback default awal ke Node 1 (Hulu) & Node 2 (Hilir)
        if (!$nodeHulu && !$nodeHilir) {
            $nodeHulu = DB::table(self::TABLE_LOCATIONS)
                ->where('NODE_ID', self::HULU_NODE_ID)
                ->first();

            $nodeHilir = DB::table(self::TABLE_LOCATIONS)
                ->where('NODE_ID', self::HILIR_NODE_ID)
                ->first();
        }

        $huluNodeId  = $nodeHulu ? (string) $nodeHulu->NODE_ID : null;
        $hilirNodeId = $nodeHilir ? (string) $nodeHilir->NODE_ID : null;

        // Ambil semua lokasi dari LOCATIONS_DELUVION, distinct per SITE agar Hulu & Hilir tidak dobel di FE
        $otherLocations = DB::table(self::TABLE_LOCATIONS)
            ->orderByRaw('CAST("NODE_ID" AS INTEGER) ASC')
            ->get()
            ->unique(function ($row) {
                $s = strtolower(trim((string) ($row->SITE ?? '')));
                $r = strtolower(trim((string) ($row->REGION ?? '')));
                return $s !== '' ? "site:{$s}" : ($r !== '' ? "region:{$r}" : "node:{$row->NODE_ID}");
            })
            ->values();

        // 3. Ambil data sensor & CAM_MONITOR terbaru Hulu & Hilir dari RECORDS_MONITORING_DELUVION
        $latestHulu  = $this->getLatestNodeRecordWithCamera($huluNodeId);
        $latestHilir = $this->getLatestNodeRecordWithCamera($hilirNodeId);

        // 4. Ambil 10 riwayat data terakhir Hulu untuk grafik prediksi
        $huluHistory = $huluNodeId
            ? DB::table(self::TABLE_MONITORING)
                ->where('NODE_ID', $huluNodeId)
                ->orderByRaw('"TIME_RAN" DESC NULLS LAST')
                ->orderByDesc('IDM')
                ->limit(10)
                ->get()
                ->reverse()
                ->values()
            : collect();

        // 5. Ambil status DeviceAvailabilityService sesuai NODE_ID aktif (Hulu & Hilir)
        $statuses = $this->deviceAvailability->getAllStatuses();

        $huluStatus = $huluNodeId
            ? ($statuses->get($huluNodeId) ?? $this->deviceAvailability->formatStatus($huluNodeId, null))
            : null;

        $hilirStatus = $hilirNodeId
            ? ($statuses->get($hilirNodeId) ?? $this->deviceAvailability->formatStatus($hilirNodeId, null))
            : null;

        return [
            'hulu'           => $latestHulu,
            'hilir'          => $latestHilir,
            'huluHistory'    => $huluHistory,
            'nodeHulu'       => $nodeHulu,
            'nodeHilir'      => $nodeHilir,
            'otherLocations' => $otherLocations,
            'huluStatus'     => $huluStatus,
            'hilirStatus'    => $hilirStatus,
        ];
    }

    public function locationDetail($slug)
    {
        return view('tasks.location', compact('slug'));
    }

    public function devices()
    {
        return view('tasks.devices');
    }

    public function devicesData()
    {
        // 1. Master daftar perangkat murni dari LOCATIONS_DELUVION
        $locations = DB::table(self::TABLE_LOCATIONS)
            ->orderBy('NODE_ID')
            ->get();

        $statuses = $this->deviceAvailability->getAllStatuses();

        $nodes = $locations->map(function ($loc) use ($statuses) {
            $nodeId = (string) $loc->NODE_ID;

            $latestLog = $this->getLatestNodeRecordWithCamera($nodeId);

            $status = $statuses->get($nodeId)
                ?? $this->deviceAvailability->formatStatus($nodeId, null);

            return [
                'NODE_ID'           => $nodeId,
                'SITE'              => $loc->SITE ?? null,
                'REGION'            => $loc->REGION ?? null,
                'LATITUDE'          => $loc->LATITUDE ?? null,
                'LONGITUDE'         => $loc->LONGITUDE ?? null,
                'IDM'               => $latestLog->IDM ?? null,
                'TIME_RAB'          => $latestLog->TIME_RAB ?? null,
                'TIME_RAN'          => $latestLog->TIME_RAN ?? null,
                'TIME_STE'          => $latestLog->TIME_STE ?? null,
                'WATER_LEVEL'       => $latestLog->WATER_LEVEL ?? null,
                'WATER_FLOW'        => $latestLog->WATER_FLOW ?? null,
                'RAIN_OMBROMETER'   => $latestLog->RAIN_OMBROMETER ?? null,
                'WIND_ANEMOMETER'   => $latestLog->WIND_ANEMOMETER ?? null,
                'WATER_STATUS'      => $latestLog->WATER_STATUS ?? null,
                'SIRINE_STATUS'     => isset($latestLog->SIRINE_STATUS) ? (bool) $latestLog->SIRINE_STATUS : null,
                'CAM_MONITOR'       => $latestLog->CAM_MONITOR ?? null,
                'SYNC_STATUS'       => $latestLog->SYNC_STATUS ?? null,
                'BATTERY'           => $latestLog->BATTERY ?? null,
                'DEVICE_STATUS'     => $status['DEVICE_STATUS'],
                'LAST_SEEN'         => $status['LAST_SEEN'],
                'SENSOR_ACTIVE'     => $status['SENSOR_ACTIVE'],
                'PENDING_TELEMETRY' => $status['PENDING_TELEMETRY'],
                'PENDING_PHOTOS'    => $status['PENDING_PHOTOS'],
            ];
        })->values();

        return response()->json([
            'nodes' => $nodes,
        ]);
    }

    public function storeDevice(Request $request)
    {
        $validated = $request->validate([
            'site'      => ['required', 'string', 'max:50'],
            'region'    => ['required', 'string', 'max:255'],
            'latitude'  => ['nullable', 'string', 'max:50'],
            'longitude' => ['nullable', 'string', 'max:50'],
        ]);

        // Auto-generate NODE_ID berikutnya (1, 2, 3, ...)
        $maxNodeId = DB::table(self::TABLE_LOCATIONS)
            ->selectRaw('COALESCE(MAX(CAST("NODE_ID" AS INTEGER)), 0) as max_id')
            ->value('max_id');

        $nextNodeId = (string) (((int) $maxNodeId) + 1);
        $site       = trim($validated['site']);
        $region     = trim($validated['region']);
        $latitude   = isset($validated['latitude']) && trim($validated['latitude']) !== ''
            ? trim($validated['latitude'])
            : null;
        $longitude  = isset($validated['longitude']) && trim($validated['longitude']) !== ''
            ? trim($validated['longitude'])
            : null;

        try {
            DB::table(self::TABLE_LOCATIONS)->insert([
                'NODE_ID'   => $nextNodeId,
                'SITE'      => $site,
                'REGION'    => $region,
                'LATITUDE'  => $latitude,
                'LONGITUDE' => $longitude,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Gagal menyimpan ke database: ' . $e->getMessage(),
            ], 500);
        }

        // Catat ke AUDIT_TRAIL_DELUVION
        try {
            $nowWib        = now('Asia/Jakarta')->toDateTimeString();
            $adminUsername = $request->session()->get('username', 'Admin');

            DB::table(self::TABLE_AUDIT)->insert([
                'lastUpdated'     => $nowWib,
                'affected_column' => self::TABLE_LOCATIONS,
                'affected_field'  => 'INSERT',
                'editedBy'        => $request->session()->get('user_id') ?: null,
                'notes'           => "Admin ({$adminUsername}) menambahkan perangkat baru Node {$nextNodeId} - Site {$site} ({$region})",
            ]);
        } catch (\Throwable $e) {
            // Abaikan error log sekunder
        }

        return response()->json([
            'node_id' => $nextNodeId,
            'message' => "Perangkat baru berhasil ditambahkan dengan Node ID {$nextNodeId}.",
        ]);
    }

    public function toggleSirene(Request $request, string $nodeId)
    {
        $latestLog = DB::table(self::TABLE_MONITORING)
            ->where('NODE_ID', $nodeId)
            ->orderByDesc('IDM')
            ->first();

        $nowWib = now('Asia/Jakarta')->toDateTimeString();

        if ($latestLog) {
            $newState = !((bool) ($latestLog->SIRINE_STATUS ?? false));

            DB::table(self::TABLE_MONITORING)
                ->where('IDM', $latestLog->IDM)
                ->update([
                    'SIRINE_STATUS' => $newState,
                ]);
        } else {
            $newState = true;

            DB::table(self::TABLE_MONITORING)->insert([
                'NODE_ID'         => $nodeId,
                'TIME_RAN'        => $nowWib,
                'TIME_RAB'        => $nowWib,
                'EXTRACTED'       => $nowWib,
                'WATER_LEVEL'     => 0,
                'WATER_FLOW'      => 0,
                'RAIN_OMBROMETER' => 0,
                'WIND_ANEMOMETER' => 0,
                'WATER_STATUS'    => 'AMAN',
                'SIRINE_STATUS'   => $newState,
                'SYNC_STATUS'     => 'MANUAL_SIREN',
            ]);
        }

        // Catat perubahan sirine ke AUDIT_TRAIL_DELUVION
        try {
            $adminUsername = $request->session()->get('username', 'Admin');
            $statusLabel   = $newState ? 'MENYALA (ON)' : 'MATI (OFF)';

            DB::table(self::TABLE_AUDIT)->insert([
                'lastUpdated'     => $nowWib,
                'affected_column' => self::TABLE_MONITORING,
                'affected_field'  => 'SIRINE_STATUS',
                'editedBy'        => $request->session()->get('user_id') ?: null,
                'notes'           => "Admin ({$adminUsername}) mengubah status Sirine Node {$nodeId} menjadi {$statusLabel}",
            ]);
        } catch (\Throwable $e) {
            // Abaikan error log sekunder
        }

        return response()->json([
            'node_id'       => $nodeId,
            'sirine_status' => $newState,
            'message'       => $newState
                ? "Sirine Node {$nodeId} berhasil DINYALAKAN."
                : "Sirine Node {$nodeId} berhasil DIMATIKAN.",
        ]);
    }

    public function qos()
    {
        return view('tasks.qos');
    }

    public function qosData()
    {
        $locations = DB::table(self::TABLE_LOCATIONS)
            ->orderBy('NODE_ID')
            ->get();

        $qosLogs = collect();

        try {
            $qosLogs = DB::table(self::TABLE_QOS)
                ->orderByDesc('QOS_ID')
                ->limit(200)
                ->get();
        } catch (\Throwable $e) {
            try {
                $qosLogs = DB::table(self::TABLE_QOS)
                    ->limit(200)
                    ->get();
            } catch (\Throwable $inner) {
                $qosLogs = collect();
            }
        }

        return response()->json([
            'locations' => $locations,
            'qos'       => $qosLogs,
        ]);
    }

    public function logs()
    {
        return view('tasks.logs');
    }

    public function logsData()
    {
        $locations = DB::table(self::TABLE_LOCATIONS)
            ->orderBy('NODE_ID')
            ->get();

        // 1. Ambil riwayat sensor & kamera dari RECORDS_MONITORING_DELUVION
        $sensorLogs = DB::table(self::TABLE_MONITORING)
            ->orderByDesc('TIME_RAN')
            ->orderByDesc('IDM')
            ->limit(500)
            ->get();

        $sensorLogs->each(function ($row) {
            $row->PHOTO_URL = $this->photoStorage->publicUrl($row->CAM_MONITOR ?? null);
        });

        // 2. Ambil riwayat aktivitas admin dari AUDIT_TRAIL_DELUVION + nama admin dari USER_ACCESS
        $webLogs = collect();
        try {
            $webLogs = DB::table(self::TABLE_AUDIT)
                ->leftJoin(
                    self::TABLE_USERS,
                    self::TABLE_AUDIT . '.editedBy',
                    '=',
                    self::TABLE_USERS . '.USER_ID'
                )
                ->select([
                    self::TABLE_AUDIT . '.ID_AUDIT',
                    self::TABLE_AUDIT . '.lastUpdated',
                    self::TABLE_AUDIT . '.affected_column',
                    self::TABLE_AUDIT . '.affected_field',
                    self::TABLE_AUDIT . '.editedBy',
                    self::TABLE_AUDIT . '.notes',
                    self::TABLE_USERS . '.USERNAME',
                    self::TABLE_USERS . '.USER_ROLE',
                ])
                ->orderByDesc(self::TABLE_AUDIT . '.ID_AUDIT')
                ->limit(50)
                ->get();
        } catch (\Throwable $e) {
            $webLogs = collect();
        }

        return response()->json([
            'locations'  => $locations,
            'sensorLogs' => $sensorLogs,
            'webLogs'    => $webLogs,
        ]);
    }
}