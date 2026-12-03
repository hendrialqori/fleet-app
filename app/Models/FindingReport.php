<?php

namespace App\Models;

use App\Models\Concerns\FiltersByDay;
use App\Traits\LogsActivity;
use Database\Factories\FindingReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Laporan temuan monitoring Cartrack berupa file PDF di disk "public".
 */
class FindingReport extends Model
{
    /** @use HasFactory<FindingReportFactory> */
    use FiltersByDay, HasFactory, LogsActivity;

    /**
     * Folder file PDF di disk "public".
     */
    public const DIRECTORY = 'finding-reports';

    /**
     * Panjang penanda unik yang ditambahkan di akhir nama file.
     */
    public const SUFFIX_LENGTH = 6;

    /**
     * @var list<string>
     */
    protected $fillable = ['file_path'];

    /**
     * Nama file tanpa penanda unik, contoh "form-temuan-monitoring-cartrack-2026-11-20.pdf".
     */
    public function displayName(): string
    {
        $name = pathinfo($this->file_path, PATHINFO_FILENAME);
        $original = preg_replace('/-[A-Za-z0-9]{'.self::SUFFIX_LENGTH.'}$/', '', $name);

        return $original.'.pdf';
    }

    /**
     * Periode (yyyy-mm-dd) dari nama file, atau null jika nama file tidak memuat tanggal.
     */
    public function period(): ?string
    {
        return preg_match('/\d{4}-\d{2}-\d{2}/', $this->displayName(), $match) ? $match[0] : null;
    }

    public function activityModule(): string
    {
        return 'finding-report';
    }

    public function activityLabel(): string
    {
        return 'finding report';
    }

    public function activityIdentity(): string
    {
        return $this->displayName();
    }
}
