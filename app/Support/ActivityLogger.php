<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Driver;
use App\Models\User;
use App\Traits\LogsActivity;
use DateTimeInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Menulis log aktivitas sebagai kalimat sederhana, contoh
 * "Admin Fleet menghapus data kendaraan dengan plat KB 1234 MP".
 *
 * Pelaku dicari dari guard "web" (user admin) lalu "driver" (PWA). Aksi tanpa pelaku (seeder, cron, queue)
 * tidak dicatat. Super admin hanya dicatat untuk aksi di SUPER_ADMIN_ACTIONS (CRUD dan login).
 */
class ActivityLogger
{
    public const MAX_LENGTH = 500;

    /**
     * Kata kerja per aksi model.
     *
     * @var array<string, string>
     */
    public const VERBS = [
        'create' => 'menambahkan',
        'update' => 'mengubah',
        'delete' => 'menghapus',
    ];

    /**
     * Aksi super admin yang dicatat; aksi lain (mis. logout) dilewati.
     *
     * @var list<string>
     */
    public const SUPER_ADMIN_ACTIONS = ['create', 'update', 'delete', 'login', 'approve', 'reject'];

    /**
     * Log otomatis dari trait LogsActivity. Update tanpa perubahan pada field yang dicatat
     * (mis. hanya updated_at atau password) tidak ditulis.
     *
     * @param  Model&LogsActivity  $model
     */
    public static function logModel(string $action, Model $model): void
    {
        // Cek pelaku lebih dulu agar detail perubahan (bisa butuh query) tidak disusun sia-sia
        $actor = self::actor($action);

        if ($actor === null) {
            return;
        }

        $detail = '';

        if ($action === 'update') {
            $changes = self::changes($model);

            if ($changes === []) {
                return;
            }

            $detail = ' ('.implode(', ', $changes).')';
        }

        $text = trim(self::VERBS[$action].' data '.$model->activityLabel().' '.$model->activityIdentity()).$detail;

        self::log($action, $model->activityModule(), $text, $actor);
    }

    /**
     * Log manual, hasilnya "{nama pelaku} {text}". Contoh: ActivityLogger::log('login', 'auth', 'login ke aplikasi').
     * $actor diisi jika pelaku belum terbaca dari guard (mis. login driver dengan token JWT).
     * Mengembalikan null jika aktivitas ini tidak dicatat (tanpa pelaku, atau super admin untuk aksi di luar SUPER_ADMIN_ACTIONS).
     */
    public static function log(string $action, string $module, string $text, ?Authenticatable $actor = null): ?ActivityLog
    {
        $actor = self::actor($action, $actor);

        if ($actor === null) {
            return null;
        }

        [$type, $id, $name] = $actor instanceof Driver
            ? [ActivityLog::ACTOR_DRIVER, $actor->id, $actor->fullname]
            : [ActivityLog::ACTOR_USER, $actor->id, $actor->name];

        return ActivityLog::create([
            'actor_type' => $type,
            'actor_id' => $id,
            'actor_name' => $name,
            'action' => $action,
            'module' => $module,
            'description' => mb_strimwidth("{$name} {$text}", 0, self::MAX_LENGTH, '...'),
        ]);
    }

    /**
     * Pelaku yang aktivitasnya dicatat: driver, user biasa, atau super admin untuk SUPER_ADMIN_ACTIONS; selain itu null.
     */
    private static function actor(string $action, ?Authenticatable $actor = null): User|Driver|null
    {
        $actor ??= Auth::guard('web')->user() ?? Auth::guard('driver')->user();
        $superAdminLogged = in_array($action, self::SUPER_ADMIN_ACTIONS, true);

        return match (true) {
            $actor instanceof Driver => $actor,
            $actor instanceof User && ($superAdminLogged || ! $actor->isSuperAdmin()) => $actor,
            default => null,
        };
    }

    /**
     * Perubahan field yang didaftarkan di activityFields(), contoh "merk: Toyota → Honda".
     *
     * @param  Model&LogsActivity  $model
     * @return list<string>
     */
    private static function changes(Model $model): array
    {
        $changes = [];
        $changed = $model->getChanges();

        foreach ($model->activityFields() as $key => $label) {
            if (! array_key_exists($key, $changed)) {
                continue;
            }

            $old = self::formatValue($model, $key, $model->getOriginal($key));
            $new = self::formatValue($model, $key, $model->getAttribute($key));

            // Nilai yang tampil sama (mis. foto lama diganti foto baru) ditulis "diganti"
            $changes[] = $old === $new ? "{$label}: diganti" : "{$label}: {$old} → {$new}";
        }

        return $changes;
    }

    /**
     * @param  Model&LogsActivity  $model
     */
    private static function formatValue(Model $model, string $key, mixed $value): string
    {
        $custom = $model->activityValue($key, $value);

        return match (true) {
            $custom !== null => $custom,
            $value === null || $value === '' => '-',
            is_bool($value) => $value ? 'ya' : 'tidak',
            $value instanceof DateTimeInterface => $value->format('d/m/Y H:i'),
            default => (string) $value,
        };
    }
}
