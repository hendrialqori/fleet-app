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
        'rekap' => ['read'],
        'log-activity-driver' => ['create', 'read', 'update', 'delete'],
        'finding-report-fleet' => ['create', 'read', 'update', 'delete'],
        'fleet' => ['create', 'read', 'update', 'delete'],
        'driver' => ['create', 'read', 'update', 'delete'],
        'user' => ['create', 'read', 'update', 'delete'],
        'permission' => ['create', 'read', 'update', 'delete'],
    ];

    /**
     * Seed permission awal dan role super-admin dengan semua permission.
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
            ['name' => 'super-admin'],
            ['description' => 'Akses penuh ke semua menu'],
        );

        $superAdmin->permissions()->syncWithoutDetaching(Permission::pluck('id'));
    }
}
