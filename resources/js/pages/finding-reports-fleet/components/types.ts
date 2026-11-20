export type Attachment = {
   id: string;
   file: File;
   url: string;
};

export type Finding = {
   id: string;
   noPolisi: string;
   waktu: string;
   kendala: string;
   keterangan: string;
   driver: string;
   cartrack: Attachment[];
   nota: Attachment | null;
};

// Laporan yang sudah disimpan di server (lihat App\Http\Controllers\FindingReport\FindingReportController)
export type FindingReport = {
   id: number;
   file_name: string; // contoh "form-temuan-monitoring-cartrack-2026-11-20.pdf"
   period: string | null; // yyyy-MM-dd dari nama file
   file_url: string;
   created_at: string | null; // ISO datetime
};

let lastId = 0;
export const nextId = () => String(++lastId);

export const createAttachment = (file: File): Attachment => ({
   id: nextId(),
   file,
   url: URL.createObjectURL(file),
});

export const createFinding = (): Finding => ({
   id: nextId(),
   noPolisi: "",
   waktu: "",
   kendala: "",
   keterangan: "",
   driver: "",
   cartrack: [],
   nota: null,
});

export const isFindingValid = (finding: Finding) =>
   Boolean(finding.noPolisi && finding.waktu && finding.kendala.trim() && finding.driver);

export const formatTanggal = (tanggal: string) => {
   const [year, month, day] = tanggal.split("-").map(Number);
   return new Date(year, month - 1, day).toLocaleDateString("id-ID", { day: "numeric", month: "long", year: "numeric" });
};
