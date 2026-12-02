<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Permission halaman Laporan > Pengajuan Service: melihat daftar (read) dan meng-approve (approve).
     */
    private const PERMISSIONS = [
        ['resource' => 'service-requests', 'action' => 'read'],
        ['resource' => 'service-requests', 'action' => 'approve'],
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
