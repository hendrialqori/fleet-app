import { Download } from "lucide-react";
import { Guard } from "@/components/guard";
import { Button } from "@/components/ui/button";
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from "@/components/ui/sheet";
import { formatTanggal, type FindingReport } from "./types";

type PdfPreviewSheetProps = {
   report: FindingReport | null;
   onOpenChange: (open: boolean) => void;
};

export function PdfPreviewSheet({ report, onOpenChange }: PdfPreviewSheetProps) {
   return (
      <Sheet open={report !== null} onOpenChange={onOpenChange}>
         <SheetContent side="bottom" className="h-[95vh]! gap-0">
            <SheetHeader className="flex-row items-center justify-between gap-4 border-b pr-14">
               <div className="flex flex-col gap-1.5">
                  <SheetTitle>{report?.file_name}</SheetTitle>
                  <SheetDescription>
                     {report?.period ? `Laporan temuan periode ${formatTanggal(report.period)}` : "Laporan temuan"}
                  </SheetDescription>
               </div>
               {report && (
                  <Guard allow="finding-reports:export">
                     <Button variant="outline" size="sm" asChild>
                        <a href={report.file_url} download={report.file_name}>
                           <Download />
                           Unduh
                        </a>
                     </Button>
                  </Guard>
               )}
            </SheetHeader>
            {report && <iframe src={report.file_url} title={report.file_name} className="w-full flex-1 bg-muted" />}
         </SheetContent>
      </Sheet>
   );
}
