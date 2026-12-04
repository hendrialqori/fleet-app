<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRequest\ApproveServiceRequestRequest;
use App\Http\Requests\ServiceRequest\CompleteServiceRequestRequest;
use App\Http\Requests\ServiceRequest\DeleteServiceRequestPhotoRequest;
use App\Http\Requests\ServiceRequest\DeleteServiceRequestRequest;
use App\Http\Requests\ServiceRequest\DownloadServiceRequestPdfRequest;
use App\Http\Requests\ServiceRequest\RejectServiceRequestRequest;
use App\Http\Requests\ServiceRequest\ServiceRequestIndexRequest;
use App\Http\Requests\ServiceRequest\ServiceRequestRequest;
use App\Http\Requests\ServiceRequest\StoreServiceRequestPhotoRequest;
use App\Models\Driver;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestPhoto;
use App\Models\User;
use App\Notifications\Driver\ServiceRequestApprovedForDriver;
use App\Notifications\Driver\ServiceRequestRejectedForDriver;
use App\Notifications\Driver\ServiceRequestSubmitted;
use App\Notifications\ServiceRequestApproved;
use App\Notifications\ServiceRequestCreated;
use App\Notifications\ServiceRequestRejected;
use App\Support\ServiceRequestPdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Pengajuan service kendaraan untuk aplikasi PWA driver: daftar, detail, ajukan, ubah/hapus
 * (selama belum di-approve), approve & tolak (supervisor driver), selesaikan, serta tambah/hapus foto
 * dokumentasi & bukti service.
 */
class DriverServiceRequestController extends Controller
{
    private const PER_PAGE = 20;

    /**
     * Relasi yang dibutuhkan serviceRequestData() di daftar (foto hanya dihitung).
     *
     * @var list<string>
     */
    private const RELATIONS = ['vehicle:id,plate_number,brand_model', 'driver:id,fullname,position'];

    /**
     * Relasi untuk respons satu pengajuan (detail & hasil aksi), termasuk fotonya.
     *
     * @var list<string>
     */
    private const DETAIL_RELATIONS = [...self::RELATIONS, 'photos'];

    /**
     * Pilihan jenis service untuk checkbox form, urut seperti ServiceRequest::SERVICE_TYPES.
     */
    public function serviceTypes(): JsonResponse
    {
        return response()->json(collect(ServiceRequest::SERVICE_TYPES)
            ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
            ->values());
    }

    /**
     * Pengajuan saya (terbaru dulu), atau untuk supervisor ?scope=approval: pengajuan driver biasa yang
     * belum diputuskan (terlama dulu), ?scope=approval-history: pengajuan driver biasa yang sudah
     * diputuskan oleh siapa pun (keputusan terbaru dulu). Pengajuan supervisor driver tidak ikut:
     * hanya admin yang memutuskannya.
     */
    public function index(ServiceRequestIndexRequest $request): JsonResponse
    {
        $driver = $request->driver();

        $query = ServiceRequest::query()->with(self::RELATIONS)->withCount([
            'photos as documentation_photos_count' => fn ($photos) => $photos->where('type', ServiceRequestPhoto::TYPE_DOCUMENTATION),
            'photos as proof_photos_count' => fn ($photos) => $photos->where('type', ServiceRequestPhoto::TYPE_PROOF),
        ]);

        match ($request->scope()) {
            ServiceRequestIndexRequest::SCOPE_APPROVAL => $query->pending()->forSupervisorApproval()->orderBy('created_at')->orderBy('id'),
            ServiceRequestIndexRequest::SCOPE_APPROVAL_HISTORY => $query->decided()->forSupervisorApproval()->latestDecision(),
            default => $query->ownedBy($driver)->orderByDesc('service_date')->orderByDesc('id'),
        };

        $page = $query->paginate(self::PER_PAGE)->withQueryString();

        return response()->json([
            'data' => $page->getCollection()->map(fn (ServiceRequest $item) => $this->serviceRequestData($item))->all(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
        ]);
    }

    /**
     * Detail pengajuan: milik sendiri, atau milik siapa saja untuk supervisor (selain itu 404).
     */
    public function show(Request $request, int $serviceRequest): JsonResponse
    {
        /** @var Driver $driver */
        $driver = $request->user('driver');

        $item = ServiceRequest::query()->with(self::DETAIL_RELATIONS)->visibleTo($driver)->findOrFail($serviceRequest);

        return response()->json(['service_request' => $this->serviceRequestData($item)]);
    }

    /**
     * Ajukan service, sekaligus foto dokumentasi awal (multipart documentation_photos[]) agar
     * supervisor yang dinotifikasi langsung melihat fotonya.
     */
    public function store(ServiceRequestRequest $request): JsonResponse
    {
        /** @var Driver $driver */
        $driver = $request->user('driver');

        $item = DB::transaction(function () use ($request, $driver) {
            $item = ServiceRequest::create([...$request->serviceRequestData(), 'driver_id' => $driver->id]);

            foreach ($request->documentationPhotos() as $photo) {
                $item->addPhoto(ServiceRequestPhoto::TYPE_DOCUMENTATION, $photo);
            }

            return $item;
        });

        // Beri tahu admin (lonceng + notifikasi browser, lewat queue) bahwa ada pengajuan yang menunggu approve
        Notification::send(User::allowedTo('service-requests:read')->get(), new ServiceRequestCreated($item));
        // ... dan supervisor driver di PWA, kecuali pengajuan supervisor (hanya admin yang memutuskannya)
        if (! $driver->isSupervisor()) {
            Notification::send(Driver::activeSupervisors()->get(), new ServiceRequestSubmitted($item));
        }

        return response()->json(['service_request' => $this->serviceRequestData($item->load(self::DETAIL_RELATIONS))], 201);
    }

    public function update(ServiceRequestRequest $request, ServiceRequest $serviceRequest): JsonResponse
    {
        $serviceRequest->update($request->serviceRequestData());

        return response()->json(['service_request' => $this->serviceRequestData($serviceRequest->load(self::DETAIL_RELATIONS))]);
    }

    public function destroy(DeleteServiceRequestRequest $request, ServiceRequest $serviceRequest): JsonResponse
    {
        $serviceRequest->delete();

        return response()->json(null, 204);
    }

    public function approve(ApproveServiceRequestRequest $request, ServiceRequest $serviceRequest): JsonResponse
    {
        $serviceRequest->approve($request->driver());

        Notification::send(User::allowedTo('service-requests:read')->get(), new ServiceRequestApproved($serviceRequest));
        // Pengaju di PWA tahu pengajuannya disetujui (pengajunya bisa sudah dihapus)
        $serviceRequest->driver?->notify(new ServiceRequestApprovedForDriver($serviceRequest));

        return response()->json(['service_request' => $this->serviceRequestData($serviceRequest->load(self::DETAIL_RELATIONS))]);
    }

    /**
     * Tolak pengajuan (final) dengan alasan; hanya supervisor driver.
     */
    public function reject(RejectServiceRequestRequest $request, ServiceRequest $serviceRequest): JsonResponse
    {
        $serviceRequest->reject($request->driver(), $request->reason());

        Notification::send(User::allowedTo('service-requests:read')->get(), new ServiceRequestRejected($serviceRequest));
        // Pengaju di PWA tahu pengajuannya ditolak beserta alasannya (pengajunya bisa sudah dihapus)
        $serviceRequest->driver?->notify(new ServiceRequestRejectedForDriver($serviceRequest));

        return response()->json(['service_request' => $this->serviceRequestData($serviceRequest->load(self::DETAIL_RELATIONS))]);
    }

    /**
     * Unduh PDF formulir pengajuan yang sudah selesai (application/pdf, attachment).
     */
    public function pdf(DownloadServiceRequestPdfRequest $request, ServiceRequest $serviceRequest): Response
    {
        return ServiceRequestPdf::make($serviceRequest)->download(ServiceRequestPdf::fileName($serviceRequest));
    }

    /**
     * Isi jam pulang dan selesaikan pengajuan.
     */
    public function complete(CompleteServiceRequestRequest $request, ServiceRequest $serviceRequest): JsonResponse
    {
        $serviceRequest->complete($request->returnedAt());

        return response()->json(['service_request' => $this->serviceRequestData($serviceRequest->load(self::DETAIL_RELATIONS))]);
    }

    /**
     * Upload satu foto dokumentasi atau bukti service (disimpan sebagai WebP terkompres).
     */
    public function storePhoto(StoreServiceRequestPhotoRequest $request, ServiceRequest $serviceRequest): JsonResponse
    {
        $photo = DB::transaction(function () use ($request, $serviceRequest) {
            // Kunci baris pengajuan agar dua upload bersamaan tidak melewati batas foto
            ServiceRequest::whereKey($serviceRequest->id)->lockForUpdate()->first();
            $request->ensureBelowLimit();

            return $serviceRequest->addPhoto($request->photoType(), $request->photo());
        });

        return response()->json(['photo' => ['type' => $photo->type, ...$photo->toData()]], 201);
    }

    /**
     * Hapus satu foto (filenya ikut terhapus).
     */
    public function destroyPhoto(DeleteServiceRequestPhotoRequest $request, ServiceRequest $serviceRequest, ServiceRequestPhoto $photo): JsonResponse
    {
        $photo->delete();

        return response()->json(null, 204);
    }

    /**
     * Data satu pengajuan. `photos` (dikelompokkan per jenis) hanya ada jika relasinya dimuat (detail &
     * hasil aksi); daftar hanya membawa `photo_counts`.
     *
     * @return array<string, mixed>
     */
    private function serviceRequestData(ServiceRequest $item): array
    {
        $loaded = $item->relationLoaded('photos');

        return [
            ...$this->baseData($item),
            'photo_counts' => [
                ServiceRequestPhoto::TYPE_DOCUMENTATION => $loaded
                    ? $item->photos->where('type', ServiceRequestPhoto::TYPE_DOCUMENTATION)->count()
                    : (int) $item->documentation_photos_count,
                ServiceRequestPhoto::TYPE_PROOF => $loaded
                    ? $item->photos->where('type', ServiceRequestPhoto::TYPE_PROOF)->count()
                    : (int) $item->proof_photos_count,
            ],
            ...($loaded ? ['photos' => $item->photosByType()] : []),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function baseData(ServiceRequest $item): array
    {
        return [
            'id' => $item->id,
            // pending | approved | completed | rejected
            'status' => $item->status(),
            'plate_number' => $item->plate_number,
            'vehicle' => $item->vehicle ? [
                'id' => $item->vehicle->id,
                'plate_number' => $item->vehicle->plate_number,
                'brand_model' => $item->vehicle->brand_model,
            ] : null,
            // position: pengajuan "supervisor-driver" hanya diputuskan admin (PWA menyembunyikan Approve & Tolak)
            'driver' => $item->driver ? ['id' => $item->driver->id, 'fullname' => $item->driver->fullname, 'position' => $item->driver->position] : null,
            'service_date' => $item->service_date->toDateString(),
            'departed_at' => $item->departed_at?->toIso8601String(),
            'returned_at' => $item->returned_at?->toIso8601String(),
            'workshop_name' => $item->workshop_name,
            'complaint' => $item->complaint,
            'service_types' => array_map(
                fn (string $type) => ['value' => $type, 'label' => ServiceRequest::serviceTypeLabel($type)],
                $item->service_types ?? [],
            ),
            'approved_at' => $item->approved_at?->toIso8601String(),
            'approver_name' => $item->approver_name,
            // Asal approval: "supervisor" (driver di PWA) atau "admin" (user di admin app); null jika belum
            'approver_role' => $item->approver_role,
            'rejected_at' => $item->rejected_at?->toIso8601String(),
            'rejection_reason' => $item->rejection_reason,
            'rejector_name' => $item->rejector_name,
            // "supervisor" | "admin"; null jika tidak ditolak
            'rejector_role' => $item->rejector_role,
            'completed_at' => $item->completed_at?->toIso8601String(),
            'created_at' => $item->created_at->toIso8601String(),
            'updated_at' => $item->updated_at->toIso8601String(),
        ];
    }
}
