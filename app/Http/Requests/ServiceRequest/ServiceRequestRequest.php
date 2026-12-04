<?php

namespace App\Http\Requests\ServiceRequest;

use App\Models\Driver;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestPhoto;
use App\Models\Vehicle;
use App\Support\PlateNumber;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Buat (POST) dan ubah (PUT) pengajuan service dari aplikasi PWA. Ubah hanya oleh pengaju
 * selama belum di-approve, dan mengganti seluruh isi form (field opsional yang tidak dikirim dikosongkan).
 * POST boleh multipart dengan documentation_photos[] (foto dokumentasi awal); PUT tidak mengubah foto,
 * foto diubah lewat endpoint /photos.
 */
class ServiceRequestRequest extends FormRequest
{
    use ValidatesServiceRequestPhoto;

    public function authorize(): Response
    {
        $serviceRequest = $this->route('serviceRequest');

        if (! $serviceRequest instanceof ServiceRequest) {
            return Response::allow();
        }

        $denial = $serviceRequest->denialFor('update', $this->driver());

        return $denial ? Response::deny($denial) : Response::allow();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'plate_number' => ['required', 'string', 'regex:'.PlateNumber::PATTERN, Rule::exists('vehicles', 'plate_number')],
            'service_date' => ['required', 'date_format:Y-m-d'],
            // Jam saja (HH:MM), digabung dengan service_date menjadi departed_at
            'departure_time' => ['nullable', 'date_format:H:i'],
            'workshop_name' => ['nullable', 'string', 'max:255'],
            'complaint' => ['required', 'string', 'max:2000'],
            'service_types' => ['nullable', 'array'],
            'service_types.*' => ['distinct', Rule::in(array_keys(ServiceRequest::SERVICE_TYPES))],
            ...($this->isCreating() ? [
                'documentation_photos' => ['nullable', 'array', 'max:'.ServiceRequestPhoto::MAX_PER_TYPE],
                'documentation_photos.*' => ['required', ...$this->photoFileRules()],
            ] : []),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'plate_number.required' => 'Kendaraan wajib dipilih.',
            'plate_number.regex' => 'Format no polisi tidak valid. Contoh: KB 8082 CG.',
            'plate_number.exists' => 'No polisi tidak terdaftar sebagai kendaraan.',
            'service_date.required' => 'Tanggal wajib diisi.',
            'service_date.date_format' => 'Format tanggal tidak valid.',
            'departure_time.date_format' => 'Format jam pergi tidak valid.',
            'workshop_name.max' => 'Nama bengkel maksimal 255 karakter.',
            'complaint.required' => 'Keluhan kendaraan wajib diisi.',
            'complaint.max' => 'Keluhan maksimal 2000 karakter.',
            'service_types.array' => 'Jenis service tidak valid.',
            'service_types.*.distinct' => 'Jenis service tidak boleh dobel.',
            'service_types.*.in' => 'Jenis service tidak valid.',
            'documentation_photos.array' => 'Foto dokumentasi tidak valid.',
            'documentation_photos.max' => $this->photoLimitMessage(ServiceRequestPhoto::TYPE_DOCUMENTATION),
            'documentation_photos.*.required' => 'Foto dokumentasi tidak valid.',
            ...$this->photoFileMessages('documentation_photos.*'),
        ];
    }

    /**
     * Foto dokumentasi yang dikirim saat membuat pengajuan (kosong untuk PUT).
     *
     * @return list<UploadedFile>
     */
    public function documentationPhotos(): array
    {
        return $this->isCreating() ? array_values($this->validated('documentation_photos') ?? []) : [];
    }

    private function isCreating(): bool
    {
        return ! $this->route('serviceRequest') instanceof ServiceRequest;
    }

    /**
     * Data siap simpan untuk kolom service_requests (tanpa driver_id).
     *
     * @return array<string, mixed>
     */
    public function serviceRequestData(): array
    {
        $plateNumber = $this->validated('plate_number');
        $date = $this->validated('service_date');
        $time = $this->validated('departure_time');

        return [
            'vehicle_id' => Vehicle::where('plate_number', $plateNumber)->value('id'),
            'plate_number' => $plateNumber,
            'service_date' => $date,
            'departed_at' => $time ? Carbon::parse("{$date} {$time}") : null,
            'workshop_name' => $this->validated('workshop_name'),
            'complaint' => $this->validated('complaint'),
            'service_types' => ServiceRequest::orderServiceTypes($this->validated('service_types')),
        ];
    }

    private function driver(): Driver
    {
        /** @var Driver */
        return $this->user('driver');
    }

    /**
     * No polisi dibakukan seperti di form kendaraan, contoh "kb8082cg" -> "KB 8082 CG".
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('plate_number'))) {
            $this->merge(['plate_number' => PlateNumber::normalize($this->input('plate_number'))]);
        }
    }
}
