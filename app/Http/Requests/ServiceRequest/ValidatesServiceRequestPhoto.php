<?php

namespace App\Http\Requests\ServiceRequest;

use App\Models\ServiceRequestPhoto;

/**
 * Aturan & pesan satu file foto pengajuan service (dokumentasi maupun bukti service).
 */
trait ValidatesServiceRequestPhoto
{
    /**
     * @return list<string>
     */
    protected function photoFileRules(): array
    {
        return ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.ServiceRequestPhoto::MAX_KB];
    }

    /**
     * @return array<string, string>
     */
    protected function photoFileMessages(string $attribute): array
    {
        return [
            "{$attribute}.image" => 'Foto harus berupa gambar.',
            "{$attribute}.mimes" => 'Foto harus berformat JPG, PNG, atau WEBP.',
            "{$attribute}.max" => 'Ukuran foto maksimal 5 MB.',
            "{$attribute}.uploaded" => 'Foto gagal diupload. Coba lagi.',
        ];
    }

    protected function photoLimitMessage(string $type): string
    {
        return 'Maksimal '.ServiceRequestPhoto::MAX_PER_TYPE.' '.strtolower(ServiceRequestPhoto::TYPES[$type]).'.';
    }
}
