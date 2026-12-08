<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use JsonException;

class HeartbeatService
{
    public function validate(
        string $topic,
        string $message
    ): array {

        // Validate payload size.

        if (
            strlen($message) >
            config('heartbeat.max_payload_bytes')
        ) {
            throw new InvalidArgumentException(
                'PAYLOAD_TOO_LARGE'
            );
        }

        // Validate MQTT topic.

        if (!preg_match(
            '#\Adeluvion/nodes/([A-Za-z0-9_-]{1,64})/status\z#',
            $topic,
            $matches
        )) {
            throw new InvalidArgumentException(
                'INVALID_HEARTBEAT_TOPIC'
            );
        }

        $topicNodeId = $matches[1];

        // Decode JSON payload.

        try {

            $data = json_decode(
                $message,
                false,
                16,
                JSON_THROW_ON_ERROR
            );

        } catch (JsonException $e) {

            throw new InvalidArgumentException(
                'INVALID_JSON'
            );
        }

        if (!is_object($data)) {
            throw new InvalidArgumentException(
                'INVALID_PAYLOAD'
            );
        }

        $data = (array) $data;

        // Validate payload fields.

        $requiredFields = [
            'NODE_ID',
            'TYPE',
            'TIMESTAMP',
            'SENSOR_ACTIVE',
            'PENDING_TELEMETRY',
            'PENDING_PHOTOS',
        ];

        if (
            array_diff(
                $requiredFields,
                array_keys($data)
            ) ||
            array_diff(
                array_keys($data),
                $requiredFields
            )
        ) {
            throw new InvalidArgumentException(
                'INVALID_HEARTBEAT_FIELDS'
            );
        }

        // Validate node identity.

        if (
            !is_string($data['NODE_ID']) ||
            $data['NODE_ID'] !== $topicNodeId
        ) {
            throw new InvalidArgumentException(
                'NODE_ID_MISMATCH'
            );
        }

        // Validate message type.

        if ($data['TYPE'] !== 'HEARTBEAT') {
            throw new InvalidArgumentException(
                'INVALID_MESSAGE_TYPE'
            );
        }

        // Validate UTC timestamp.

        if (
            !is_string($data['TIMESTAMP']) ||
            !preg_match(
                '/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z\z/',
                $data['TIMESTAMP']
            )
        ) {
            throw new InvalidArgumentException(
                'INVALID_TIMESTAMP_FORMAT'
            );
        }

        $timestamp = DateTimeImmutable::createFromFormat(
            '!Y-m-d\TH:i:s\Z',
            $data['TIMESTAMP'],
            new DateTimeZone('UTC')
        );

        if (
            $timestamp === false ||
            $timestamp->format(
                'Y-m-d\TH:i:s\Z'
            ) !== $data['TIMESTAMP']
        ) {
            throw new InvalidArgumentException(
                'INVALID_TIMESTAMP'
            );
        }

        $age = time() - $timestamp->getTimestamp();

        if (
            $age >
            config('heartbeat.max_message_age')
        ) {
            throw new InvalidArgumentException(
                'HEARTBEAT_EXPIRED'
            );
        }

        if (
            $age <
            -config('heartbeat.future_tolerance')
        ) {
            throw new InvalidArgumentException(
                'HEARTBEAT_FROM_FUTURE'
            );
        }

        // Validate sensor diagnostics.

        if (!is_object($data['SENSOR_ACTIVE'])) {
            throw new InvalidArgumentException(
                'INVALID_SENSOR_ACTIVE'
            );
        }

        $sensorActive = (array) $data['SENSOR_ACTIVE'];

        $sensorFields = config(
            'heartbeat.sensor_fields'
        );

        if (
            array_diff(
                $sensorFields,
                array_keys($sensorActive)
            ) ||
            array_diff(
                array_keys($sensorActive),
                $sensorFields
            )
        ) {
            throw new InvalidArgumentException(
                'INVALID_SENSOR_FIELDS'
            );
        }

        foreach ($sensorActive as $field => $value) {

            if (
                !is_bool($value) &&
                $value !== null
            ) {
                throw new InvalidArgumentException(
                    'INVALID_SENSOR_VALUE'
                );
            }
        }

        // Validate pending queue counters.

        foreach ([
            'PENDING_TELEMETRY',
            'PENDING_PHOTOS',
        ] as $field) {

            if ($data[$field] === null) {
                continue;
            }

            if (
                !is_int($data[$field]) ||
                $data[$field] < 0 ||
                $data[$field] > 2147483647
            ) {
                throw new InvalidArgumentException(
                    'INVALID_QUEUE_COUNT'
                );
            }
        }

        return [
            'NODE_ID' => $data['NODE_ID'],

            'TIMESTAMP' => $data['TIMESTAMP'],

            'SENSOR_ACTIVE' => $sensorActive,

            'PENDING_TELEMETRY' =>
                $data['PENDING_TELEMETRY'],

            'PENDING_PHOTOS' =>
                $data['PENDING_PHOTOS'],
        ];
    }
}
