import { useState } from "react";
import { usePage } from "@inertiajs/react";
import { CircleAlert, CircleCheck, FileDown, Loader2, Plus, RotateCcw, Save } from "lucide-react";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
   Sheet,
   SheetContent,
   SheetDescription,
   SheetFooter,
   SheetHeader,
   SheetTitle,
   SheetTrigger,
} from "@/components/ui/sheet";
import { ConfirmDialog } from "@/components/confirm-dialog";
import { Guard } from "@/components/guard";
import { formatDateTime } from "@/lib/format";
import type { SharedData } from "@/types";
import { useReportDraft, type DraftStatus } from "../hooks/use-report-draft";
import { FindingCard } from "./finding-card";
import { createFinding, isFindingValid, type Finding } from "./types";

// Sama dengan App\Http\Requests\FindingReport\FindingReportRequest::MAX_FILE_KB (10 MB)
const MAX_FILE_BYTES = 10 * 1024 * 1024;

const formatFileSize = (bytes: number) =>
   bytes >= 1024 * 1024 ? `${(bytes / (1024 * 1024)).toFixed(1).replace(".", ",")} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`;

const revokeFinding = (finding: Finding) => {
   finding.cartrack.forEach((image) => URL.revokeObjectURL(image.url));
   if (finding.nota) URL.revokeObjectURL(finding.nota.url);
};

// Keterangan draft di footer form; draft hanya tersimpan di browser ini
function DraftStatusText({ status }: { status: DraftStatus }) {
   if (status.state === "error") {
      return (
         <span className="flex items-center gap-1.5 text-sm text-destructive">
            <CircleAlert className="size-4" />
            Draft gagal disimpan di browser ini
         </span>
      );
   }

   if (status.state === "none") return null;

   return (
      <span className="flex items-center gap-1.5 text-sm text-muted-foreground">
         {status.state === "saving" ? <Loader2 className="size-4 animate-spin" /> : <CircleCheck className="size-4" />}
         {status.state === "saving"
            ? "Menyimpan draft..."
            : `Draft tersimpan otomatis di browser ini · ${formatDateTime(status.savedAt)}`}
      </span>
   );
}

// Library PDF cukup besar, jadi dimuat hanya saat dibutuhkan
const loadPdfModule = () => import("./export-finding-report");

type FindingReportSheetProps = {
   // Pilihan no polisi & nama driver dari tabel vehicles dan drivers
   vehicles: string[];
   drivers: string[];
   // Unggah PDF yang sudah jadi; promise ditolak dengan pesan error jika gagal
   onSave: (file: File) => Promise<void>;
};

export function FindingReportSheet({ vehicles, drivers, onSave }: FindingReportSheetProps) {
   const [open, setOpen] = useState(false);
   const [periode, setPeriode] = useState("");
   const [findings, setFindings] = useState<Finding[]>(() => [createFinding()]);
   const [showErrors, setShowErrors] = useState(false);
   const [busy, setBusy] = useState<"export" | "prepare" | "save" | null>(null);
   const [confirm, setConfirm] = useState<"reset" | "save" | null>(null);
   // PDF yang sudah dibuat & dikompres, menunggu konfirmasi sebelum diunggah
   const [prepared, setPrepared] = useState<File | null>(null);
   const [saveError, setSaveError] = useState<string | null>(null);
   const userId = usePage<SharedData>().props.auth.user?.id ?? 0;

   // Isi form tersimpan otomatis sebagai draft agar bisa ditinggal & dilanjutkan nanti (juga setelah refresh)
   const draft = useReportDraft(userId, periode, findings, (saved) => {
      setPeriode(saved.periode);
      setFindings(saved.findings);
   });

   const isValid = Boolean(periode) && findings.every(isFindingValid);

   const updateFinding = (finding: Finding) =>
      setFindings((list) => list.map((item) => (item.id === finding.id ? finding : item)));

   const removeFinding = (finding: Finding) => {
      revokeFinding(finding);
      setFindings((list) => list.filter((item) => item.id !== finding.id));
   };

   // Juga dipanggil setelah laporan berhasil diunggah, jadi draft ikut dihapus
   const reset = () => {
      draft.discard();
      findings.forEach(revokeFinding);
      setPeriode("");
      setFindings([createFinding()]);
      setShowErrors(false);
      setPrepared(null);
      setSaveError(null);
   };

   const validate = () => {
      setShowErrors(!isValid);
      return isValid;
   };

   const handleExport = async () => {
      if (!validate()) return;

      setBusy("export");
      try {
         const { exportFindingReport } = await loadPdfModule();
         await exportFindingReport(periode, findings);
      } finally {
         setBusy(null);
      }
   };

   // Buat & kompres PDF dulu agar ukuran file bisa ditampilkan di dialog konfirmasi
   const handlePrepare = async () => {
      if (!validate()) return;

      setSaveError(null);
      setBusy("prepare");

      try {
         const { generateFindingReport, getReportFileName } = await loadPdfModule();
         const blob = await generateFindingReport(periode, findings);
         const file = new File([blob], getReportFileName(periode), { type: "application/pdf" });

         if (file.size > MAX_FILE_BYTES) {
            setSaveError(`Ukuran PDF ${formatFileSize(file.size)} melebihi batas 10 MB. Kurangi jumlah atau ukuran gambar lampiran.`);
            return;
         }

         setPrepared(file);
         setConfirm("save");
      } catch {
         setSaveError("Gagal membuat PDF. Periksa gambar lampiran lalu coba lagi.");
      } finally {
         setBusy(null);
      }
   };

   const handleSave = async () => {
      if (!prepared) return;

      setBusy("save");

      try {
         await onSave(prepared);
         reset();
         setOpen(false);
      } catch (error) {
         setSaveError(error instanceof Error ? error.message : "Gagal menyimpan laporan. Coba lagi.");
      } finally {
         setBusy(null);
      }
   };

   return (
      <Sheet open={open} onOpenChange={setOpen}>
         <SheetTrigger asChild>
            <Button>
               <Plus />
               {draft.hasDraft ? "Lanjutkan Laporan Temuan" : "Buat Laporan Temuan"}
               {draft.hasDraft && <Badge variant="secondary">Draft</Badge>}
            </Button>
         </SheetTrigger>
         <SheetContent side="bottom" className="h-[95%]! gap-0">
            <SheetHeader className="border-b">
               <SheetTitle>Form Temuan Monitoring Cartrack</SheetTitle>
               <SheetDescription>Isi setiap temuan beserta lampiran dokumentasi, lalu export atau simpan sebagai PDF</SheetDescription>
            </SheetHeader>

            <div className="flex-1 overflow-y-auto bg-muted/30">
               <div className="mx-auto flex max-w-7xl flex-col gap-4 p-4">
                  <div className="flex max-w-xs flex-col gap-2">
                     <Label htmlFor="periode">Periode Tanggal</Label>
                     <Input
                        id="periode"
                        type="date"
                        value={periode}
                        aria-invalid={showErrors && !periode}
                        onChange={(e) => setPeriode(e.target.value)}
                     />
                  </div>

                  {findings.map((finding, index) => (
                     <FindingCard
                        key={finding.id}
                        index={index}
                        finding={finding}
                        vehicles={vehicles}
                        drivers={drivers}
                        showErrors={showErrors}
                        canRemove={findings.length > 1}
                        onChange={updateFinding}
                        onRemove={() => removeFinding(finding)}
                     />
                  ))}

                  <Button
                     type="button"
                     variant="outline"
                     className="border-dashed"
                     onClick={() => setFindings((list) => [...list, createFinding()])}
                  >
                     <Plus />
                     Tambah Temuan
                  </Button>
               </div>
            </div>

            <SheetFooter className="mt-0 flex-row items-center justify-between gap-4 border-t">
               <div className="flex items-center gap-4">
                  <Button type="button" variant="outline" disabled={busy !== null} onClick={() => setConfirm("reset")}>
                     <RotateCcw />
                     Reset
                  </Button>
                  {showErrors && !isValid ? (
                     <p className="text-sm text-destructive">Lengkapi periode, no polisi, waktu, kendala, dan driver di setiap temuan.</p>
                  ) : saveError ? (
                     <p role="alert" className="text-sm text-destructive">{saveError}</p>
                  ) : (
                     <DraftStatusText status={draft.status} />
                  )}
               </div>
               <div className="flex gap-2">
                  <Guard allow="finding-reports:export">
                     <Button type="button" variant="outline" disabled={busy !== null} onClick={handleExport}>
                        {busy === "export" ? <Loader2 className="animate-spin" /> : <FileDown />}
                        {busy === "export" ? "Membuat PDF..." : "Export PDF"}
                     </Button>
                  </Guard>
                  <Button type="button" disabled={busy !== null} onClick={handlePrepare}>
                     {busy === "prepare" || busy === "save" ? <Loader2 className="animate-spin" /> : <Save />}
                     {busy === "prepare" ? "Menyiapkan PDF..." : busy === "save" ? "Mengunggah..." : "Simpan"}
                  </Button>
               </div>
            </SheetFooter>

            <ConfirmDialog
               open={confirm === "reset"}
               onOpenChange={(value) => setConfirm(value ? "reset" : null)}
               title="Reset form?"
               description="Semua temuan dan lampiran yang sudah diisi, termasuk draft yang tersimpan, akan dihapus. Aksi ini tidak dapat diurungkan."
               confirmLabel="Reset"
               destructive
               onConfirm={reset}
            />
            <ConfirmDialog
               open={confirm === "save"}
               // ConfirmDialog menutup dialog sebelum memanggil onConfirm, jadi `prepared` tidak dikosongkan di sini;
               // setiap klik Simpan membuat PDF baru dari isi form terbaru
               onOpenChange={(value) => setConfirm(value ? "save" : null)}
               title="Simpan laporan temuan?"
               description={
                  prepared
                     ? `Laporan berisi ${findings.length} temuan akan diunggah sebagai PDF (${formatFileSize(prepared.size)}, sudah dikompres). Laporan yang disimpan tidak dapat diubah, hanya dapat dihapus.`
                     : ""
               }
               confirmLabel="Simpan"
               onConfirm={handleSave}
            />
         </SheetContent>
      </Sheet>
   );
}
