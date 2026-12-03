<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRequest\ApproveServiceRequestRequest;
use App\Http\Requests\ServiceRequest\CompleteServiceRequestRequest;
use App\Http\Requests\ServiceRequest\DeleteServiceRequestRequest;
use App\Http\Requests\ServiceRequest\DownloadServiceRequestPdfRequest;
use App\Http\Requests\ServiceRequest\ServiceRequestIndexRequest;
use App\Http\Requests\ServiceRequest\ServiceRequestRequest;
use App\Models\Driver;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\Driver\ServiceRequestApprovedForDriver;
use App\Notifications\Driver\ServiceRequestSubmitted;
use App\Notifications\ServiceRequestApproved;
use App\Notifications\ServiceRequestCreated;
use App\Support\ServiceRequestPdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Notification;

/**
 * Pengajuan service kendaraan untuk aplikasi PWA driver: daftar, detail, ajukan, ubah/hapus
 * (selama belum di-approve), approve (supervisor driver), dan selesaikan.
 */
class DriverServiceRequestController extends Controller
{
    private const PER_PAGE = 20;

    /**
     * Relasi yang dibutuhkan serviceRequestData().
     *
     * @var list<string>
     */
    private const RELATIONS = ['vehicle:id,plate_number,brand_model', 'driver:id,fullname'];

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
     * Pengajuan saya (terbaru dulu), atau untuk supervisor ?scope=approval:
     * pengajuan driver lain yang belum di-approve (terlama dulu).
     */
    public function index(ServiceRequestIndexRequest $request): JsonResponse
    {
        $driver = $request->driver();

        $query = ServiceRequest::query()->with(self::RELATIONS);

        if ($request->scope() === ServiceRequestIndexRequest::SCOPE_APPROVAL) {
            $query->pending()->where('driver_id', '!=', $driver->id)->orderBy('created_at')->orderBy('id');
        } else {
            $query->ownedBy($driver)->orderByDesc('service_date')->orderByDesc('id');
        }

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

        $item = ServiceRequest::query()->with(self::RELATIONS)->visibleTo($driver)->findOrFail($serviceRequest);

        return response()->json(['service_request' => $this->serviceRequestData($item)]);
    }

    public function store(ServiceRequestRequest $request): JsonResponse
    {
        /** @var Driver $driver */
        $driver = $request->user('driver');

        $item = ServiceRequest::create([...$request->serviceRequestData(), 'driver_id' => $driver->id]);

        // Beri tahu admin (lonceng + notifikasi browser, lewat queue) bahwa ada pengajuan yang menunggu approve
        Notification::send(User::allowedTo('service-requests:read')->get(), new ServiceRequestCreated($item));
        // ... dan supervisor driver di PWA (kecuali pengajunya sendiri)
        Notification::send(Driver::activeSupervisors()->whereKeyNot($driver->id)->get(), new ServiceRequestSubmitted($item));

        return response()->json(['service_request' => $this->serviceRequestData($item->load(self::RELATIONS))], 201);
    }

    public function update(ServiceRequestRequest $request, ServiceRequest $serviceRequest): JsonResponse
    {
        $serviceRequest->update($request->serviceRequestData());

        return response()->json(['service_request' => $this->serviceRequestData($serviceRequest->load(self::RELATIONS))]);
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

        return response()->json(['service_request' => $this->serviceRequestData($serviceRequest->load(self::RELATIONS))]);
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

        return response()->json(['service_request' => $this->serviceRequestData($serviceRequest->load(self::RELATIONS))]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serviceRequestData(ServiceRequest $item): array
    {
        return [
            'id' => $item->id,
            // pending | approved | completed
            'status' => $item->status(),
            'plate_number' => $item->plate_number,
            'vehicle' => $item->vehicle ? [
                'id' => $item->vehicle->id,
                'plate_number' => $item->vehicle->plate_number,
                'brand_model' => $item->vehicle->brand_model,
            ] : null,
            'driver' => $item->driver ? ['id' => $item->driver->id, 'fullname' => $item->driver->fullname] : null,
            'service_date' => $item->service_date->toDateString(),
            'departed_at' => $item->departed_at?->toIso8601String(),
            'returned_at' => $item->returned_at?->toIso8601String(),
            'workshop_name' => $item->workshop_name,
            'complaint' => $item->complaint,
            'service_types' => array_map(
                fn (string $type) => ['value' => $type, 'label' => ServiceRequest::SERVICE_TYPES[$type] ?? $type],
                $item->service_types ?? [],
            ),
            'approved_at' => $item->approved_at?->toIso8601String(),
            'approver_name' => $item->approver_name,
            // Asal approval: "supervisor" (driver di PWA) atau "admin" (user di admin app); null jika belum
            'approver_role' => $item->approver_role,
            'completed_at' => $item->completed_at?->toIso8601String(),
            'created_at' => $item->created_at->toIso8601String(),
            'updated_at' => $item->updated_at->toIso8601String(),
        ];
    }
}
