<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * File foto palsu bertipe image/jpeg; tidak memakai fake()->image() agar tidak butuh ekstensi GD.
 */
function fakePhoto(string $name, int $kilobytes = 100): UploadedFile
{
    return UploadedFile::fake()->create($name, $kilobytes, 'image/jpeg');
}

/**
 * User aktif dengan role super admin (config rbac.super_admin_role): lolos semua permission route.
 * Dipakai test domain yang tidak sedang menguji permission.
 */
function superAdmin(): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::firstOrCreate(['name' => config('rbac.super_admin_role')]));

    return $user;
}

/**
 * User aktif dengan satu role yang hanya punya permission tertentu, contoh ['drivers:read'].
 *
 * @param  list<string>  $permissions
 */
function userWithPermissions(array $permissions): User
{
    $role = Role::create(['name' => 'role-'.Str::lower(Str::random(8))]);

    foreach ($permissions as $key) {
        [$resource, $action] = explode(':', $key);
        $role->permissions()->attach(Permission::firstOrCreate(['resource' => $resource, 'action' => $action]));
    }

    $user = User::factory()->create();
    $user->roles()->attach($role);

    return $user;
}
