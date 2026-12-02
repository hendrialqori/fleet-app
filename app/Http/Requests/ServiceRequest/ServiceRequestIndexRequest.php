<?php

namespace App\Http\Requests\ServiceRequest;

use App\Models\Driver;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Daftar pengajuan service di PWA. ?scope=mine (bawaan) = pengajuan saya,
 * ?scope=approval = pengajuan driver lain yang menunggu approve (khusus supervisor driver).
 * Nilai scope yang tidak dikenal dianggap "mine".
 */
class ServiceRequestIndexRequest extends FormRequest
{
    public const SCOPE_MINE = 'mine';

    public const SCOPE_APPROVAL = 'approval';

    public function authorize(): Response
    {
        if ($this->scope() === self::SCOPE_APPROVAL && ! $this->driver()->isSupervisor()) {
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
        return $this->query('scope') === self::SCOPE_APPROVAL ? self::SCOPE_APPROVAL : self::SCOPE_MINE;
    }

    public function driver(): Driver
    {
        /** @var Driver */
        return $this->user('driver');
    }
}
