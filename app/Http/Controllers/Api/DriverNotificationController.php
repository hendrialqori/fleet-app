<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Halaman Notifikasi aplikasi PWA driver: daftar notifikasi driver yang login (terbaru dulu),
 * tandai dibaca satu per satu atau semuanya. Lihat docs/api/driver-notifications.md.
 */
class DriverNotificationController extends Controller
{
    private const PER_PAGE = 20;

    public function index(Request $request): JsonResponse
    {
        $driver = $this->driver($request);
        $page = $driver->notifications()->paginate(self::PER_PAGE, ['id', 'data', 'read_at', 'created_at']);

        return response()->json([
            'data' => $page->getCollection()->map(fn (DatabaseNotification $notification) => [
                'id' => $notification->id,
                'type' => $notification->data['type'] ?? 'info',
                'title' => $notification->data['title'] ?? 'Notifikasi',
                'description' => $notification->data['description'] ?? null,
                'service_request_id' => $notification->data['service_request_id'] ?? null,
                'read' => $notification->read_at !== null,
                'created_at' => $notification->created_at->toIso8601String(),
            ])->all(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
            'unread_count' => $driver->unreadNotifications()->count(),
        ]);
    }

    /**
     * Jumlah notifikasi belum dibaca, untuk badge lonceng/menu (ringan, bisa dipanggil berkala).
     */
    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json(['unread_count' => $this->driver($request)->unreadNotifications()->count()]);
    }

    /**
     * Tandai satu notifikasi dibaca; notifikasi milik driver lain dianggap tidak ada (404).
     */
    public function read(Request $request, string $notification): Response
    {
        $this->driver($request)->notifications()->findOrFail($notification)->markAsRead();

        return response()->noContent();
    }

    public function readAll(Request $request): Response
    {
        $this->driver($request)->unreadNotifications()->update(['read_at' => now()]);

        return response()->noContent();
    }

    private function driver(Request $request): Driver
    {
        /** @var Driver */
        return $request->user('driver');
    }
}
