<?php

namespace App\Http\Requests\ServiceRequest;

/**
 * Approve pengajuan dari PWA: hanya supervisor driver, bukan pengajuannya sendiri, selama belum di-approve.
 */
class ApproveServiceRequestRequest extends ServiceRequestActionRequest
{
    protected function action(): string
    {
        return 'approve';
    }
}
