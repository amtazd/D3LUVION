<?php

namespace App\Services;

use App\Repositories\DeviceStatusRepository;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class DeviceAvailabilityService
{
    public function __construct(
        private readonly DeviceStatusRepository $repository
    ) {
    }


    public function getStatus(string $nodeId): array
    {
        return $this->formatStatus(
            $nodeId,
            $this->repository->getStatus($nodeId)
        );
    }


    public function getAllStatuses(): Collection
    {
        return $this->repository
            ->getAllStatuses()
            ->map(
                fn ($row) => $this->formatStatus(
                    (string) $row->NODE_ID,
                    $row
                )
            );
    }


    public function formatStatus(
        string $nodeId,
        ?object $row
    ): array {

        $timeout = (int) config(
            'heartbeat.offline_timeout',
            90
        );

        $sensorFields = config(
            'heartbeat.sensor_fields',
            []
        );

        $sensors = array_fill_keys(
            $sensorFields,
            null
        );

        $lastSeen = null;
        $elapsedSeconds = null;
        $isOnline = false;

        if ($row && $row->LAST_SEEN) {

            $lastSeen = CarbonImmutable::parse(
                $row->LAST_SEEN,
                'UTC'
            )->utc();

            $elapsedSeconds =
                CarbonImmutable::now('UTC')->timestamp
                - $lastSeen->timestamp;

            $isOnline =
                $elapsedSeconds >= 0
                && $elapsedSeconds < $timeout;
        }

        // Only use sensor diagnostics while
        // the device heartbeat is current.

        if ($isOnline && $row) {

            $rawSensors = $row->SENSOR_ACTIVE;

            if (is_string($rawSensors)) {
                $rawSensors = json_decode(
                    $rawSensors,
                    true
                );
            }

            if (is_object($rawSensors)) {
                $rawSensors = (array) $rawSensors;
            }

            if (is_array($rawSensors)) {

                foreach ($sensorFields as $field) {

                    $value =
                        $rawSensors[$field] ?? null;

                    $sensors[$field] =
                        is_bool($value)
                            ? $value
                            : null;
                }
            }
        }

        return [

            'NODE_ID' => $nodeId,

            'DEVICE_STATUS' =>
                $isOnline ? 'ONLINE' : 'OFFLINE',

            'LAST_SEEN' =>
                $lastSeen?->toIso8601String(),

            'SENSOR_ACTIVE' =>
                $sensors,

            'PENDING_TELEMETRY' =>
                $isOnline
                && $row?->PENDING_TELEMETRY !== null
                    ? (int) $row->PENDING_TELEMETRY
                    : null,

            'PENDING_PHOTOS' =>
                $isOnline
                && $row?->PENDING_PHOTOS !== null
                    ? (int) $row->PENDING_PHOTOS
                    : null,

        ];
    }
}
