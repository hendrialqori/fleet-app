<?php

namespace App\Http\Requests\ServiceRequest;

use App\Models\ServiceRequestPhoto;
use Illuminate\Auth\Access\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Upload satu foto ke pengajuan (multipart: type + photo). Dokumentasi selama belum di-approve,
 * bukti service setelah di-approve dan sebelum selesai; hanya pengaju. Maks MAX_PER_TYPE per jenis.
 */
class StoreServiceRequestPhotoRequest extends ServiceRequestActionRequest
{
    use ValidatesServiceRequestPhoto;

    protected function action(): string
    {
        return 'photo:'.$this->photoType();
    }

    public function authorize(): Response
    {
        // Jenis tidak dikenal ditolak validasi (422), bukan di sini
        return array_key_exists((string) $this->input('type'), ServiceRequestPhoto::TYPES)
            ? parent::authorize()
            : Response::allow();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(ServiceRequestPhoto::TYPES))],
            'photo' => ['required', ...$this->photoFileRules()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Jenis foto wajib diisi.',
            'type.in' => 'Jenis foto tidak valid.',
            'photo.required' => 'Foto wajib dipilih.',
            ...$this->photoFileMessages('photo'),
        ];
    }

    public function photoType(): string
    {
        return (string) $this->input('type');
    }

    public function photo(): UploadedFile
    {
        /** @var UploadedFile */
        return $this->file('photo');
    }

    /**
     * 422 jika jenis foto ini sudah penuh. Dipanggil controller di dalam transaksi yang mengunci baris
     * pengajuan, agar dua upload bersamaan tidak melewati batas.
     */
    public function ensureBelowLimit(): void
    {
        $count = $this->serviceRequest()->photos()->where('type', $this->photoType())->count();

        if ($count >= ServiceRequestPhoto::MAX_PER_TYPE) {
            throw ValidationException::withMessages(['photo' => $this->photoLimitMessage($this->photoType())]);
        }
    }
}
