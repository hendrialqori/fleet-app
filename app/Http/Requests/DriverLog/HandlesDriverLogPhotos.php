<?php

namespace App\Http\Requests\DriverLog;

use App\Models\DriverLog;
use Illuminate\Http\UploadedFile;

/**
 * Aturan, pesan, dan pengambilan 4 foto log aktivitas; sama untuk upload PWA dan form admin.
 */
trait HandlesDriverLogPhotos
{
    /**
     * Ukuran maksimal tiap foto dalam kilobyte (5 MB, foto kamera HP).
     */
    public const MAX_PHOTO_KB = 5120;

    /**
     * @return array<string, list<string>>
     */
    protected function photoRules(): array
    {
        return array_fill_keys(
            array_keys(DriverLog::PHOTO_FIELDS),
            ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_PHOTO_KB],
        );
    }

    /**
     * @return array<string, string>
     */
    protected function photoMessages(): array
    {
        $messages = [];

        foreach (array_keys(DriverLog::PHOTO_FIELDS) as $field) {
            $messages["{$field}.image"] = 'Foto harus berupa gambar.';
            $messages["{$field}.mimes"] = 'Foto harus berformat JPG, PNG, atau WEBP.';
            $messages["{$field}.max"] = 'Ukuran foto maksimal 5 MB.';
        }

        return $messages;
    }

    /**
     * Foto yang dikirim di request ini, key sesuai DriverLog::PHOTO_FIELDS.
     *
     * @return array<string, UploadedFile>
     */
    public function photos(): array
    {
        return collect(array_keys(DriverLog::PHOTO_FIELDS))
            ->filter(fn (string $field) => $this->hasFile($field))
            ->mapWithKeys(fn (string $field) => [$field => $this->file($field)])
            ->all();
    }
}
