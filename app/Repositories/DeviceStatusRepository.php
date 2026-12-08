<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DeviceStatusRepository
{
    private const TABLE =
        'DEVICE_STATUS_DELUVION';

    private const LOCATION_TABLE =
        'LOCATIONS_DELUVION';


    public function store(array $data): void
    {
        DB::transaction(function () use ($data) {

            // Verify registered node.

            $registered = DB::table(
                self::LOCATION_TABLE
            )
                ->where(
                    'NODE_ID',
                    $data['NODE_ID']
                )
                ->exists();

            if (!$registered) {
                throw new InvalidArgumentException(
                    'UNREGISTERED_NODE'
                );
            }

            // Update the latest device status.

            DB::table(self::TABLE)->upsert(

                [
                    [
                        'NODE_ID' =>
                            $data['NODE_ID'],

                        'LAST_SEEN' =>
                            now('UTC')->format(
                                'Y-m-d H:i:s.uP'
                            ),

                        'SENSOR_ACTIVE' =>
                            json_encode(
                                $data['SENSOR_ACTIVE'],
                                JSON_THROW_ON_ERROR
                            ),

                        'PENDING_TELEMETRY' =>
                            $data['PENDING_TELEMETRY'],

                        'PENDING_PHOTOS' =>
                            $data['PENDING_PHOTOS'],
                    ]
                ],

                ['NODE_ID'],

                [
                    'LAST_SEEN',
                    'SENSOR_ACTIVE',
                    'PENDING_TELEMETRY',
                    'PENDING_PHOTOS',
                ]
            );
        });
    }


    public function getStatus(
        string $nodeId
    ): ?object {

        return DB::table(self::TABLE)
            ->where('NODE_ID', $nodeId)
            ->first();
    }


    public function getAllStatuses()
    {
        return DB::table(self::TABLE)
            ->get()
            ->keyBy('NODE_ID');
    }
}
