<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    /**
     * Resource (halaman) beserta action-nya yang sudah ada di aplikasi.
     *
     * @var array<string, list<string>>
     */
    private const RESOURCES = [
        'driver-logs' => ['create', 'read', 'update', 'delete'],
        // logs = melihat log aktivitas driver / user (aksi "Log aktivitas" di tabel)
        'drivers' => ['create', 'read', 'update', 'delete', 'logs'],
        // export = unduh / export PDF laporan (hanya dicek di UI, file PDF tetap publik)
        'finding-reports' => ['create', 'read', 'update', 'delete', 'export'],
        'locations' => ['create', 'read', 'update', 'delete'],
        'permissions' => ['create', 'read', 'update', 'delete'],
        // approve = meng-approve pengajuan service dari admin app
        'service-requests' => ['read', 'approve', 'delete'],
        'users' => ['create', 'read', 'update', 'delete', 'logs'],
        'vehicles' => ['create', 'read', 'update', 'delete'],
    ];

    /**
     * Seed permission awal dan role super admin (config rbac.super_admin_role) dengan semua permission.
     * Aman dijalankan berulang kali (idempotent).
     */
    public function run(): void
    {
        foreach (self::RESOURCES as $resource => $actions) {
            foreach ($actions as $action) {
                Permission::firstOrCreate(['resource' => $resource, 'action' => $action]);
            }
        }

        $superAdmin = Role::firstOrCreate(
            ['name' => config('rbac.super_admin_role')],
            ['description' => 'Akses penuh ke semua menu'],
        );

        $superAdmin->permissions()->syncWithoutDetaching(Permission::pluck('id'));
    }
}
