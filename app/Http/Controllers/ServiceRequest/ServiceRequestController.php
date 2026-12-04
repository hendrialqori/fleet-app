<?php

namespace App\Http\Controllers\ServiceRequest;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRequest\AdminApproveServiceRequestRequest;
use App\Http\Requests\ServiceRequest\AdminRejectServiceRequestRequest;
use App\Http\Requests\ServiceRequest\AdminServiceRequestIndexRequest;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestPhoto;
use App\Models\User;
use App\Notifications\Driver\ServiceRequestApprovedForDriver;
use App\Notifications\Driver\ServiceRequestRejectedForDriver;
use App\Support\Pagination;
use App\Support\ServiceRequestPdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan pengajuan service kendaraan di admin app: daftar (filter & pagination di server), approve, tolak, dan hapus.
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
            ->with(['vehicle:id,brand_model', 'driver:id,fullname', 'photos:id,service_request_id,type,path,created_at'])
            ->orderByDesc('service_date')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        // Halaman di luar jangkauan -> halaman terakhir
        if (Pagination::isOutOfRange($requests)) {
            return to_route('service-requests.index', [...$request->query(), 'page' => $requests->lastPage()]);
        }

        return Inertia::render('service-request', [
            'requests' => Pagination::props($requests, fn (ServiceRequest $item) => [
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
                'approved_at' => $item->approved_at?->toIso8601String(),
                'approver_name' => $item->approver_name,
                'rejected_at' => $item->rejected_at?->toIso8601String(),
                'rejection_reason' => $item->rejection_reason,
                'rejector_name' => $item->rejector_name,
                'completed_at' => $item->completed_at?->toIso8601String(),
                'created_at' => $item->created_at->toIso8601String(),
                // { documentation: [...], proof: [...] } untuk galeri di dialog detail
                'photos' => $item->photosByType(),
            ]),
            // Closure: tidak dihitung saat reload sebagian (mis. polling lonceng) yang tidak memintanya
            'counts' => fn () => $this->counts($filtered()),
            'filters' => $filters,
        ]);
    }

    /**
     * Jumlah pengajuan per tab dalam satu query (bukan satu query per status).
     *
     * @param  Builder<ServiceRequest>  $query
     * @return array<string, int>
     */
    private function counts(Builder $query): array
    {
        // Kondisi sama dengan ServiceRequest::scopeWithStatus()
        $row = $query->toBase()
            ->selectRaw('count(*) as total')
            ->selectRaw('sum(case when approved_at is null and rejected_at is null then 1 else 0 end) as pending')
            ->selectRaw('sum(case when approved_at is not null and completed_at is null then 1 else 0 end) as approved')
            ->selectRaw('sum(case when completed_at is not null then 1 else 0 end) as completed')
            ->selectRaw('sum(case when rejected_at is not null then 1 else 0 end) as rejected')
            ->first();

        return [
            'all' => (int) $row->total,
            ServiceRequest::STATUS_PENDING => (int) $row->pending,
            ServiceRequest::STATUS_APPROVED => (int) $row->approved,
            ServiceRequest::STATUS_COMPLETED => (int) $row->completed,
            ServiceRequest::STATUS_REJECTED => (int) $row->rejected,
        ];
    }

    /**
     * Approve oleh user admin; kembali ke halaman sebelumnya agar halaman & filter tetap sama.
     */
    public function approve(AdminApproveServiceRequestRequest $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $serviceRequest->approve($user);

        // Pengaju di PWA tahu pengajuannya disetujui (pengajunya bisa sudah dihapus)
        $serviceRequest->driver?->notify(new ServiceRequestApprovedForDriver($serviceRequest));

        return back();
    }

    /**
     * Tolak pengajuan (final) oleh user admin dengan alasan; kembali ke halaman sebelumnya.
     */
    public function reject(AdminRejectServiceRequestRequest $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $serviceRequest->reject($user, $request->reason());

        // Pengaju di PWA tahu pengajuannya ditolak beserta alasannya (pengajunya bisa sudah dihapus)
        $serviceRequest->driver?->notify(new ServiceRequestRejectedForDriver($serviceRequest));

        return back();
    }

    /**
     * Unduh PDF formulir pengajuan yang sudah selesai.
     */
    public function pdf(ServiceRequest $serviceRequest): HttpResponse
    {
        abort_unless($serviceRequest->isCompleted(), 403, ServiceRequestPdf::NOT_COMPLETED_MESSAGE);

        return ServiceRequestPdf::make($serviceRequest)->download(ServiceRequestPdf::fileName($serviceRequest));
    }

    /**
     * Unduh foto dokumentasi / bukti service ukuran penuh, contoh "bukti-service_KB-8082-CG_2026-12-01_2.webp".
     */
    public function downloadPhoto(ServiceRequest $serviceRequest, ServiceRequestPhoto $photo): StreamedResponse
    {
        abort_unless(Storage::disk('public')->exists($photo->path), 404, 'Foto tidak ditemukan.');

        // Nomor urut foto dalam jenisnya (urut upload)
        $number = $serviceRequest->photos()->where('type', $photo->type)->where('id', '<=', $photo->id)->count();

        return Storage::disk('public')->download($photo->path, $photo->downloadName($serviceRequest, $number));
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
