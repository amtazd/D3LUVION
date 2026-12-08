<?php

namespace App\Http\Controllers;

use App\Services\PhotoStorageService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

class PhotoUploadController extends Controller
{
    private const MONITORING_TABLE =
        'RECORDS_MONITORING_DELUVION';

    public function upload(
        Request $request,
        string $nodeId,
        PhotoStorageService $storage
    ): JsonResponse {

        // =====================================
        // NODE AUTHENTICATION
        // =====================================

        $expectedToken = config(
            'deluvion_storage.node_tokens.'.$nodeId
        );

        $providedToken = $request->bearerToken();

        if (
            !is_string($expectedToken) ||
            strlen($expectedToken) !== 64 ||
            !is_string($providedToken) ||
            !hash_equals(
                $expectedToken,
                $providedToken
            )
        ) {
            return response()->json([
                'status' => 'UNAUTHORIZED',
            ], 401);
        }

        // =====================================
        // REQUEST VALIDATION
        // =====================================

        $maxSize = config(
            'deluvion_storage.max_size_kb',
            2048
        );

        $validated = $request->validate([

            'REMOTE_ID' => [
                'required',
                'integer',
                'min:1',
            ],

            'CAPTURED_AT' => [
                'required',
                'date_format:Y-m-d H:i:s',
            ],

            'FILE_HASH' => [
                'required',
                'regex:/^[a-f0-9]{64}$/',
            ],

            'photo' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg',
                'max:'.$maxSize,
                'dimensions:max_width=1920,max_height=1080',
            ],

        ]);

        $remoteId = (int) $validated['REMOTE_ID'];

        $file = $request->file('photo');

        if (
            !$file->isValid() ||
            $file->getMimeType() !== 'image/jpeg'
        ) {
            return response()->json([
                'status' => 'INVALID_PHOTO',
            ], 422);
        }

        $contents = file_get_contents(
            $file->getRealPath()
        );

        if ($contents === false) {
            return response()->json([
                'status' => 'PHOTO_READ_FAILED',
            ], 422);
        }

        $actualHash = hash('sha256', $contents);

        if (!hash_equals(
            $validated['FILE_HASH'],
            $actualHash
        )) {
            return response()->json([
                'status' => 'PHOTO_HASH_MISMATCH',
            ], 422);
        }

        // =====================================
        // RECORD OWNERSHIP
        // =====================================

        try {

            $record = DB::table(
                self::MONITORING_TABLE
            )
                ->where('IDM', $remoteId)
                ->where('NODE_ID', $nodeId)
                ->first();

            if (!$record) {
                return response()->json([
                    'status' => 'RECORD_NOT_FOUND',
                ], 404);
            }

            $capturedAt = new DateTimeImmutable(
                $validated['CAPTURED_AT'],
                new DateTimeZone('UTC')
            );

            $recordTime = new DateTimeImmutable(
                $record->TIME_RAN,
                new DateTimeZone('UTC')
            );

            if (
                $capturedAt->getTimestamp() >
                time() + 60 ||
                abs(
                    $capturedAt->getTimestamp() -
                    $recordTime->getTimestamp()
                ) > 120
            ) {
                return response()->json([
                    'status' => 'PHOTO_TIMESTAMP_INVALID',
                ], 422);
            }

            // =================================
            // SERVER-GENERATED STORAGE PATH
            // =================================

            $filename = sprintf(
                'deluvion_node%s_%s_%s_%sZ.jpg',
                $nodeId,
                $capturedAt->format('Y-m-d_H-i-s'),
                $remoteId,
                substr($actualHash, 0, 12)
            );

            $storagePath = sprintf(
                'node_%s/%s/%s',
                $nodeId,
                $capturedAt->format('Y/m/d'),
                $filename
            );

            if (
                $record->CAM_MONITOR !== null &&
                $record->CAM_MONITOR !== $storagePath
            ) {
                return response()->json([
                    'status' => 'PHOTO_CONFLICT',
                ], 409);
            }

            // =================================
            // UPLOAD TO SUPABASE STORAGE
            // =================================

            $result = $storage->upload(
                $storagePath,
                $contents,
                $actualHash
            );

            // =================================
            // UPDATE MONITORING RECORD
            // =================================

            $updated = DB::table(
                self::MONITORING_TABLE
            )
                ->where('IDM', $remoteId)
                ->where('NODE_ID', $nodeId)
                ->whereNull('CAM_MONITOR')
                ->update([
                    'CAM_MONITOR' => $storagePath,
                ]);

            if ($updated === 0) {

                $existingPath = DB::table(
                    self::MONITORING_TABLE
                )
                    ->where('IDM', $remoteId)
                    ->where('NODE_ID', $nodeId)
                    ->value('CAM_MONITOR');

                if ($existingPath !== $storagePath) {
                    return response()->json([
                        'status' => 'PHOTO_CONFLICT',
                    ], 409);
                }
            }

            Log::info('PHOTO_SYNCED', [
                'node_id' => $nodeId,
                'remote_id' => $remoteId,
                'storage_path' => $storagePath,
                'storage_status' => $result['status'],
            ]);

            return response()->json([

                'STATUS' => 'SYNCED',

                'NODE_ID' => $nodeId,

                'REMOTE_ID' => $remoteId,

                'STORAGE_PATH' => $storagePath,

                'FILE_HASH' => $actualHash,

                'STORAGE_STATUS' => $result['status'],

            ], 200);

        } catch (Throwable $exception) {

            Log::error('PHOTO_SYNC_FAILED', [
                'node_id' => $nodeId,
                'remote_id' => $remoteId,
                'exception_type' => get_class(
                    $exception
                ),
            ]);

            return response()->json([
                'status' => 'PHOTO_SYNC_FAILED',
            ], 503);
        }
    }
}
