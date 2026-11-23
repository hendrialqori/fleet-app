<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Permission users:logs & drivers:logs: melihat log aktivitas satu user / driver
     * (aksi "Log aktivitas" di tabel user & driver).
     */
    private const PERMISSIONS = [
        ['resource' => 'users', 'action' => 'logs'],
        ['resource' => 'drivers', 'action' => 'logs'],
    ];

    public function up(): void
    {
        DB::table('permissions')->insertOrIgnore(array_map(
            fn (array $permission) => [...$permission, 'created_at' => now(), 'updated_at' => now()],
            self::PERMISSIONS,
        ));
    }

    public function down(): void
    {
        foreach (self::PERMISSIONS as $permission) {
            $id = DB::table('permissions')->where($permission)->value('id');

            DB::table('role_permissions')->where('permission_id', $id)->delete();
            DB::table('permissions')->where('id', $id)->delete();
        }
    }
};
