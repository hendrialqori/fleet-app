<?php

namespace App\Http\Controllers\ActivityLog;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Log aktivitas satu user atau driver, untuk panel "Log aktivitas" di halaman user & driver.
 * Dijawab JSON (bukan Inertia) karena dimuat di panel lewat fetch, terbaru di atas, 20 per halaman (?page=).
 */
class ActorActivityLogController extends Controller
{
    public const PER_PAGE = 20;

    public function user(User $user): JsonResponse
    {
        return $this->logs(ActivityLog::ACTOR_USER, $user->id);
    }

    public function driver(Driver $driver): JsonResponse
    {
        return $this->logs(ActivityLog::ACTOR_DRIVER, $driver->id);
    }

    /**
     * Log aktivitas user yang login sendiri, untuk kolom "Aktivitas saya" di Pengaturan > Profil (tanpa permission).
     */
    public function mine(Request $request): JsonResponse
    {
        return $this->logs(ActivityLog::ACTOR_USER, $request->user()->id);
    }

    private function logs(string $actorType, int $actorId): JsonResponse
    {
        $logs = ActivityLog::query()
            ->forActor($actorType, $actorId)
            ->latest('created_at')
            ->latest('id')
            ->paginate(self::PER_PAGE, ['id', 'action', 'module', 'description', 'created_at']);

        return response()->json([
            'data' => $logs->getCollection()->map(fn (ActivityLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'module' => $log->module,
                'description' => $log->description,
                'created_at' => $log->created_at->toIso8601String(),
            ]),
            'current_page' => $logs->currentPage(),
            'last_page' => $logs->lastPage(),
            'per_page' => $logs->perPage(),
            'total' => $logs->total(),
            'from' => $logs->firstItem(),
            'to' => $logs->lastItem(),
        ]);
    }
}
