<?php

namespace App\Http\Requests\ServiceRequest;

/**
 * Unduh PDF formulir pengajuan: pengaju atau supervisor driver, setelah pengajuan selesai.
 */
class DownloadServiceRequestPdfRequest extends ServiceRequestActionRequest
{
    protected function action(): string
    {
        return 'download';
    }
}
