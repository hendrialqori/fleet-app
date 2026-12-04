<?php

namespace App\Http\Requests\ServiceRequest;

use App\Models\ServiceRequestPhoto;

/**
 * Hapus satu foto pengajuan; aturannya sama dengan upload foto jenis itu.
 */
class DeleteServiceRequestPhotoRequest extends ServiceRequestActionRequest
{
    protected function action(): string
    {
        return 'photo:'.$this->photo()->type;
    }

    public function photo(): ServiceRequestPhoto
    {
        /** @var ServiceRequestPhoto */
        return $this->route('photo');
    }
}
