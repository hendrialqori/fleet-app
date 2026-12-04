# API Pengajuan Service (PWA Driver)

Base URL: `/api/driver`. Semua endpoint butuh header `Authorization: Bearer <token>` dari `POST /api/driver/login`, dan `Accept: application/json`.
Waktu memakai zona aplikasi (WIB, `Asia/Pontianak`); tanggal dikirim `YYYY-MM-DD`, waktu dalam respons berformat ISO 8601.

## Alur dan status

```
pending (Belum di-approve) ──approve──▶ approved (Disetujui) ──completion──▶ completed (Selesai)
          │
          └──rejection──▶ rejected (Ditolak, final)
```

| Status | Pengaju | Supervisor driver (driver lain) |
|---|---|---|
| `pending` | ubah, hapus, tambah/hapus foto dokumentasi | approve, tolak |
| `approved` | tambah/hapus foto bukti service, isi jam pulang & selesaikan | - |
| `completed` | unduh PDF | unduh PDF |
| `rejected` | hapus | - |

Penolakan bersifat **final**: pengajuan yang ditolak terkunci (tidak bisa diubah, ditambah foto, di-approve, atau diselesaikan); pengaju hanya bisa melihat alasannya dan menghapusnya, lalu membuat pengajuan baru bila perlu. Tidak ada item tambahan setelah service: pekerjaan tambahan diajukan sebagai pengajuan baru. Supervisor tidak bisa meng-approve atau menolak pengajuannya sendiri. **Pengajuan milik supervisor driver hanya diputuskan admin** dari admin app (user dengan izin `service-requests:approve`); supervisor lain tidak bisa meng-approve atau menolaknya, dan pengajuan itu tidak muncul di daftar approval. Pengajuan driver biasa juga bisa di-approve atau ditolak admin.

## Hak akses

Hak akses driver ada di `driver.permissions` pada respons login dan `GET /me`, bukan di respons pengajuan:

| Permission | Dimiliki |
|---|---|
| `service-requests:create` | semua driver |
| `service-requests:approve` | supervisor driver (`position === "supervisor-driver"`) |

PWA menentukan tombol dari permission + status + pemilik pengajuan (`service_request.driver.id === me.id`):

| Tombol | Syarat |
|---|---|
| Ajukan service | punya `service-requests:create` |
| Ubah | pemilik dan `status === "pending"` |
| Hapus | pemilik dan `status` `"pending"` atau `"rejected"` |
| Menu Approval (tab "Perlu approve" & "Riwayat") | punya `service-requests:approve` |
| Approve, Tolak | punya `service-requests:approve`, bukan pemilik, pengaju bukan supervisor (`service_request.driver.position !== "supervisor-driver"`), dan `status === "pending"` |
| Tambah / hapus foto dokumentasi | pemilik dan `status === "pending"` (maks 4) |
| Tambah / hapus foto bukti service | pemilik dan `status === "approved"` (maks 4) |
| Isi jam pulang & selesaikan | pemilik, `status === "approved"`, dan minimal 1 foto bukti service |
| Unduh PDF | (pemilik atau punya `service-requests:approve`) dan `status === "completed"` |

Server tetap memeriksa aturan yang sama; aksi yang tidak boleh dibalas `403` dengan pesan alasannya.

## Endpoint per layar

| Layar | Method & URL |
|---|---|
| Daftar "Pengajuan saya" | `GET /service-requests` |
| Approval: tab "Perlu approve" (supervisor) | `GET /service-requests?scope=approval` |
| Approval: tab "Riwayat" (supervisor) | `GET /service-requests?scope=approval-history` |
| Badge jumlah "Perlu approve" | `GET /me` → `driver.pending_approval_count` |
| Form: pilihan kendaraan | `GET /vehicles` |
| Form: checkbox jenis service | `GET /service-types` |
| Kirim pengajuan | `POST /service-requests` |
| Detail pengajuan | `GET /service-requests/{id}` |
| Ubah pengajuan | `PUT /service-requests/{id}` |
| Hapus pengajuan | `DELETE /service-requests/{id}` |
| Approve pengajuan | `POST /service-requests/{id}/approval` |
| Tolak pengajuan | `POST /service-requests/{id}/rejection` |
| Tambah foto (dokumentasi / bukti service) | `POST /service-requests/{id}/photos` |
| Hapus foto | `DELETE /service-requests/{id}/photos/{photoId}` |
| Isi jam pulang & selesaikan | `POST /service-requests/{id}/completion` |
| Unduh PDF formulir (selesai) | `GET /service-requests/{id}/pdf` |

### `GET /service-types`

```json
[
  { "value": "service-berkala", "label": "Service Berkala" },
  { "value": "ganti-oli", "label": "Ganti Oli" },
  { "value": "perbaikan-mesin", "label": "Perbaikan Mesin" },
  { "value": "perbaikan-kelistrikan", "label": "Perbaikan Kelistrikan" },
  { "value": "service-ac", "label": "Service AC" },
  { "value": "perbaikan-kaki-kaki", "label": "Perbaikan Kaki-kaki" },
  { "value": "body-repair", "label": "Body Repair" },
  { "value": "penggantian-sparepart", "label": "Penggantian Sparepart" }
]
```

Pilihan "Lainnya" (`lainnya`) sudah dihapus. Pengajuan lama masih bisa membawa `{ "value": "lainnya", "label": "Lainnya" }` di `service_types`; tampilkan seperti biasa, tetapi jangan kirim ulang nilai itu saat mengubah pengajuan (dibalas `422`).

### `GET /service-requests`

- Tanpa `scope`: pengajuan milik driver yang login, urut tanggal service terbaru.
- `?scope=approval`: khusus supervisor (selain itu `403`), berisi pengajuan driver biasa (bukan supervisor driver) yang belum di-approve atau ditolak, urut terlama dulu.
- `?scope=approval-history`: khusus supervisor (selain itu `403`), berisi pengajuan driver biasa yang **sudah diputuskan** (`approved`, `completed`, `rejected`) oleh siapa pun (supervisor mana pun atau admin), urut keputusan terbaru dulu (`approved_at` atau `rejected_at`). Kelompokkan per bulan di PWA dari waktu keputusan itu. Pengajuan supervisor driver tidak ikut (pengajuan sendiri ada di "Pengajuan saya").
- 20 per halaman, halaman berikutnya `?page=2`.

```json
{
  "data": [ /* objek pengajuan, lihat di bawah */ ],
  "current_page": 1,
  "last_page": 1,
  "per_page": 20,
  "total": 3
}
```

### `GET /service-requests/{id}`

Pengaju bisa melihat pengajuannya sendiri, supervisor bisa melihat semua pengajuan. Selain itu `404`.
Respons: `{ "service_request": { ... } }`.

### `POST /service-requests` dan `PUT /service-requests/{id}`

Body JSON:

```json
{
  "plate_number": "KB 8082 CG",
  "service_date": "2026-12-01",
  "departure_time": "09:30",
  "workshop_name": "Bengkel Maju Motor",
  "complaint": "Roda depan kiri bunyi saat belok, setir terasa berat.",
  "service_types": ["ganti-oli", "perbaikan-kaki-kaki"]
}
```

| Field | Aturan |
|---|---|
| `plate_number` | wajib, harus ada di `GET /vehicles`. Huruf kecil / tanpa spasi tetap diterima (`kb8082cg`) |
| `service_date` | wajib, `YYYY-MM-DD` |
| `departure_time` | opsional, `HH:MM` |
| `workshop_name` | opsional, maks 255 |
| `complaint` | wajib, maks 2000. Pekerjaan yang tidak ada di pilihan jenis service ditulis di sini |
| `service_types` | opsional, array `value` dari `GET /service-types`, tidak boleh dobel. Urutan simpan mengikuti daftar pilihan |

`PUT` mengganti seluruh isi form: field opsional yang tidak dikirim dikosongkan.
`POST` membalas `201`, `PUT` membalas `200`, keduanya `{ "service_request": { ... } }`.

**Foto dokumentasi saat mengajukan:** `POST` boleh dikirim sebagai `multipart/form-data` dengan `documentation_photos[]` (opsional, maks 4 file, aturan file sama dengan `POST /photos`). Kirim foto di sini, bukan setelahnya, agar supervisor yang menerima notifikasi langsung melihat fotonya. Dalam multipart, array dikirim per item: `service_types[]=ganti-oli`, `documentation_photos[]=<file>`. `PUT` tidak mengubah foto (field foto diabaikan); foto diubah lewat endpoint `/photos`.

Jam pulang tidak dikirim di sini: diisi lewat `completion` setelah kendaraan kembali.

### `DELETE /service-requests/{id}`

Respons `204` tanpa isi.

### `POST /service-requests/{id}/approval`

Tanpa body. Respons `{ "service_request": { ... } }` dengan `status: "approved"`.

### `POST /service-requests/{id}/rejection`

```json
{ "reason": "Mohon lampirkan foto kerusakan roda depan, dan ajukan ke Bengkel Sinar Jaya (rekanan)." }
```

| Field | Aturan |
|---|---|
| `reason` | wajib, maks 300 karakter (spasi di awal/akhir dibuang). Dikirim ke pengaju lewat notifikasi |

Hanya supervisor driver, bukan pengajuannya sendiri dan bukan pengajuan supervisor lain (`403` "Pengajuan supervisor driver hanya bisa ditolak admin."), selama `status === "pending"`. Respons `{ "service_request": { ... } }` dengan `status: "rejected"`. Pengajuan yang sudah diputuskan dibalas `403`, contoh `"Pengajuan ini sudah di-approve oleh HENDRA."` / `"Pengajuan ini sudah ditolak oleh HENDRA."` (supervisor lain atau admin memutuskan lebih dulu).

### `GET /me` (jumlah "Perlu approve")

Respons login dan `GET /me` membawa `driver.pending_approval_count`: jumlah pengajuan driver biasa yang menunggu keputusan (sama dengan `total` dari `?scope=approval`) untuk supervisor, `null` untuk driver biasa. Panggil ulang `GET /me` saat app dibuka, saat ada push `service_request_submitted`, atau setelah approve/tolak.

### `POST /service-requests/{id}/photos`

Upload **satu** foto per request (`multipart/form-data`), sehingga PWA bisa menampilkan progres per foto dan mengulang hanya foto yang gagal saat sinyal putus.

| Field | Aturan |
|---|---|
| `type` | wajib: `documentation` (foto kerusakan/kondisi, hanya saat `pending`) atau `proof` (nota bengkel/hasil pekerjaan, hanya saat `approved`) |
| `photo` | wajib, gambar JPG/PNG/WEBP, maks 5 MB |

- Maks **4 foto per jenis**; foto kelima dibalas `422` `{ "errors": { "photo": ["Maksimal 4 foto dokumentasi."] } }`.
- Hanya pengaju. Jenis yang tidak sesuai status dibalas `403`, contoh `"Foto dokumentasi tidak bisa diubah setelah pengajuan di-approve."`.
- Server menyimpan foto sebagai **WebP terkompres** (sisi terpanjang maks 1600 px, orientasi kamera sudah diterapkan, metadata termasuk lokasi GPS dibuang) plus thumbnail kecil. Disarankan PWA tetap memperkecil foto sebelum upload untuk menghemat kuota.

Respons `201`:

```json
{
  "photo": {
    "id": 12,
    "type": "proof",
    "url": "https://.../storage/service-requests/2026-11/abc.webp",
    "thumbnail_url": "https://.../storage/service-requests/2026-11/thumbs/abc.jpg",
    "created_at": "2026-11-24T13:05:00+07:00"
  }
}
```

### `DELETE /service-requests/{id}/photos/{photoId}`

Aturan sama dengan upload foto jenis itu (dokumentasi selama `pending`, bukti service selama `approved`). Foto yang bukan milik pengajuan `{id}` dibalas `404`. Respons `204` tanpa isi.

### `POST /service-requests/{id}/completion`

```json
{ "returned_at": "2026-12-02 14:15" }
```

Format `YYYY-MM-DD HH:MM` (tanggal + jam, karena kendaraan bisa menginap di bengkel). Tidak boleh sebelum jam pergi (atau tanggal service jika jam pergi kosong) dan tidak boleh di masa depan.

Wajib sudah ada minimal 1 foto bukti service; jika belum, `422` `{ "errors": { "proof_photos": ["Upload minimal 1 foto bukti service sebelum menyelesaikan."] } }`.

### `GET /service-requests/{id}/pdf`

PDF "Formulir Pengajuan Service Kendaraan" untuk pengajuan yang sudah selesai (`status === "completed"`): data kendaraan, keluhan, jenis service, pengaju, dan persetujuan digital, dengan cap DISETUJUI. Jika pengajuan punya foto, halaman "Lampiran foto" berisi foto dokumentasi dan bukti service (grid 2 kolom) beserta waktu uploadnya; satu halaman, atau satu halaman per jenis foto jika tidak muat.

- Respons `200` dengan `Content-Type: application/pdf` dan `Content-Disposition: attachment; filename="pengajuan-service-kb-8082-cg-2026-11-24.pdf"`.
- Boleh untuk pengaju dan supervisor driver. Driver lain, atau pengajuan yang belum selesai, dibalas `403` JSON, contoh `{ "message": "PDF hanya tersedia untuk pengajuan yang sudah selesai." }`.
- Karena butuh header `Authorization`, unduh dengan `fetch` (bukan link biasa), lalu simpan/tampilkan `blob`-nya:

```js
const res = await fetch(`/api/driver/service-requests/${id}/pdf`, { headers: { Authorization: `Bearer ${token}` } });
if (!res.ok) throw new Error((await res.json()).message);
const blob = await res.blob(); // application/pdf
```

## Objek pengajuan

```json
{
  "id": 2,
  "status": "approved",
  "plate_number": "KB 8082 CG",
  "vehicle": { "id": 1, "plate_number": "KB 8082 CG", "brand_model": "Mitsubishi FE 71 N 4X2 MT" },
  "driver": { "id": 1, "fullname": "Amirudin", "position": "driver" },
  "service_date": "2026-11-24",
  "departed_at": "2026-11-24T09:30:00+07:00",
  "returned_at": null,
  "workshop_name": "Bengkel Sinar Jaya",
  "complaint": "AC tidak dingin sejak 2 hari terakhir.",
  "service_types": [{ "value": "service-ac", "label": "Service AC" }],
  "approved_at": "2026-11-24T09:12:00+07:00",
  "approver_name": "Hendra",
  "approver_role": "supervisor",
  "rejected_at": null,
  "rejection_reason": null,
  "rejector_name": null,
  "rejector_role": null,
  "completed_at": null,
  "created_at": "2026-11-24T08:40:00+07:00",
  "updated_at": "2026-11-24T09:12:00+07:00",
  "photo_counts": { "documentation": 2, "proof": 1 },
  "photos": {
    "documentation": [{ "id": 10, "url": "...webp", "thumbnail_url": "...jpg", "created_at": "2026-11-24T08:40:00+07:00" }],
    "proof": [{ "id": 12, "url": "...webp", "thumbnail_url": "...jpg", "created_at": "2026-11-24T13:05:00+07:00" }]
  }
}
```

| Field | Catatan |
|---|---|
| `status` | `pending` / `approved` / `completed` / `rejected` |
| `plate_number` | salinan plat saat diajukan; tetap ada walau kendaraan dihapus |
| `vehicle`, `driver` | `null` jika kendaraan / driver sudah dihapus. `driver.position` = jabatan pengaju saat ini (`driver` / `supervisor-driver`) |
| `created_at` | waktu pengajuan ("Diajukan oleh Amirudin · 08.40") |
| `photo_counts` | jumlah foto per jenis ("3 foto" di kartu daftar); ada di daftar dan detail |
| `photos` | foto per jenis, urut upload; **hanya di detail** dan respons aksi (bukan di daftar `GET /service-requests`). Tampilkan `thumbnail_url` di grid, `url` saat diperbesar |
| `approver_name`, `approver_role` | `approver_role`: `supervisor` (driver dari PWA) atau `admin` (dari admin app); `null` jika belum di-approve |
| `rejected_at`, `rejection_reason`, `rejector_name`, `rejector_role` | terisi jika `status === "rejected"` ("Ditolak oleh HENDRA · Supervisor" + alasan); `rejector_role` sama dengan `approver_role`. `null` jika tidak ditolak |

## Error

| Kode | Arti | Body |
|---|---|---|
| `401` | token tidak ada / tidak valid / driver belum aktif | `{ "message": "Unauthenticated." }` |
| `403` | aksi tidak boleh untuk driver ini atau status saat ini | `{ "message": "Pengajuan yang sudah di-approve tidak bisa diubah atau dihapus." }` |
| `404` | pengajuan tidak ada / bukan milik driver | `{ "message": "..." }` |
| `422` | validasi gagal | `{ "message": "...", "errors": { "complaint": ["Keluhan kendaraan wajib diisi."] } }` |

Pesan `403` dan `422` berbahasa Indonesia dan bisa langsung ditampilkan ke driver.
