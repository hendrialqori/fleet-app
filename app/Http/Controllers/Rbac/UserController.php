<?php

namespace App\Http\Controllers\Rbac;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rbac\UserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Daftar user beserta role-nya.
     */
    public function index(): Response
    {
        $users = User::with('roles:id')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'email_verified_at', 'created_at'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
                'role_ids' => $user->roles->pluck('id'),
            ]);

        return Inertia::render('users', [
            'users' => $users,
            'roles' => Role::orderBy('id')->get(['id', 'name', 'description']),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $user = User::create($request->safe()->only(['name', 'email', 'password']));
            $user->roles()->sync($request->validated('role_ids'));
        });

        return to_route('users.index');
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        DB::transaction(function () use ($request, $user) {
            $user->fill($request->safe()->only(['name', 'email']));

            // Password hanya diganti jika diisi; cast "hashed" di model meng-hash otomatis
            if ($request->filled('password')) {
                $user->password = $request->validated('password');
            }

            $user->save();
            $user->roles()->sync($request->validated('role_ids'));
        });

        return to_route('users.index');
    }

    /**
     * Baris user_roles ikut terhapus lewat foreign key cascade.
     */
    public function destroy(User $user): RedirectResponse
    {
        $user->delete();

        return to_route('users.index');
    }
}
