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

    public function monitoring()
    {
        $payload = $this->getPamulangSensorData();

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

    public function monitoringData()
    {
        return response()->json($this->getPamulangSensorData());
    }

private function attachLatestPhoto(
    ?object $record,
    string $nodeId
): void {
    if ($record === null) {
        return;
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

    $record->PHOTO_URL = $this->photoStorage
        ->publicUrl($photo->CAM_MONITOR ?? null);

    $record->PHOTO_TIME_RAN = $photo->TIME_RAN ?? null;
}
    private function getPamulangSensorData(): array
    {
        // 1. Ambil metadata koordinat & site dari LOCATIONS_DELUVION
        $nodeHulu = DB::table(self::TABLE_LOCATIONS)
            ->where('NODE_ID', self::HULU_NODE_ID)
            ->first();

        $nodeHilir = DB::table(self::TABLE_LOCATIONS)
            ->where('NODE_ID', self::HILIR_NODE_ID)
            ->first();

        // Ambil lokasi lain selain Node 1 & Node 2
        $otherLocations = DB::table(self::TABLE_LOCATIONS)
            ->whereNotIn('NODE_ID', [self::HULU_NODE_ID, self::HILIR_NODE_ID])
            ->orderBy('NODE_ID')
            ->get();

        // 2. Ambil data sensor terbaru Hulu (NODE_ID = '1') & Hilir (NODE_ID = '2')
        $latestHulu = DB::table(self::TABLE_MONITORING)
            ->where('NODE_ID', self::HULU_NODE_ID)
            ->orderByRaw('"TIME_RAN" DESC NULLS LAST')
            ->orderByDesc('IDM')
            ->first();

        $latestHilir = DB::table(self::TABLE_MONITORING)
            ->where('NODE_ID', self::HILIR_NODE_ID)
            ->orderByRaw('"TIME_RAN" DESC NULLS LAST')
            ->orderByDesc('IDM')
            ->first();

        $this->attachLatestPhoto($latestHulu, self::HULU_NODE_ID);
        $this->attachLatestPhoto($latestHilir, self::HILIR_NODE_ID);

        // 3. Ambil 10 riwayat data terakhir Hulu untuk grafik prediksi
        $huluHistory = DB::table(self::TABLE_MONITORING)
            ->where('NODE_ID', self::HULU_NODE_ID)
            ->orderByRaw('"TIME_RAN" DESC NULLS LAST')
            ->orderByDesc('IDM')
            ->limit(10)
            ->get()
            ->reverse()
            ->values();

        $statuses = $this->deviceAvailability->getAllStatuses();

        $huluStatus = $statuses->get(self::HULU_NODE_ID)
            ?? $this->deviceAvailability->formatStatus(self::HULU_NODE_ID, null);
        $hilirStatus = $statuses->get(self::HILIR_NODE_ID)
            ?? $this->deviceAvailability->formatStatus(self::HILIR_NODE_ID, null);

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

            $latestLog = DB::table(self::TABLE_MONITORING)
                ->where('NODE_ID', $nodeId)
                ->orderByRaw('"TIME_RAN" DESC NULLS LAST')
                ->orderByDesc('IDM')
                ->first();

            $status = $statuses->get($nodeId)
                ?? $this->deviceAvailability->formatStatus($nodeId, null);

            return [
                'NODE_ID'         => $nodeId,
                'SITE'            => $loc->SITE ?? null,
                'REGION'          => $loc->REGION ?? null,
                'LATITUDE'        => $loc->LATITUDE ?? null,
                'LONGITUDE'       => $loc->LONGITUDE ?? null,
                'IDM'             => $latestLog->IDM ?? null,
                'TIME_RAB'        => $latestLog->TIME_RAB ?? null,
                'TIME_RAN'        => $latestLog->TIME_RAN ?? null,
                'TIME_STE'        => $latestLog->TIME_STE ?? null,
                'WATER_LEVEL'     => $latestLog->WATER_LEVEL ?? null,
                'WATER_FLOW'      => $latestLog->WATER_FLOW ?? null,
                'RAIN_OMBROMETER' => $latestLog->RAIN_OMBROMETER ?? null,
                'WIND_ANEMOMETER' => $latestLog->WIND_ANEMOMETER ?? null,
                'WATER_STATUS'    => $latestLog->WATER_STATUS ?? null,
                'SIRINE_STATUS'   => isset($latestLog->SIRINE_STATUS) ? (bool) $latestLog->SIRINE_STATUS : null,
                'CAM_MONITOR'     => $latestLog->CAM_MONITOR ?? null,
                'SYNC_STATUS'     => $latestLog->SYNC_STATUS ?? null,
                'BATTERY'         => $latestLog->BATTERY ?? null,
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
            ->limit(200)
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
                ->limit(200)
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
