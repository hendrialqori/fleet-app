<?php

namespace App\Http\Requests\FindingReport;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class FindingReportRequest extends FormRequest
{
    /**
     * Ukuran maksimal file PDF dalam kilobyte (10 MB).
     */
    public const MAX_FILE_KB = 10240;

    /**
     * File PDF laporan temuan yang sudah jadi (dibuat & dikompres di browser).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:pdf', 'max:'.self::MAX_FILE_KB],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'File PDF laporan wajib diunggah.',
            'file.file' => 'File laporan gagal diunggah.',
            'file.mimes' => 'File laporan harus berformat PDF.',
            'file.max' => 'Ukuran file laporan maksimal 10 MB.',
        ];
    }
}
