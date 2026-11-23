<?php

namespace App\Traits;

use App\Support\ActivityLogger;

/**
 * Mencatat create, update, dan delete model ke activity_logs lewat ActivityLogger.
 * Hanya berlaku untuk operasi lewat model ($model->save(), ->update(), ->delete());
 * query massal (Model::where(...)->update/delete) dan sync() pivot tidak memicu event ini.
 */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(fn (self $model) => ActivityLogger::logModel('create', $model));
        static::updated(fn (self $model) => ActivityLogger::logModel('update', $model));
        static::deleted(fn (self $model) => ActivityLogger::logModel('delete', $model));
    }

    /**
     * Nama modul di activity_logs, contoh "vehicle".
     */
    abstract public function activityModule(): string;

    /**
     * Nama data di kalimat log, contoh "kendaraan".
     */
    abstract public function activityLabel(): string;

    /**
     * Penanda data yang mudah dikenali (bukan id), contoh "dengan plat KB 1234 MP".
     */
    abstract public function activityIdentity(): string;

    /**
     * Kolom yang perubahannya ditulis saat update => label, contoh ['brand_model' => 'merk'].
     * Jangan masukkan kolom sensitif (password, token, PIN).
     *
     * @return array<string, string>
     */
    public function activityFields(): array
    {
        return [];
    }

    /**
     * Tampilan nilai kolom di detail perubahan; null = format bawaan ActivityLogger.
     */
    public function activityValue(string $key, mixed $value): ?string
    {
        return null;
    }
}
