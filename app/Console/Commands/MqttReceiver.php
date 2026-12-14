<?php

namespace App\Console\Commands;

use App\Services\MqttService;
use App\Services\DatabaseRecoveryService;
use App\Services\TelemetryService;
use App\Services\HeartbeatService;
use App\Repositories\DeviceStatusRepository;
use App\Repositories\TelemetryRepository;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class MqttReceiver extends Command
{
    protected $signature = 'mqtt:receive
        {--production : Enable production telemetry storage}';

    protected $description =
        'Receive, validate, store and acknowledge Deluvion telemetry';

    public function handle(
        MqttService $mqtt,
        TelemetryService $telemetry,
        TelemetryRepository $repository,
        HeartbeatService $heartbeat,
        DeviceStatusRepository $deviceStatus,
        DatabaseRecoveryService $databaseRecovery
    ): int {

        $isProduction = (bool) $this->option('production');
        $mode = $isProduction ? 'PRODUCTION' : 'TEST';

        $topic = $isProduction
            ? config('mqtt.topics.telemetry')
            : config('mqtt.topics.test');

        $logger = Log::channel('mqtt');

        $delay = 1;
        $stopping = false;
        if (function_exists('pcntl_async_signals') && function_exists('pcntl_signal')) {
            pcntl_async_signals(true);
            $stop = function () use (&$stopping, $mqtt): void {
                $stopping = true;
                $mqtt->interrupt();
            };
            pcntl_signal(SIGTERM, $stop);
            pcntl_signal(SIGINT, $stop);
        }

        while (!$stopping) {
            $connectedAt = null;
            try {
                $mqtt->connect();
                $connectedAt = hrtime(true);

                $logger->info('MQTT_RECEIVER_STARTED', [
                    'mode' => $mode,
                    'topic' => $topic,
                    'tls' => true,
                    'database_write' => $isProduction,
                    'application_ack' => $isProduction,
                ]);

                $this->info('Deluvion MQTT Receiver started');
                $this->info('Receiver mode: ' . $mode);
                $this->info('TLS connection: ESTABLISHED');
                $this->info('Payload validation: ENABLED');
                $this->info('Node verification: ENABLED');
                $this->info('Timestamp policy: ENABLED');
                $this->info('Duplicate detection: ENABLED');

                $this->info(
                    'Application ACK: ' .
                    ($isProduction ? 'ENABLED' : 'DISABLED')
                );

                $this->info(
                    'Database write: ' .
                    ($isProduction ? 'ENABLED' : 'DISABLED')
                );

                $this->line('Subscribed topic: ' . $topic);

                $mqtt->subscribe(
                    $topic,
                    function (
                        string $receivedTopic,
                        string $message
                    ) use (
                        $mqtt,
                        $telemetry,
                        $repository,
                        $databaseRecovery,
                        $isProduction,
                        $mode,
                        $logger
                    ) {

                        $startedAt = microtime(true);

                        $context = [
                            'mode' => $mode,
                            'topic' => $receivedTopic,
                            'payload_bytes' => strlen($message),
                        ];

                        $this->newLine();
                        $this->line(str_repeat('-', 50));
                        $this->line('Received at: ' . now());
                        $this->line('Topic: ' . $receivedTopic);

                        try {
                            if (
                                $isProduction &&
                                !preg_match(
                                    '#\Adeluvion/nodes/[A-Za-z0-9_-]+/telemetry\z#',
                                    $receivedTopic
                                )
                            ) {
                                throw new InvalidArgumentException(
                                    'INVALID_PRODUCTION_TOPIC'
                                );
                            }

                            $data = $databaseRecovery->execute(
                                fn () => $telemetry->validate($receivedTopic, $message),
                                'TELEMETRY_VALIDATE'
                            );

                            $context['node_id'] = $data['NODE_ID'];

                            $this->info('Validation: ACCEPTED');
                            $this->line(
                                'Node ID: ' . $data['NODE_ID']
                            );

                            if ($isProduction) {
                                $result = $databaseRecovery->execute(
                                    fn () => $repository->store($data),
                                    'TELEMETRY_STORE'
                                );

                                $status = $result['status'];
                                $recordId = $result['id'] ?? null;
                            } else {
                                $status = $databaseRecovery->execute(
                                    fn () => $repository->checkDuplicate($data),
                                    'TELEMETRY_DUPLICATE_CHECK'
                                );

                                $recordId = null;
                            }

                            $context['status'] = $status;

                            $context['processing_ms'] = round(
                                (microtime(true) - $startedAt) * 1000,
                                2
                            );

                            $this->line(
                                'Processing status: ' . $status
                            );

                            switch ($status) {

                                case 'STORED':

                                    $context['record_id'] = $recordId;

                                    $logger->info(
                                        'TELEMETRY_STORED',
                                        $context
                                    );

                                    $this->info(
                                        'Database write: SUCCESS'
                                    );

                                    $this->info(
                                        'Supabase record IDM: ' .
                                        $recordId
                                    );

                                    break;

                                case 'NEW':

                                    $logger->info(
                                        'TELEMETRY_TEST_ACCEPTED',
                                        $context
                                    );

                                    $this->info(
                                        'Processing: ACCEPTED'
                                    );

                                    $this->warn(
                                        'Database write: DISABLED (test mode)'
                                    );

                                    break;

                                case 'DUPLICATE':

                                    $context['record_id'] = $recordId;

                                    $logger->warning(
                                        'TELEMETRY_DUPLICATE',
                                        $context
                                    );

                                    $this->warn(
                                        'Processing: DUPLICATE IGNORED'
                                    );

                                    break;

                                case 'CONFLICT':
                                case 'AMBIGUOUS_EXISTING':
                                case 'UNREGISTERED_NODE':

                                    $logger->warning(
                                        'TELEMETRY_REJECTED',
                                        $context
                                    );

                                    $this->error(
                                        'Processing: REJECTED'
                                    );

                                    $this->error(
                                        'Reason: ' . $status
                                    );

                                    $this->warn(
                                        'Database write: BLOCKED'
                                    );

                                    break;

                                default:

                                    $logger->error(
                                        'TELEMETRY_UNKNOWN_RESULT',
                                        $context
                                    );

                                    $this->error(
                                        'Processing: UNKNOWN RESULT'
                                    );
                            }

                            // Send ACK only after confirmed storage.
                            if (
                                $isProduction &&
                                in_array(
                                    $status,
                                    ['STORED', 'DUPLICATE'],
                                    true
                                ) &&
                                $recordId !== null
                            ) {
                                $ackTopic =
                                    'deluvion/nodes/' .
                                    $data['NODE_ID'] .
                                    '/ack';

                                $ackData = [
                                    'NODE_ID' => $data['NODE_ID'],

                                    'TIME_RAN' => str_replace(
                                        ' ',
                                        'T',
                                        $repository->normalizeTimestamp(
                                            $data['TIME_RAN']
                                        )
                                    ) . 'Z',

                                    'STATUS' => 'SYNCED',
                                    'REMOTE_ID' => (int) $recordId,
                                ];

                                try {
                                    $mqtt->publish(
                                        $ackTopic,
                                        $ackData,
                                        1
                                    );

                                    $logger->info(
                                        'TELEMETRY_ACK_SUBMITTED',
                                        [
                                            'node_id' =>
                                                $data['NODE_ID'],

                                            'record_id' => $recordId,
                                            'topic' => $ackTopic,
                                            'source_status' => $status,
                                        ]
                                    );

                                    $this->info(
                                        'Application ACK: SUBMITTED'
                                    );

                                } catch (Throwable $e) {

                                    $logger->error(
                                        'TELEMETRY_ACK_FAILED',
                                        [
                                            'node_id' =>
                                                $data['NODE_ID'],

                                            'record_id' => $recordId,

                                            'error_type' =>
                                                get_class($e),
                                        ]
                                    );

                                    $this->error(
                                        'Application ACK: FAILED'
                                    );

                                    $this->warn(
                                        'Database record remains stored'
                                    );
                                }
                            }

                        } catch (InvalidArgumentException $e) {

                            $context['reason'] = $e->getMessage();

                            $logger->warning(
                                'TELEMETRY_VALIDATION_FAILED',
                                $context
                            );

                            $this->error('Validation: REJECTED');

                            $this->error(
                                'Reason: ' . $e->getMessage()
                            );

                            $this->warn('Database write: BLOCKED');

                        } catch (Throwable $e) {

                            $context['error_type'] = get_class($e);
                            $context['sqlstate'] = $databaseRecovery->getSqlState($e);

                            $logger->error(
                                'TELEMETRY_PROCESSING_FAILED',
                                $context
                            );

                            $this->error('Processing: FAILED');

                            $this->error(
                                'Error type: ' . get_class($e)
                            );

                            $this->warn(
                                'Database write: UNCONFIRMED'
                            );
                        }
                    }
                );

                // Subscribe to device heartbeat.

                if ($isProduction) {

                    $heartbeatTopic = config('heartbeat.topic');

                    $mqtt->subscribe(
                        $heartbeatTopic,

                        function (
                            string $receivedTopic,
                            string $message
                        ) use (
                            $heartbeat,
                            $deviceStatus,
                            $databaseRecovery,
                            $logger
                        ) {

                            $context = [
                                'topic' => $receivedTopic,
                                'payload_bytes' => strlen($message),
                            ];

                            try {

                                $data = $heartbeat->validate(
                                    $receivedTopic,
                                    $message
                                );

                                $context['node_id'] =
                                    $data['NODE_ID'];

                                $databaseRecovery->execute(
                                    fn () => $deviceStatus->store($data),
                                    'HEARTBEAT_STORE'
                                );

                                $logger->info(
                                    'HEARTBEAT_STORED',
                                    $context
                                );

                                $this->info(
                                    'Heartbeat received: Node ' .
                                    $data['NODE_ID']
                                );

                            } catch (InvalidArgumentException $e) {

                                $context['reason'] =
                                    $e->getMessage();

                                $logger->warning(
                                    'HEARTBEAT_REJECTED',
                                    $context
                                );

                                $this->warn(
                                    'Heartbeat rejected: ' .
                                    $e->getMessage()
                                );

                            } catch (Throwable $e) {

                                $context['error_type'] =
                                    get_class($e);
                                $context['sqlstate'] =
                                    $databaseRecovery->getSqlState($e);

                                $logger->error(
                                    'HEARTBEAT_PROCESSING_FAILED',
                                    $context
                                );

                                $this->error(
                                    'Heartbeat processing failed'
                                );
                            }
                        }
                    );

                    $this->info(
                        'Heartbeat topic: ' . $heartbeatTopic
                    );
                }

                $this->line(json_encode(['EVENT' => 'MQTT_READY', 'MODE' => $mode, 'TOPIC' => $topic], JSON_THROW_ON_ERROR));

                $mqtt->listen();
                if (!$stopping) {
                    throw new \RuntimeException('MQTT_LOOP_ENDED');
                }
            } catch (Throwable $e) {
                if (!$stopping) {
                    $logger->error('MQTT_RECEIVER_ERROR', [
                        'mode' => $mode,
                        'error_type' => get_class($e),
                        'error_code' => $e->getCode(),
                    ]);
                }
            } finally {
                try {
                    $mqtt->disconnect();
                } catch (Throwable $e) {
                    $logger->warning('MQTT_DISCONNECT_ERROR', [
                        'error_type' => get_class($e),
                    ]);
                }
            }

            if ($stopping) {
                break;
            }
            // Reset only after a stable connection, not a brief successful CONNECT.
            if ($connectedAt !== null && hrtime(true) - $connectedAt >= 60_000_000_000) {
                $delay = 1;
            }
            $event = ['EVENT' => 'MQTT_RETRY', 'MODE' => $mode, 'RETRY_SECONDS' => $delay];
            $logger->warning('MQTT_RETRY', $event);
            $this->line(json_encode($event, JSON_THROW_ON_ERROR));
            for ($i = 0; $i < $delay && !$stopping; $i++) {
                sleep(1);
            }
            $delay = min(60, $delay * 2);
        }
        $logger->info('MQTT_RECEIVER_STOPPED', ['mode' => $mode]);
        $this->line(json_encode(['EVENT' => 'MQTT_RECEIVER_STOPPED', 'MODE' => $mode], JSON_THROW_ON_ERROR));
        return self::SUCCESS;
    }
}
