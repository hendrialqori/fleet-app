// Nama role, resource dan action: huruf kecil tanpa spasi; angka, "-" dan "_" boleh dipakai sebagai pemisah
export const validateIdentifier = (value: string, label: string): string | null => {
   if (!value) return `${label} wajib diisi`;
   if (/\s/.test(value)) return `${label} tidak boleh mengandung spasi`;
   if (/[A-Z]/.test(value)) return `${label} harus huruf kecil semua`;
   if (!/^[a-z0-9_-]+$/.test(value)) return `${label} hanya boleh berisi huruf kecil, angka, - atau _`;
   return null;
};

export const IDENTIFIER_HINT = "Huruf kecil tanpa spasi, gunakan - atau _ sebagai pemisah";
