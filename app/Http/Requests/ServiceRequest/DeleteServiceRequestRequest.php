<?php

namespace App\Http\Requests\ServiceRequest;

/**
 * Hapus pengajuan: hanya pengaju, selama belum di-approve.
 */
class DeleteServiceRequestRequest extends ServiceRequestActionRequest
{
    protected function action(): string
    {
        return 'delete';
    }
}
