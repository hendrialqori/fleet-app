<?php

namespace App\Http\Controllers\ServiceRequest;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRequest\AdminApproveServiceRequestRequest;
use App\Http\Requests\ServiceRequest\AdminServiceRequestIndexRequest;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Laporan pengajuan service kendaraan di admin app: daftar (filter & pagination di server), approve, dan hapus.
 * Pengajuan dibuat, diubah, dan diselesaikan driver dari PWA (Api\DriverServiceRequestController).
 */
class ServiceRequestController extends Controller
{
    private const PER_PAGE = 15;

    public function index(AdminServiceRequestIndexRequest $request): Response|RedirectResponse
    {
        $filters = $request->filters();

        // Filter tanggal; jumlah per tab dihitung dari sini agar badge tab mengikuti filter
        $filtered = fn (): Builder => ServiceRequest::query()->serviceDateBetween($filters['from'], $filters['to']);

        $requests = $filtered()
            ->withStatus($filters['tab'] === 'all' ? null : $filters['tab'])
            ->with(['vehicle:id,brand_model', 'driver:id,fullname'])
            ->orderByDesc('service_date')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        // Halaman di luar jangkauan -> halaman terakhir
        if ($requests->isEmpty() && $requests->currentPage() > 1 && $requests->total() > 0) {
            return to_route('service-requests.index', [...$request->query(), 'page' => $requests->lastPage()]);
        }

        return Inertia::render('service-request', [
            'requests' => [
                'data' => collect($requests->items())->map(fn (ServiceRequest $item) => [
                    'id' => $item->id,
                    'status' => $item->status(),
                    'plate_number' => $item->plate_number,
                    'brand_model' => $item->vehicle?->brand_model,
                    'driver_name' => $item->driver?->fullname,
                    'service_date' => $item->service_date->toDateString(),
                    'departed_at' => $item->departed_at?->toIso8601String(),
                    'returned_at' => $item->returned_at?->toIso8601String(),
                    'workshop_name' => $item->workshop_name,
                    'complaint' => $item->complaint,
                    'service_types' => $item->serviceTypeLabels(),
                    'additional_items' => $item->additional_items ?? [],
                    'approved_at' => $item->approved_at?->toIso8601String(),
                    'approver_name' => $item->approver_name,
                    'completed_at' => $item->completed_at?->toIso8601String(),
                    'created_at' => $item->created_at->toIso8601String(),
                ]),
                'current_page' => $requests->currentPage(),
                'last_page' => $requests->lastPage(),
                'per_page' => $requests->perPage(),
                'total' => $requests->total(),
                'from' => $requests->firstItem(),
                'to' => $requests->lastItem(),
            ],
            'counts' => [
                'all' => $filtered()->count(),
                ServiceRequest::STATUS_PENDING => $filtered()->withStatus(ServiceRequest::STATUS_PENDING)->count(),
                ServiceRequest::STATUS_APPROVED => $filtered()->withStatus(ServiceRequest::STATUS_APPROVED)->count(),
                ServiceRequest::STATUS_COMPLETED => $filtered()->withStatus(ServiceRequest::STATUS_COMPLETED)->count(),
            ],
            'filters' => $filters,
        ]);
    }

    /**
     * Approve oleh user admin; kembali ke halaman sebelumnya agar halaman & filter tetap sama.
     */
    public function approve(AdminApproveServiceRequestRequest $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $serviceRequest->approve($user);

        return back();
    }

    /**
     * Hapus pengajuan (status apa pun); kembali ke halaman sebelumnya agar halaman & filter tetap sama.
     */
    public function destroy(ServiceRequest $serviceRequest): RedirectResponse
    {
        $serviceRequest->delete();

        return back();
    }
}
