<?php

namespace App\Support;

use App\Models\ServiceRequest;
use App\Models\ServiceRequestPhoto;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Formulir pengajuan service kendaraan dalam PDF (view pdf/service-request), untuk pengajuan yang sudah selesai:
 * halaman formulir, lalu halaman "Lampiran foto" (dokumentasi & bukti service) jika ada foto.
 * Dipakai unduhan admin app dan API PWA driver agar isinya selalu sama.
 */
final class ServiceRequestPdf
{
    public const NOT_COMPLETED_MESSAGE = 'PDF hanya tersedia untuk pengajuan yang sudah selesai.';

    /**
     * Logo kecil khusus PDF (versi besar ada di public/pb1.png).
     */
    private const LOGO = 'images/pb1-pdf.png';

    /**
     * Ukuran gambar lampiran (rasio 3:2, ±2× ukuran kotak di PDF agar tetap tajam saat dicetak).
     */
    private const PHOTO_WIDTH = 660;

    private const PHOTO_HEIGHT = 440;

    private const PHOTO_QUALITY = 75;

    /**
     * Baris foto (2 foto per baris) yang muat di satu halaman lampiran setelah kop dan judul.
     */
    private const MAX_PHOTO_ROWS_PER_PAGE = 2;

    /**
     * Posisi teks nomor halaman dalam pt (A4 595 × 842), sejajar dengan teks "Dicetak" di footer view.
     */
    private const PAGE_NUMBER_X = 42;

    private const PAGE_NUMBER_Y = 809;

    /**
     * Judul bagian lampiran per jenis foto.
     *
     * @var array<string, string>
     */
    private const PHOTO_SECTIONS = [
        ServiceRequestPhoto::TYPE_DOCUMENTATION => 'FOTO DOKUMENTASI',
        ServiceRequestPhoto::TYPE_PROOF => 'BUKTI SERVICE',
    ];

    public static function make(ServiceRequest $serviceRequest): DomPdf
    {
        $serviceRequest->loadMissing(['vehicle:id,brand_model', 'driver:id,fullname', 'photos']);

        $pdf = Pdf::loadView('pdf.service-request', self::data($serviceRequest))
            ->setPaper('a4')
            // Hanya huruf yang dipakai yang disematkan (jika ada font non-bawaan), agar file tetap kecil
            ->setOption('isFontSubsettingEnabled', true);

        // "Halaman X dari Y" di kiri footer setiap halaman; ditulis setelah render karena dompdf
        // tidak mendukung counter(pages) di CSS (jumlah halaman bisa bertambah jika keluhan panjang)
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $dompdf->getCanvas()->page_text(
            self::PAGE_NUMBER_X, self::PAGE_NUMBER_Y, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}',
            $dompdf->getFontMetrics()->getFont('Helvetica'), 8.25, [0.443, 0.443, 0.478],
        );

        return $pdf;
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
            // Halaman "Lampiran foto"; kosong (tanpa halaman lampiran) jika pengajuan tidak punya foto
            'photoPages' => self::photoPages(self::photoSections($serviceRequest)),
        ];
    }

    /**
     * Bagian foto per halaman lampiran (grid 2 kolom): satu halaman muat MAX_PHOTO_ROWS_PER_PAGE baris foto,
     * jadi semua bagian dalam satu halaman jika muat, selain itu satu halaman per jenis foto.
     *
     * @param  list<array{title: string, photos: list<array{src: string|null, caption: string}>}>  $sections
     * @return list<list<array{title: string, photos: list<array{src: string|null, caption: string}>}>>
     */
    private static function photoPages(array $sections): array
    {
        if ($sections === []) {
            return [];
        }

        $rows = array_sum(array_map(fn (array $section) => (int) ceil(count($section['photos']) / 2), $sections));

        return $rows <= self::MAX_PHOTO_ROWS_PER_PAGE ? [$sections] : array_map(fn (array $section) => [$section], $sections);
    }

    /**
     * Foto dokumentasi & bukti service untuk halaman lampiran; jenis tanpa foto dilewati.
     *
     * @return list<array{title: string, photos: list<array{src: string|null, caption: string}>}>
     */
    private static function photoSections(ServiceRequest $serviceRequest): array
    {
        $sections = [];

        foreach (self::PHOTO_SECTIONS as $type => $title) {
            $photos = $serviceRequest->photos->where('type', $type)->values();

            if ($photos->isEmpty()) {
                continue;
            }

            $sections[] = [
                'title' => $title,
                'photos' => $photos->map(fn (ServiceRequestPhoto $photo) => [
                    'src' => self::photoSrc($photo->path),
                    // Waktu upload, contoh "24 Nov, 13.52"
                    'caption' => self::local($photo->created_at)->translatedFormat('j M, H.i'),
                ])->all(),
            ];
        }

        return $sections;
    }

    /**
     * Foto sebagai data URI JPEG kecil berukuran seragam (foto utuh, latar abu-abu); null jika file tidak
     * ada atau tidak bisa dibaca, sehingga PDF menampilkan kotak kosong.
     */
    private static function photoSrc(string $path): ?string
    {
        $contents = Storage::disk('public')->exists($path) ? Storage::disk('public')->get($path) : null;
        $image = $contents ? RasterImage::decode($contents) : null;

        if ($image === null) {
            return null;
        }

        ob_start();
        imagejpeg(RasterImage::fitInto($image, self::PHOTO_WIDTH, self::PHOTO_HEIGHT, [244, 244, 245]), null, self::PHOTO_QUALITY);

        return 'data:image/jpeg;base64,'.base64_encode((string) ob_get_clean());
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
