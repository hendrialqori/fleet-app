import { useCallback, useState } from "react";

/**
 * State dialog form yang dibuka dari halaman, untuk tambah (data null) maupun edit (data terisi).
 * `key` berubah setiap kali dialog dibuka, sehingga isi form selalu dimulai dari data terbaru.
 * `open`, `onOpenChange`, dan `close` stabil (tidak dibuat ulang tiap render), jadi aman dioper ke
 * komponen yang di-memo (mis. tabel) tanpa membuatnya ikut render ulang saat dialog dibuka/ditutup.
 *
 * @example
 * const dialog = useDialogState<User>();
 * <Button onClick={() => dialog.open(null)}>Tambah</Button>
 * <UserFormDialog key={dialog.key} user={dialog.data} open={dialog.isOpen} onOpenChange={dialog.onOpenChange} ... />
 */
export function useDialogState<T>() {
   const [state, setState] = useState<{ isOpen: boolean; data: T | null; key: number }>({ isOpen: false, data: null, key: 0 });

   const open = useCallback((data: T | null) => setState((current) => ({ isOpen: true, data, key: current.key + 1 })), []);

   // Data tetap disimpan saat menutup agar isi dialog tidak berubah selama animasi tutup
   const onOpenChange = useCallback((isOpen: boolean) => setState((current) => ({ ...current, isOpen })), []);

   const close = useCallback(() => onOpenChange(false), [onOpenChange]);

   return { ...state, open, onOpenChange, close };
}
