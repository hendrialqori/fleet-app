<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RbacSeeder::class);

        // User::factory(10)->create();

        // Akun awal untuk login (password: "password"), sudah aktif dan berrole super admin
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $user->roles()->syncWithoutDetaching(Role::where('name', config('rbac.super_admin_role'))->pluck('id'));
    }
}
