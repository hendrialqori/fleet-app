<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Banyaknya query role/permission dalam satu request (middleware route + shared prop auth.permissions).
 */
function rolePermissionQueries(): int
{
    return collect(DB::getQueryLog())->filter(fn (array $query) => str_contains($query['query'], '"roles"'))->count();
}

test('a request reads the user\'s roles and permissions once, however many checks it makes', function () {
    $this->actingAs(userWithPermissions(['drivers:read']));
    DB::enableQueryLog();

    // Middleware permission:drivers:read lalu shared prop auth.permissions
    $this->get('/drivers')->assertOk()->assertInertia(fn ($page) => $page->where('auth.permissions', ['drivers:read']));

    // Satu query cek super admin + satu query daftar permission
    expect(rolePermissionQueries())->toBe(2);
});

test('permission checks still follow role changes made between requests', function () {
    $user = userWithPermissions(['drivers:read']);

    $this->actingAs(User::find($user->id))->get('/drivers')->assertOk();

    $user->roles()->detach();

    // Setiap request membaca user baru dari database (seperti session di production)
    $this->actingAs(User::find($user->id))->get('/drivers')->assertForbidden();
});
