<?php

namespace App\Http\Requests\ServiceRequest;

use App\Models\Driver;
use App\Models\ServiceRequest;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Aksi driver pada satu pengajuan service ({serviceRequest} di route). Boleh tidaknya diatur
 * ServiceRequest::denialFor(); jika ditolak, respons 403 berisi alasannya.
 * Dipakai langsung untuk hapus & approve (tanpa body), dan diturunkan untuk aksi yang punya input.
 */
abstract class ServiceRequestActionRequest extends FormRequest
{
    /**
     * @return 'update'|'delete'|'approve'|'reject'|'complete'|'download'|'photo:documentation'|'photo:proof'
     */
    abstract protected function action(): string;

    public function authorize(): Response
    {
        $denial = $this->serviceRequest()->denialFor($this->action(), $this->driver());

        return $denial ? Response::deny($denial) : Response::allow();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    public function serviceRequest(): ServiceRequest
    {
        /** @var ServiceRequest */
        return $this->route('serviceRequest');
    }

    public function driver(): Driver
    {
        /** @var Driver */
        return $this->user('driver');
    }
}
