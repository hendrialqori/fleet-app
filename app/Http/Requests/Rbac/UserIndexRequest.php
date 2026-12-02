<?php

namespace App\Http\Requests\Rbac;

use App\Http\Requests\Concerns\ReadsListFilters;
use App\Models\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Daftar user (Hak Akses > User): filter & pagination di server.
 */
class UserIndexRequest extends FormRequest
{
    use ReadsListFilters;

    /**
     * Tab status akun; "all" = semua.
     *
     * @var list<string>
     */
    public const TABS = ['all', 'active', 'inactive'];

    /**
     * Nilai filter role saat tidak memfilter role apa pun.
     */
    public const ALL_ROLES = 'all';

    /**
     * Filter dari query string tidak divalidasi ketat; nilai yang tidak dikenal diabaikan di filters().
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * Filter yang sudah dibersihkan dari ?tab=&q=&role= (role = nama role; yang tidak ada dianggap semua role).
     *
     * @return array{tab: string, q: string, role: string}
     */
    public function filters(): array
    {
        $role = $this->query('role');

        return [
            'tab' => $this->choiceParam('tab', self::TABS, 'all'),
            'q' => $this->searchParam(),
            'role' => is_string($role) && Role::where('name', $role)->exists() ? $role : self::ALL_ROLES,
        ];
    }
}
