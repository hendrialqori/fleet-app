<?php

namespace App\Http\Requests\ServiceRequest;

use App\Models\Driver;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Daftar pengajuan service di PWA. ?scope=mine (bawaan) = pengajuan saya,
 * ?scope=approval = pengajuan driver biasa yang menunggu approve, ?scope=approval-history = pengajuan driver biasa
 * yang sudah diputuskan (di-approve/ditolak oleh siapa pun); dua scope terakhir khusus supervisor driver.
 * Pengajuan supervisor driver tidak ada di daftar approval karena hanya admin yang memutuskannya.
 * Nilai scope yang tidak dikenal dianggap "mine".
 */
class ServiceRequestIndexRequest extends FormRequest
{
    public const SCOPE_MINE = 'mine';

    public const SCOPE_APPROVAL = 'approval';

    public const SCOPE_APPROVAL_HISTORY = 'approval-history';

    public function authorize(): Response
    {
        if ($this->scope() !== self::SCOPE_MINE && ! $this->driver()->isSupervisor()) {
            return Response::deny('Hanya supervisor driver yang bisa melihat daftar approval.');
        }

        return Response::allow();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    public function scope(): string
    {
        $scope = $this->query('scope');

        return in_array($scope, [self::SCOPE_APPROVAL, self::SCOPE_APPROVAL_HISTORY], true) ? $scope : self::SCOPE_MINE;
    }

    public function driver(): Driver
    {
        /** @var Driver */
        return $this->user('driver');
    }
}
