<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(superAdmin());
});

function createResource(string $resource, array $actions): array
{
    return collect($actions)
        ->mapWithKeys(fn (string $action) => [$action => Permission::create(['resource' => $resource, 'action' => $action])])
        ->all();
}

test('permission page shows roles, permissions and role permissions', function () {
    $role = Role::create(['name' => 'admin-it']);
    $permissions = createResource('driver', ['create', 'read']);
    $role->permissions()->attach($permissions['read']->id);

    $this->get('/permissions')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('permissions', false) // halaman berada di pages/permissions/index.tsx
            // Termasuk role super admin milik user yang login
            ->has('roles', 2)
            // 2 di atas + 14 dari migration (resource locations & permissions, finding-reports:export, users:logs, drivers:logs,
            // service-requests:read, approve & delete)
            ->has('permissions', 16)
            ->has('rolePermissions', 1)
            ->where('rolePermissions.0.permission_id', $permissions['read']->id));
});

test('a role can be created and renamed', function () {
    $this->post('/roles', ['name' => 'admin-gudang', 'description' => 'Gudang'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/permissions');

    $role = Role::firstWhere('name', 'admin-gudang');

    $this->put("/roles/{$role->id}", ['name' => 'admin-gudang', 'description' => 'Gudang pusat'])
        ->assertSessionHasNoErrors();

    expect($role->fresh()->description)->toBe('Gudang pusat');
});

test('role names must be lowercase without spaces and unique', function (string $name) {
    Role::create(['name' => 'supervisor']);

    $this->post('/roles', ['name' => $name])->assertSessionHasErrors('name');
})->with(['Admin', 'admin gudang', 'admin.it', '', 'supervisor']);

test('saving role permissions replaces the previous selection', function () {
    $role = Role::create(['name' => 'admin-it']);
    $permissions = createResource('driver', ['create', 'read', 'update']);
    $role->permissions()->attach($permissions['create']->id);

    $this->put("/roles/{$role->id}/permissions", [
        'permission_ids' => [$permissions['read']->id, $permissions['update']->id],
    ])->assertSessionHasNoErrors()->assertRedirect('/permissions');

    expect($role->permissions()->pluck('permissions.id')->sort()->values()->all())
        ->toBe([$permissions['read']->id, $permissions['update']->id]);

    $this->put("/roles/{$role->id}/permissions", ['permission_ids' => []])->assertSessionHasNoErrors();

    expect($role->permissions()->count())->toBe(0);
});

test('saving role permissions rejects unknown permissions', function () {
    $role = Role::create(['name' => 'admin-it']);

    $this->put("/roles/{$role->id}/permissions", ['permission_ids' => [999]])
        ->assertSessionHasErrors('permission_ids.0');
});

test('a resource is created as one permission per action', function () {
    $this->post('/permission-resources', ['resource' => 'product', 'actions' => ['create', 'read', 'export']])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/permissions');

    expect(Permission::where('resource', 'product')->pluck('action')->sort()->values()->all())
        ->toBe(['create', 'export', 'read']);
});

test('creating a resource validates the input', function (array $input, string $field) {
    createResource('driver', ['read']);

    $this->post('/permission-resources', [...['resource' => 'product', 'actions' => ['read']], ...$input])
        ->assertSessionHasErrors($field);
})->with([
    'resource already used' => [['resource' => 'driver'], 'resource'],
    'resource with uppercase' => [['resource' => 'Product'], 'resource'],
    'resource with space' => [['resource' => 'my product'], 'resource'],
    'no actions' => [['actions' => []], 'actions'],
    'invalid action' => [['actions' => ['Export']], 'actions.0'],
    'duplicate action' => [['actions' => ['read', 'read']], 'actions.0'],
]);

test('updating a resource renames it, adds new actions and removes unchecked ones', function () {
    $role = Role::create(['name' => 'admin-it']);
    $permissions = createResource('product', ['create', 'read', 'delete']);
    $role->permissions()->attach([$permissions['read']->id, $permissions['delete']->id]);

    $this->put('/permission-resources/product', ['resource' => 'products', 'actions' => ['create', 'read', 'export']])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/permissions');

    expect(Permission::where('resource', 'product')->exists())->toBeFalse();
    expect(Permission::where('resource', 'products')->pluck('action')->sort()->values()->all())
        ->toBe(['create', 'export', 'read']);

    // Permission yang tetap ada mempertahankan id-nya, jadi centang role tidak hilang
    expect($permissions['read']->fresh()->resource)->toBe('products');
    expect($role->permissions()->pluck('permissions.id')->all())->toBe([$permissions['read']->id]);
    expect(DB::table('role_permissions')->where('permission_id', $permissions['delete']->id)->exists())->toBeFalse();
});

test('updating a resource may keep its name but not take another resource name', function () {
    createResource('product', ['read']);
    createResource('driver', ['read']);

    $this->put('/permission-resources/product', ['resource' => 'product', 'actions' => ['read', 'update']])
        ->assertSessionHasNoErrors();

    $this->put('/permission-resources/product', ['resource' => 'driver', 'actions' => ['read']])
        ->assertSessionHasErrors('resource');
});

test('deleting a resource removes its permissions and role permissions', function () {
    $role = Role::create(['name' => 'admin-it']);
    $permissions = createResource('product', ['create', 'read']);
    createResource('driver', ['read']);
    $role->permissions()->attach($permissions['read']->id);

    $this->delete('/permission-resources/product')->assertRedirect('/permissions');

    expect(Permission::where('resource', 'product')->exists())->toBeFalse();
    expect(Permission::where('resource', 'driver')->exists())->toBeTrue();
    expect($role->permissions()->count())->toBe(0);
});

test('unknown resources return 404', function () {
    $this->put('/permission-resources/unknown', ['resource' => 'unknown', 'actions' => ['read']])->assertNotFound();
    $this->delete('/permission-resources/unknown')->assertNotFound();
});
