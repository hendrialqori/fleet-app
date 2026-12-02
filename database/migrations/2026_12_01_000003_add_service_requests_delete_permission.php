<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Permission service-requests:delete: menghapus pengajuan service dari admin app.
     */
    private const PERMISSION = ['resource' => 'service-requests', 'action' => 'delete'];

    public function up(): void
    {
        DB::table('permissions')->insertOrIgnore([...self::PERMISSION, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        $id = DB::table('permissions')->where(self::PERMISSION)->value('id');

        DB::table('role_permissions')->where('permission_id', $id)->delete();
        DB::table('permissions')->where('id', $id)->delete();
    }
};
