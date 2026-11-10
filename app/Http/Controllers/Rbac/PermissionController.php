<?php

namespace App\Http\Controllers\Rbac;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PermissionController extends Controller
{
    /**
     * Halaman pengaturan role, resource (permissions) dan role_permissions.
     */
    public function index(): Response
    {
        return Inertia::render('permissions', [
            'roles' => Role::orderBy('id')->get(['id', 'name', 'description']),
            'permissions' => Permission::orderBy('id')->get(['id', 'resource', 'action']),
            'rolePermissions' => DB::table('role_permissions')->get(['role_id', 'permission_id']),
        ]);
    }
}
