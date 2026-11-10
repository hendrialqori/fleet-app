<?php

namespace App\Http\Controllers\Rbac;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rbac\PermissionResourceRequest;
use App\Models\Permission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Resource adalah kumpulan baris permissions dengan nilai `resource` yang sama.
 * Menghapus baris permissions ikut menghapus role_permissions-nya lewat foreign key cascade.
 */
class PermissionResourceController extends Controller
{
    public function store(PermissionResourceRequest $request): RedirectResponse
    {
        $resource = $request->validated('resource');

        DB::transaction(function () use ($request, $resource) {
            foreach ($request->validated('actions') as $action) {
                Permission::create(['resource' => $resource, 'action' => $action]);
            }
        });

        return to_route('permissions.index');
    }

    /**
     * Ganti nama resource, tambah action baru, dan hapus action yang dilepas.
     */
    public function update(PermissionResourceRequest $request, string $resource): RedirectResponse
    {
        abort_unless(Permission::where('resource', $resource)->exists(), 404);

        $newName = $request->validated('resource');
        $actions = $request->validated('actions');

        DB::transaction(function () use ($resource, $newName, $actions) {
            Permission::where('resource', $resource)->whereNotIn('action', $actions)->delete();
            Permission::where('resource', $resource)->update(['resource' => $newName]);

            $existing = Permission::where('resource', $newName)->pluck('action')->all();

            foreach (array_diff($actions, $existing) as $action) {
                Permission::create(['resource' => $newName, 'action' => $action]);
            }
        });

        return to_route('permissions.index');
    }

    public function destroy(string $resource): RedirectResponse
    {
        $deleted = Permission::where('resource', $resource)->delete();

        abort_if($deleted === 0, 404);

        return to_route('permissions.index');
    }
}
