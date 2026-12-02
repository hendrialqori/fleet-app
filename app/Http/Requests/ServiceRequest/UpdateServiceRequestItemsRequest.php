<?php

namespace App\Http\Requests\ServiceRequest;

use App\Models\ServiceRequest;

/**
 * Item "Tambahan setelah service": hanya pengaju, setelah di-approve dan sebelum selesai.
 * Selalu dikirim seluruh daftar (JSON); array kosong menghapus semua item.
 */
class UpdateServiceRequestItemsRequest extends ServiceRequestActionRequest
{
    protected function action(): string
    {
        return 'update_items';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'additional_items' => ['present', 'array', 'max:'.ServiceRequest::MAX_ADDITIONAL_ITEMS],
            'additional_items.*' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'additional_items.present' => 'Daftar item tambahan wajib dikirim.',
            'additional_items.array' => 'Daftar item tambahan tidak valid.',
            'additional_items.max' => 'Item tambahan maksimal '.ServiceRequest::MAX_ADDITIONAL_ITEMS.'.',
            'additional_items.*.required' => 'Item tambahan tidak boleh kosong.',
            'additional_items.*.string' => 'Item tambahan tidak valid.',
            'additional_items.*.max' => 'Item tambahan maksimal 255 karakter.',
        ];
    }

    /**
     * Daftar item untuk disimpan; kosong disimpan null.
     *
     * @return list<string>|null
     */
    public function items(): ?array
    {
        $items = array_values($this->validated('additional_items'));

        return $items === [] ? null : $items;
    }
}
