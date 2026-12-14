<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDOException;
use Throwable;

class DatabaseRecoveryService
{
    public function execute(
        Closure $operation,
        string $operationName
    ): mixed {

        try {

            return $operation();

        } catch (Throwable $e) {

            $sqlState = $this->getSqlState($e);

            $recoverable = $this->isConnectionFailure($e);

            $logger = Log::channel('mqtt');

            $logger->warning('DATABASE_OPERATION_FAILED', [
                'operation' => $operationName,
                'error_type' => get_class($e),
                'sqlstate' => $sqlState,
                'recoverable' => $recoverable,
            ]);

            // Do not retry non-connection errors.

            if (!$recoverable) {
                throw $e;
            }

            $connection = config('database.default');

            $logger->warning('DATABASE_RECOVERY_STARTED', [
                'operation' => $operationName,
                'connection' => $connection,
                'sqlstate' => $sqlState,
            ]);

            try {

                // Remove the stale connection and
                // its associated transaction state.

                DB::purge($connection);

                // Establish a fresh connection.

                DB::reconnect($connection);

                DB::connection($connection)
                    ->select('SELECT 1');

                // Retry the complete repository
                // operation only once.

                $result = $operation();

                $logger->info('DATABASE_RECOVERY_SUCCESS', [
                    'operation' => $operationName,
                    'connection' => $connection,
                ]);

                return $result;

            } catch (Throwable $retryError) {

                $logger->error('DATABASE_RECOVERY_FAILED', [
                    'operation' => $operationName,
                    'error_type' => get_class($retryError),
                    'sqlstate' =>
                        $this->getSqlState($retryError),
                ]);

                if ($this->isConnectionFailure($retryError)) {
                    DB::purge($connection);
                }

                throw $retryError;
            }
        }
    }


    public function getSqlState(
        Throwable $error
    ): ?string {

        $current = $error;

        while ($current !== null) {

            if ($current instanceof PDOException) {

                $state = $current->errorInfo[0]
                    ?? $current->getCode();

                $state = strtoupper((string) $state);

                if (preg_match('/^[A-Z0-9]{5}$/', $state)) {
                    return $state;
                }
            }

            $current = $current->getPrevious();
        }

        return null;
    }


    private function isConnectionFailure(
        Throwable $error
    ): bool {

        $current = $error;

        while ($current !== null) {

            if ($current instanceof PDOException) {

                $state = $this->getSqlState($current);

                // SQLSTATE class 08:
                // connection exceptions.

                if (
                    $state !== null &&
                    str_starts_with($state, '08')
                ) {
                    return true;
                }

                // PostgreSQL shutdown conditions.

                if (in_array(
                    $state,
                    ['57P01', '57P02', '57P03', '57P05'],
                    true
                )) {
                    return true;
                }

                // Some PDO connection failures use
                // generic SQLSTATE values.

                $message = strtolower(
                    $current->getMessage()
                );

                $connectionErrors = [
                    'server closed the connection unexpectedly',
                    'ssl connection has been closed unexpectedly',
                    'ssl syscall error: eof detected',
                    'connection reset by peer',
                    'broken pipe',
                    'no connection to the server',
                    'connection refused',
                    'connection timed out',
                    'could not connect to server',
                    'connection is closed',
                ];

                foreach ($connectionErrors as $pattern) {

                    if (str_contains($message, $pattern)) {
                        return true;
                    }
                }
            }

            $current = $current->getPrevious();
        }

        return false;
    }
}
