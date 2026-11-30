<?php

namespace App\Http\Middleware;

use App\Support\WebPush;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * Jumlah notifikasi terbaru yang tampil di menu lonceng.
     */
    private const NOTIFICATION_LIMIT = 20;

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        return array_merge(parent::share($request), [
            ...parent::share($request),
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => fn () => $this->auth($request),
            // Kunci publik VAPID untuk berlangganan notifikasi browser; null bila Web Push belum diatur
            'push' => fn () => ['public_key' => $request->user() && WebPush::enabled() ? WebPush::publicKey() : null],
            // Menu lonceng; dimuat ulang sendiri dengan only: ['notifications'] (lihat NotificationBell)
            'notifications' => fn () => $this->notifications($request),
        ]);
    }

    /**
     * Notifikasi terbaru user untuk menu lonceng dan jumlah yang belum dibaca. Null untuk tamu.
     *
     * @return array{unread_count: int, items: list<array<string, mixed>>}|null
     */
    private function notifications(Request $request): ?array
    {
        $user = $request->user();

        if (! $user) {
            return null;
        }

        return [
            'unread_count' => $user->unreadNotifications()->count(),
            'items' => $user->notifications()
                ->limit(self::NOTIFICATION_LIMIT)
                ->get(['id', 'data', 'read_at', 'created_at'])
                ->map(fn (DatabaseNotification $notification) => [
                    'id' => $notification->id,
                    'type' => $notification->data['type'] ?? 'info',
                    'title' => $notification->data['title'] ?? 'Notifikasi',
                    'description' => $notification->data['description'] ?? null,
                    'url' => $notification->data['url'] ?? null,
                    'created_at' => $notification->created_at->toIso8601String(),
                    'read' => $notification->read_at !== null,
                ])
                ->all(),
        ];
    }

    /**
     * User yang sedang login (kolom terpilih saja) beserta permission-nya
     * dalam bentuk "{resource}:{action}". Untuk tamu keduanya null.
     *
     * @return array{user: array<string, mixed>|null, permissions: list<string>|null}
     */
    private function auth(Request $request): array
    {
        $user = $request->user();

        if (! $user) {
            return ['user' => null, 'permissions' => null];
        }

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'permissions' => $user->permissionKeys(),
        ];
    }
}
