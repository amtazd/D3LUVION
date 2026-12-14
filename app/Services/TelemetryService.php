<?php

namespace App\Services;

use App\Repositories\TelemetryRepository;
use DateTimeImmutable;
use Illuminate\Support\Facades\Validator;
use JsonException;
use InvalidArgumentException;

class TelemetryService
{
    private const MAX_PAYLOAD_SIZE = 8192;

    private const ALLOWED_FIELDS = [
        'NODE_ID',
        'TIME_RAN',
        'RAIN_OMBROMETER',
        'WIND_ANEMOMETER',
        'WATER_FLOW',
        'WATER_LEVEL',
        'CAM_MONITOR',
        'BATTERY',
        'WATER_STATUS',
        'SIRINE_STATUS',
    ];

    public function __construct(
        private TelemetryRepository $repository
    ) {
    }

    public function validate(
        string $topic,
        string $message
    ): array {

        if (strlen($message) > self::MAX_PAYLOAD_SIZE) {
            throw new InvalidArgumentException(
                'PAYLOAD_TOO_LARGE'
            );
        }

        try {
            $decoded = json_decode(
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

        if (!($decoded instanceof \stdClass)) {
            throw new InvalidArgumentException(
                'INVALID_PAYLOAD_STRUCTURE'
            );
        }

        $data = (array) $decoded;

        $unknownFields = array_diff(
            array_keys($data),
            self::ALLOWED_FIELDS
        );

        if (!empty($unknownFields)) {
            throw new InvalidArgumentException(
                'UNAUTHORIZED_FIELD'
            );
        }

        $validator = Validator::make($data, [

            'NODE_ID' => [
                'required',
                'string',
                'max:64',
                'regex:/\A[A-Za-z0-9_-]+\z/',
            ],

            'TIME_RAN' => [
                'required',
                'string',
                'max:40',
            ],

            'RAIN_OMBROMETER' => [
                'present',
                'nullable',
                'numeric',
                'min:0',
            ],

            'WIND_ANEMOMETER' => [
                'present',
                'nullable',
                'numeric',
                'min:0',
            ],

            'WATER_FLOW' => [
                'present',
                'nullable',
                'numeric',
                'min:0',
            ],

            'WATER_LEVEL' => [
                'present',
                'nullable',
                'numeric',
                'min:0',
            ],

            'CAM_MONITOR' => [
                'present',
                'nullable',
                'string',
                'max:2048',
            ],

            'BATTERY' => [
                'present',
                'nullable',
                'integer',
                'between:0,100',
            ],

            'WATER_STATUS' => [
                'present',
                'nullable',
                'in:AMAN,SIAGA,DARURAT',
            ],

            'SIRINE_STATUS' => [
                'required',
                'boolean',
            ],
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException(
                'FIELD_VALIDATION_FAILED: ' .
                implode(
                    ', ',
                    array_keys(
                        $validator->errors()->toArray()
                    )
                )
            );
        }

        foreach ([
            'RAIN_OMBROMETER',
            'WIND_ANEMOMETER',
            'WATER_FLOW',
            'WATER_LEVEL',
        ] as $field) {

            if ($data[$field] === null) {
                continue;
            }

            if (
                (!is_int($data[$field]) &&
                 !is_float($data[$field])) ||
                !is_finite((float) $data[$field])
            ) {
                throw new InvalidArgumentException(
                    'INVALID_NUMERIC_TYPE: ' . $field
                );
            }
        }

        if (
            $data['BATTERY'] !== null &&
            !is_int($data['BATTERY'])
        ) {
            throw new InvalidArgumentException(
                'INVALID_BATTERY_TYPE'
            );
        }

        if (!is_bool($data['SIRINE_STATUS'])) {
            throw new InvalidArgumentException(
                'INVALID_BOOLEAN_TYPE'
            );
        }

        $timestamp = $data['TIME_RAN'];

        if (!preg_match(
            '/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(Z|[+-]\d{2}:\d{2})\z/',
            $timestamp
        )) {
            throw new InvalidArgumentException(
                'INVALID_TIMESTAMP_FORMAT'
            );
        }

        $parsed = DateTimeImmutable::createFromFormat(
            'Y-m-d\TH:i:sP',
            $timestamp
        );

        $errors = DateTimeImmutable::getLastErrors();

        if (
            $parsed === false ||
            ($errors !== false &&
             ($errors['warning_count'] > 0 ||
              $errors['error_count'] > 0))
        ) {
            throw new InvalidArgumentException(
                'INVALID_TIMESTAMP'
            );
        }

        $maxFutureSeconds = (int) config(
            'mqtt.timestamp.max_future_seconds',
            60
        );

        if (
            $parsed->getTimestamp() >
            (time() + $maxFutureSeconds)
        ) {
            throw new InvalidArgumentException(
                'FUTURE_TIMESTAMP'
            );
        }

        if ($topic !== config('mqtt.topics.test')) {

            if (!preg_match(
                '#\Adeluvion/nodes/([A-Za-z0-9_-]+)/telemetry\z#',
                $topic,
                $matches
            )) {
                throw new InvalidArgumentException(
                    'INVALID_TOPIC'
                );
            }

            if ($matches[1] !== $data['NODE_ID']) {
                throw new InvalidArgumentException(
                    'NODE_ID_MISMATCH'
                );
            }
        }

        if (!$this->repository->nodeExists(
            $data['NODE_ID']
        )) {
            throw new InvalidArgumentException(
                'UNREGISTERED_NODE'
            );
        }

        return $data;
    }
}
