<?php

namespace App\Http\Controllers\Rbac;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rbac\UserIndexRequest;
use App\Http\Requests\Rbac\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\ActiveCounts;
use App\Support\Pagination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    private const PER_PAGE = 15;

    /**
     * Daftar user beserta role-nya, dengan filter status, pencarian, role, dan pagination di server.
     */
    public function index(UserIndexRequest $request): Response|RedirectResponse
    {
        $filters = $request->filters();

        // Pencarian & role; jumlah per tab dihitung dari sini agar badge tab mengikuti filter
        $filtered = fn (): Builder => User::query()
            ->search($filters['q'])
            ->when($filters['role'] !== UserIndexRequest::ALL_ROLES, fn (Builder $query) => $query
                ->whereHas('roles', fn (Builder $roles) => $roles->where('name', $filters['role'])));

        $users = $filtered()
            ->when($filters['tab'] !== 'all', fn (Builder $query) => $query->verified($filters['tab'] === 'active'))
            ->with('roles:id')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(self::PER_PAGE, ['id', 'name', 'email', 'email_verified_at', 'created_at'])
            ->withQueryString();

        if (Pagination::isOutOfRange($users)) {
            return to_route('users.index', [...$request->query(), 'page' => $users->lastPage()]);
        }

        return Inertia::render('users', [
            'users' => Pagination::props($users, fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
                'role_ids' => $user->roles->pluck('id'),
            ]),
            // Closure: tidak dihitung saat reload sebagian (filter, polling lonceng) yang tidak memintanya
            'counts' => fn () => ActiveCounts::of($filtered(), 'email_verified_at'),
            'filters' => $filters,
            'roles' => fn () => Role::orderBy('id')->get(['id', 'name', 'description']),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $user = User::create($request->safe()->only(['name', 'email', 'password']));
            $user->roles()->sync($request->validated('role_ids'));
        });

        return back(fallback: route('users.index'));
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

        return back(fallback: route('users.index'));
    }

    /**
     * Baris user_roles ikut terhapus lewat foreign key cascade.
     */
    public function destroy(User $user): RedirectResponse
    {
        $user->delete();

        return back(fallback: route('users.index'));
    }
}
