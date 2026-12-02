import { useCallback, useEffect, useRef, useState } from 'react';

import type { Finding } from '../components/types';
import { deleteDraft, draftKey, isReportEmpty, loadDraft, saveDraft, type ReportDraft } from '../lib/draft';

// Jeda setelah perubahan terakhir sebelum draft disimpan otomatis
const AUTOSAVE_DELAY_MS = 1000;

export type DraftStatus =
    // Tidak ada draft (form kosong)
    | { state: 'none' }
    | { state: 'saving'; savedAt: string | null }
    | { state: 'saved'; savedAt: string }
    // Mis. penyimpanan browser penuh atau IndexedDB tidak tersedia (mode privat)
    | { state: 'error' };

/**
 * Draft form laporan temuan yang tersimpan otomatis di browser (satu draft per user).
 * Saat pertama dipasang, draft yang ada dikirim ke `onRestore`; setelah itu setiap perubahan `periode` /
 * `findings` disimpan sendiri setelah jeda singkat, dan form yang kosong menghapus draft-nya.
 *
 * @example
 * const draft = useReportDraft(user.id, periode, findings, (saved) => { setPeriode(saved.periode); setFindings(saved.findings); });
 * draft.discard(); // setelah laporan berhasil disimpan / form di-reset
 */
export function useReportDraft(userId: number, periode: string, findings: Finding[], onRestore: (draft: ReportDraft) => void) {
    const key = draftKey(userId);
    const [status, setStatus] = useState<DraftStatus>({ state: 'none' });
    // Autosave baru berjalan setelah draft lama selesai dibaca, agar tidak menimpanya dengan form kosong
    const [loaded, setLoaded] = useState(false);
    // Isi form hasil pemulihan; tidak perlu langsung disimpan ulang
    const restored = useRef<{ periode: string; findings: Finding[] } | null>(null);
    const onRestoreRef = useRef(onRestore);
    onRestoreRef.current = onRestore;

    useEffect(() => {
        let cancelled = false;

        loadDraft(key)
            .then((draft) => {
                if (cancelled || !draft) return;

                restored.current = { periode: draft.periode, findings: draft.findings };
                onRestoreRef.current(draft);
                setStatus({ state: 'saved', savedAt: draft.savedAt });
            })
            .catch(() => !cancelled && setStatus({ state: 'error' }))
            .finally(() => !cancelled && setLoaded(true));

        return () => {
            cancelled = true;
        };
    }, [key]);

    useEffect(() => {
        if (!loaded) return;
        if (restored.current && restored.current.periode === periode && restored.current.findings === findings) return;

        const timer = setTimeout(async () => {
            if (isReportEmpty(periode, findings)) {
                await deleteDraft(key).catch(() => undefined);
                setStatus({ state: 'none' });

                return;
            }

            setStatus((current) => ({ state: 'saving', savedAt: current.state === 'saved' || current.state === 'saving' ? current.savedAt : null }));

            try {
                setStatus({ state: 'saved', savedAt: await saveDraft(key, periode, findings) });
            } catch {
                setStatus({ state: 'error' });
            }
        }, AUTOSAVE_DELAY_MS);

        return () => clearTimeout(timer);
    }, [loaded, key, periode, findings]);

    return {
        status,
        // true jika ada isi form yang tersimpan sebagai draft
        hasDraft: status.state === 'saved' || status.state === 'saving',
        // Hapus draft sekarang juga (tidak menunggu autosave), mis. setelah laporan diunggah atau form di-reset
        discard: useCallback(() => {
            restored.current = null;
            setStatus({ state: 'none' });
            deleteDraft(key).catch(() => undefined);
        }, [key]),
    };
}
