<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class MaintenanceController extends Controller
{
    private const TABLE_MAINTENANCE = 'MAINTENANCE_SCHEDULES';
    private const TABLE_LOCATIONS   = 'LOCATIONS_DELUVION';
    private const TABLE_AUDIT       = 'AUDIT_TRAIL_DELUVION';

    private function auditLog(Request $request, string $affectedField, string $notes): void
    {
        try {
            $userId = $request->session()->get('user_id');

            DB::table(self::TABLE_AUDIT)->insert([
                'lastUpdated'     => now('Asia/Jakarta')->toDateTimeString(),
                'affected_column' => self::TABLE_MAINTENANCE,
                'affected_field'  => $affectedField,
                'editedBy'        => $userId ?: null,
                'notes'           => $notes,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal menyimpan audit trail admin ke Supabase', [
                'message' => $e->getMessage(),
                'field'   => $affectedField,
            ]);
        }
    }

    private function getLocationsList()
    {
        return DB::table(self::TABLE_LOCATIONS)
            ->orderBy('SITE')
            ->orderBy('NODE_ID')
            ->get();
    }

    private function getAllowedLocationOptions(?string $currentLocation = null): array
    {
        $options = $this->getLocationsList()
            ->map(function ($loc) {
                $locName = $loc->LOCATION ?: 'Lokasi Tidak Bernama';
                return "Site {$loc->SITE} - {$locName} (Node {$loc->NODE_ID})";
            })
            ->toArray();

        $options[] = 'Lokasi Lainnya';

        // Izinkan nilai lama yang sudah tersimpan di record agar tidak gagal validasi saat di-edit
        if ($currentLocation && !in_array($currentLocation, $options, true)) {
            $options[] = $currentLocation;
        }

        return $options;
    }

    public function index()
    {
        try {
            $schedules = DB::table(self::TABLE_MAINTENANCE)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get();

            $locations = $this->getLocationsList();

            return view('tasks.maintenance', compact('schedules', 'locations'));
        } catch (\Throwable $e) {
            Log::error('Gagal mengambil jadwal maintenance dari Supabase', [
                'message' => $e->getMessage(),
            ]);

            $schedules = collect();
            $locations = collect();

            return view('tasks.maintenance', compact('schedules', 'locations'))
                ->withErrors([
                    'database' => 'Gagal memuat data jadwal pemeliharaan dari database.',
                ]);
        }
    }

    public function store(Request $request)
    {
        $allowedLocations = $this->getAllowedLocationOptions();

        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:100'],
            'date'        => ['required', 'date'],
            'location'    => [
                'required',
                'string',
                Rule::in($allowedLocations),
            ],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $adminUsername = $request->session()->get('username', 'unknown_admin');
            $now           = now('Asia/Jakarta')->toDateTimeString();
            $dateFormatted = Carbon::parse($validated['date'])->toDateString();

            $id = DB::table(self::TABLE_MAINTENANCE)->insertGetId([
                'title'       => $validated['title'],
                'date'        => $dateFormatted,
                'location'    => $validated['location'],
                'status'      => 'Terjadwal',
                'description' => $validated['description'] ?? '',
                'created_by'  => $adminUsername,
                'updated_by'  => $adminUsername,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);

            $this->auditLog(
                $request,
                'INSERT',
                "Admin ({$adminUsername}) menambahkan jadwal #{$id}: {$validated['title']} ({$validated['location']} - {$dateFormatted})"
            );

            return redirect()
                ->back()
                ->with('success', 'Jadwal berhasil ditambahkan!');
        } catch (\Throwable $e) {
            Log::error('Gagal menambahkan jadwal maintenance ke Supabase', [
                'message' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->withErrors([
                    'database' => 'Gagal menambahkan jadwal pemeliharaan.',
                ])
                ->withInput();
        }
    }

    public function update(Request $request, $id)
    {
        $existing        = DB::table(self::TABLE_MAINTENANCE)->where('id', $id)->first();
        $allowedLocations = $this->getAllowedLocationOptions($existing->location ?? null);

        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:100'],
            'date'        => ['required', 'date'],
            'location'    => [
                'required',
                'string',
                Rule::in($allowedLocations),
            ],
            'status'      => [
                'required',
                'string',
                Rule::in([
                    'Terjadwal',
                    'Sedang Berjalan',
                    'Selesai',
                    'Batal',
                ]),
            ],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $adminUsername = $request->session()->get('username', 'unknown_admin');
            $now           = now('Asia/Jakarta')->toDateTimeString();
            $dateFormatted = Carbon::parse($validated['date'])->toDateString();

            $updated = DB::table(self::TABLE_MAINTENANCE)
                ->where('id', $id)
                ->update([
                    'title'       => $validated['title'],
                    'date'        => $dateFormatted,
                    'location'    => $validated['location'],
                    'status'      => $validated['status'],
                    'description' => $validated['description'] ?? '',
                    'updated_by'  => $adminUsername,
                    'updated_at'  => $now,
                ]);

            if (!$updated) {
                throw new \Exception('Data jadwal tidak ditemukan atau tidak berubah.');
            }

            $this->auditLog(
                $request,
                'UPDATE',
                "Admin ({$adminUsername}) memperbarui jadwal #{$id}: {$validated['title']} [Status: {$validated['status']}]"
            );

            return redirect()
                ->back()
                ->with('success', 'Jadwal berhasil diperbarui!');
        } catch (\Throwable $e) {
            Log::error('Gagal memperbarui jadwal maintenance di Supabase', [
                'message' => $e->getMessage(),
                'id'      => $id,
            ]);

            return redirect()
                ->back()
                ->withErrors([
                    'database' => 'Gagal memperbarui jadwal pemeliharaan.',
                ])
                ->withInput();
        }
    }

    public function destroy(Request $request, $id)
    {
        try {
            $adminUsername = $request->session()->get('username', 'unknown_admin');
            $existing      = DB::table(self::TABLE_MAINTENANCE)->where('id', $id)->first();

            $deleted = DB::table(self::TABLE_MAINTENANCE)
                ->where('id', $id)
                ->delete();

            if (!$deleted) {
                throw new \Exception('Data jadwal tidak ditemukan.');
            }

            $titleInfo = $existing->title ?? "ID #{$id}";

            $this->auditLog(
                $request,
                'DELETE',
                "Admin ({$adminUsername}) menghapus jadwal #{$id}: {$titleInfo}"
            );

            return redirect()
                ->back()
                ->with('success', 'Jadwal berhasil dihapus!');
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus jadwal maintenance dari Supabase', [
                'message' => $e->getMessage(),
                'id'      => $id,
            ]);

            return redirect()
                ->back()
                ->withErrors([
                    'database' => 'Gagal menghapus jadwal pemeliharaan.',
                ]);
        }
    }
}