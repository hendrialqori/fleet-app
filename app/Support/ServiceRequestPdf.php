<?php

namespace App\Support;

use App\Models\ServiceRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Formulir pengajuan service kendaraan dalam PDF (view pdf/service-request), untuk pengajuan yang sudah selesai.
 * Dipakai unduhan admin app dan API PWA driver agar isinya selalu sama.
 */
final class ServiceRequestPdf
{
    public const NOT_COMPLETED_MESSAGE = 'PDF hanya tersedia untuk pengajuan yang sudah selesai.';

    /**
     * Logo kecil khusus PDF (versi besar ada di public/pb1.png).
     */
    private const LOGO = 'images/pb1-pdf.png';

    public static function make(ServiceRequest $serviceRequest): DomPdf
    {
        $serviceRequest->loadMissing(['vehicle:id,brand_model', 'driver:id,fullname']);

        return Pdf::loadView('pdf.service-request', self::data($serviceRequest))
            ->setPaper('a4')
            // Hanya huruf yang dipakai yang disematkan (jika ada font non-bawaan), agar file tetap kecil
            ->setOption('isFontSubsettingEnabled', true);
    }

    /**
     * Contoh "pengajuan-service-kb-8082-cg-2026-11-24.pdf".
     */
    public static function fileName(ServiceRequest $serviceRequest): string
    {
        return 'pengajuan-service-'.Str::slug($serviceRequest->plate_number).'-'.$serviceRequest->service_date->toDateString().'.pdf';
    }

    /**
     * Nomor dokumen dari bulan pengajuan dan id, contoh "SRV-2026-11-0042".
     */
    public static function number(ServiceRequest $serviceRequest): string
    {
        return 'SRV-'.$serviceRequest->created_at->format('Y-m').'-'.str_pad((string) $serviceRequest->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Isi formulir yang sudah diformat (tanggal Indonesia, WIB).
     *
     * @return array<string, mixed>
     */
    public static function data(ServiceRequest $serviceRequest): array
    {
        $returnedAt = $serviceRequest->returned_at;

        return [
            'number' => self::number($serviceRequest),
            'logo' => 'data:image/png;base64,'.base64_encode((string) file_get_contents(resource_path(self::LOGO))),
            'plateNumber' => $serviceRequest->plate_number,
            'vehicle' => $serviceRequest->vehicle?->brand_model ?? '-',
            'driverName' => $serviceRequest->driver?->fullname ?? '-',
            'workshop' => $serviceRequest->workshop_name ?: '-',
            'serviceDate' => self::local($serviceRequest->service_date)->translatedFormat('l, j F Y'),
            'departedAt' => $serviceRequest->departed_at ? self::local($serviceRequest->departed_at)->format('H.i') : '-',
            // Kendaraan bisa menginap di bengkel: tanggal ikut ditulis jika pulang di hari lain
            'returnedAt' => match (true) {
                $returnedAt === null => '-',
                $returnedAt->isSameDay($serviceRequest->service_date) => self::local($returnedAt)->format('H.i'),
                default => self::shortDateTime($returnedAt),
            },
            'submittedAt' => self::shortDateTime($serviceRequest->created_at),
            'complaint' => $serviceRequest->complaint,
            'serviceTypes' => $serviceRequest->serviceTypeLabels(),
            'approvedAt' => $serviceRequest->approved_at ? self::shortDateTime($serviceRequest->approved_at) : '-',
            'approverName' => $serviceRequest->approver_name ?? '-',
            'approverRole' => match ($serviceRequest->approver_role) {
                ServiceRequest::APPROVER_SUPERVISOR => 'Supervisor',
                ServiceRequest::APPROVER_ADMIN => 'Admin Fleet',
                default => '-',
            },
            'printedAt' => self::shortDateTime(now()),
        ];
    }

    private static function local(CarbonInterface $date): CarbonInterface
    {
        return $date->copy()->locale('id');
    }

    /**
     * Contoh "24 Nov 2026, 08.40" atau "1 Des 2026, 16.50".
     */
    private static function shortDateTime(CarbonInterface $date): string
    {
        return self::local($date)->translatedFormat('j M Y, H.i');
    }
}
