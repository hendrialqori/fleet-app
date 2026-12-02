import { createAttachment, nextId, type Attachment, type Finding } from '../components/types';

/**
 * Draft form laporan temuan di IndexedDB browser (satu draft per user yang login), agar form yang belum
 * selesai tidak hilang saat halaman ditinggal, di-refresh, atau browser ditutup. Foto lampiran disimpan
 * sebagai File (IndexedDB bisa menyimpan Blob/File), jadi draft hanya ada di browser & komputer ini.
 */

const DB_NAME = 'fleet-app';
const DB_VERSION = 1;
const STORE = 'finding-report-drafts';

export type ReportDraft = {
    periode: string;
    findings: Finding[];
    // ISO datetime terakhir disimpan
    savedAt: string;
};

// Bentuk yang disimpan: tanpa id & object URL (keduanya dibuat ulang saat draft dibuka)
type StoredFinding = Omit<Finding, 'id' | 'cartrack' | 'nota'> & { cartrack: File[]; nota: File | null };
type StoredDraft = { periode: string; findings: StoredFinding[]; savedAt: string };

/** Kunci draft per user, agar admin lain di browser yang sama tidak melihat draft orang lain */
export const draftKey = (userId: number) => `user:${userId}`;

const isFindingEmpty = (finding: Finding) =>
    !finding.noPolisi &&
    !finding.waktu &&
    !finding.kendala.trim() &&
    !finding.keterangan.trim() &&
    !finding.driver &&
    finding.cartrack.length === 0 &&
    !finding.nota;

/** Form masih kosong (belum ada yang diisi), jadi tidak perlu disimpan sebagai draft */
export const isReportEmpty = (periode: string, findings: Finding[]) => !periode && findings.every(isFindingEmpty);

const toPromise = <T>(request: IDBRequest<T>) =>
    new Promise<T>((resolve, reject) => {
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });

function openDb(): Promise<IDBDatabase> {
    const request = indexedDB.open(DB_NAME, DB_VERSION);

    request.onupgradeneeded = () => {
        if (!request.result.objectStoreNames.contains(STORE)) request.result.createObjectStore(STORE);
    };

    return toPromise(request);
}

/** Jalankan satu operasi pada store draft dan tunggu transaksinya selesai */
async function withStore<T>(mode: IDBTransactionMode, run: (store: IDBObjectStore) => IDBRequest<T>): Promise<T> {
    const db = await openDb();

    try {
        const transaction = db.transaction(STORE, mode);
        const result = await toPromise(run(transaction.objectStore(STORE)));

        await new Promise<void>((resolve, reject) => {
            transaction.oncomplete = () => resolve();
            transaction.onerror = () => reject(transaction.error);
            transaction.onabort = () => reject(transaction.error);
        });

        return result;
    } finally {
        db.close();
    }
}

const restoreAttachment = (file: File): Attachment => createAttachment(file);

/** Draft milik user ini, dengan id & object URL lampiran yang baru; null jika tidak ada */
export async function loadDraft(key: string): Promise<ReportDraft | null> {
    const stored = await withStore<StoredDraft | undefined>('readonly', (store) => store.get(key));

    if (!stored) return null;

    return {
        periode: stored.periode,
        savedAt: stored.savedAt,
        findings: stored.findings.map((finding) => ({
            ...finding,
            id: nextId(),
            cartrack: finding.cartrack.map(restoreAttachment),
            nota: finding.nota ? restoreAttachment(finding.nota) : null,
        })),
    };
}

/** Simpan (timpa) draft; mengembalikan waktu simpan (ISO) */
export async function saveDraft(key: string, periode: string, findings: Finding[]): Promise<string> {
    const savedAt = new Date().toISOString();
    const draft: StoredDraft = {
        periode,
        savedAt,
        findings: findings.map((finding) => ({
            noPolisi: finding.noPolisi,
            waktu: finding.waktu,
            kendala: finding.kendala,
            keterangan: finding.keterangan,
            driver: finding.driver,
            cartrack: finding.cartrack.map((image) => image.file),
            nota: finding.nota?.file ?? null,
        })),
    };

    await withStore('readwrite', (store) => store.put(draft, key));

    return savedAt;
}

export async function deleteDraft(key: string): Promise<void> {
    await withStore('readwrite', (store) => store.delete(key));
}
