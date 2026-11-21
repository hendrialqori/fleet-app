<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Permission finding-reports:export: unduh & export PDF laporan temuan. Hanya dicek di UI
     * (tombol disembunyikan), karena file PDF disajikan langsung dari disk public.
     */
    public function up(): void
    {
        DB::table('permissions')->insertOrIgnore([
            'resource' => 'finding-reports',
            'action' => 'export',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $id = DB::table('permissions')->where(['resource' => 'finding-reports', 'action' => 'export'])->value('id');

        DB::table('role_permissions')->where('permission_id', $id)->delete();
        DB::table('permissions')->where('id', $id)->delete();
    }
};
