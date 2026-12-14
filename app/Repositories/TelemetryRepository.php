<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;
use DateTimeImmutable;
use DateTimeZone;

class TelemetryRepository
{
    private const MONITORING_TABLE =
        'RECORDS_MONITORING_DELUVION';

    private const LOCATION_TABLE =
        'LOCATIONS_DELUVION';

    public function nodeExists(string $nodeId): bool
    {
        return DB::table(self::LOCATION_TABLE)
            ->where('NODE_ID', $nodeId)
            ->exists();
    }

    public function getNode(string $nodeId): ?object
    {
        return DB::table(self::LOCATION_TABLE)
            ->select(
                'NODE_ID',
                'SITE',
                'REGION',
                'TIPE_ALUR'
            )
            ->where('NODE_ID', $nodeId)
            ->first();
    }

    public function normalizeTimestamp(
        string $timestamp
    ): string {

        return (new DateTimeImmutable($timestamp))
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');
    }

    public function countRecords(): int
    {
        return DB::table(self::MONITORING_TABLE)
            ->count();
    }

    private function sameNullableNumber(
        mixed $existing,
        mixed $incoming
    ): bool {

        if ($existing === null || $incoming === null) {
            return $existing === null &&
                   $incoming === null;
        }

        if (
            !is_numeric($existing) ||
            !is_numeric($incoming)
        ) {
            return false;
        }

        return (float) $existing === (float) $incoming;
    }

    private function sameNullableBattery(
        mixed $existing,
        mixed $incoming
    ): bool {

        if ($existing === null || $incoming === null) {
            return $existing === null &&
                   $incoming === null;
        }

        return (int) $existing === $incoming;
    }

    public function checkDuplicate(array $data): string
    {
        // Photo references are managed separately
        // through the authenticated photo upload API.

        if (($data['CAM_MONITOR'] ?? null) !== null) {
            return 'CONFLICT';
        }

        $timestamp = $this->normalizeTimestamp(
            $data['TIME_RAN']
        );

        $records = DB::table(self::MONITORING_TABLE)
            ->where('NODE_ID', $data['NODE_ID'])
            ->where('TIME_RAN', $timestamp)
            ->limit(2)
            ->get();

        if ($records->isEmpty()) {
            return 'NEW';
        }

        if ($records->count() > 1) {
            return 'AMBIGUOUS_EXISTING';
        }

        $existing = $records->first();

        $numericFields = [
            'RAIN_OMBROMETER',
            'WIND_ANEMOMETER',
            'WATER_FLOW',
            'WATER_LEVEL',
        ];

        foreach ($numericFields as $field) {

            if (!$this->sameNullableNumber(
                $existing->$field,
                $data[$field]
            )) {
                return 'CONFLICT';
            }
        }

        if (!$this->sameNullableBattery(
            $existing->BATTERY,
            $data['BATTERY']
        )) {
            return 'CONFLICT';
        }

        if (
            $existing->WATER_STATUS !==
            $data['WATER_STATUS']
        ) {
            return 'CONFLICT';
        }

        if (
            $existing->SIRINE_STATUS === null ||
            filter_var(
                $existing->SIRINE_STATUS,
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            ) !== $data['SIRINE_STATUS']
        ) {
            return 'CONFLICT';
        }

        // CAM_MONITOR is intentionally excluded.
        // An existing record may already contain
        // a photo uploaded through the photo API.

        return 'DUPLICATE';
    }

    public function store(array $data): array
    {
        // Reject photo references supplied through MQTT.

        if (($data['CAM_MONITOR'] ?? null) !== null) {
            return [
                'status' => 'CONFLICT',
                'id' => null,
            ];
        }

        return DB::transaction(function () use ($data) {

            $timestamp = $this->normalizeTimestamp(
                $data['TIME_RAN']
            );

            $lockKey = 'deluvion:telemetry:' .
                $data['NODE_ID'] . ':' . $timestamp;

            DB::selectOne(
                'SELECT pg_advisory_xact_lock(
                    hashtextextended(CAST(? AS text), 0)
                )',
                [$lockKey]
            );

            if (!$this->nodeExists($data['NODE_ID'])) {
                return [
                    'status' => 'UNREGISTERED_NODE',
                    'id' => null,
                ];
            }

            $duplicateStatus = $this->checkDuplicate(
                $data
            );

            if ($duplicateStatus === 'DUPLICATE') {

                $existingId = DB::table(
                    self::MONITORING_TABLE
                )
                    ->where('NODE_ID', $data['NODE_ID'])
                    ->where('TIME_RAN', $timestamp)
                    ->value('IDM');

                return [
                    'status' => 'DUPLICATE',
                    'id' => $existingId,
                ];
            }

            if ($duplicateStatus !== 'NEW') {
                return [
                    'status' => $duplicateStatus,
                    'id' => null,
                ];
            }

            $id = DB::table(self::MONITORING_TABLE)
                ->insertGetId([

                    'NODE_ID' => $data['NODE_ID'],

                    'TIME_RAN' => $timestamp,

                    'TIME_STE' => null,

                    'RAIN_OMBROMETER' =>
                        $data['RAIN_OMBROMETER'],

                    'WIND_ANEMOMETER' =>
                        $data['WIND_ANEMOMETER'],

                    'WATER_FLOW' =>
                        $data['WATER_FLOW'],

                    'WATER_LEVEL' =>
                        $data['WATER_LEVEL'],

                    'CAM_MONITOR' => null,

                    'BATTERY' =>
                        $data['BATTERY'],

                    'WATER_STATUS' =>
                        $data['WATER_STATUS'],

                    'SIRINE_STATUS' =>
                        $data['SIRINE_STATUS'],

                    'SYNC_STATUS' => 'SYNCED',

                ], 'IDM');

            return [
                'status' => 'STORED',
                'id' => $id,
            ];
        });
    }
}
