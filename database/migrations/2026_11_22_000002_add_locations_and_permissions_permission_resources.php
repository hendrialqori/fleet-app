<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Resource permission baru yang dicek di route: lokasi cabang dan halaman Permissions
     * (role & resource). Baris yang sudah ada dibiarkan.
     */
    private const RESOURCES = ['locations', 'permissions'];

    private const ACTIONS = ['create', 'read', 'update', 'delete'];

    public function up(): void
    {
        $now = now();

        foreach (self::RESOURCES as $resource) {
            foreach (self::ACTIONS as $action) {
                DB::table('permissions')->insertOrIgnore([
                    'resource' => $resource,
                    'action' => $action,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('resource', self::RESOURCES)->pluck('id');

        DB::table('role_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
