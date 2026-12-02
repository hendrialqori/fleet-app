# API Pengajuan Service (PWA Driver)

Base URL: `/api/driver`. Semua endpoint butuh header `Authorization: Bearer <token>` dari `POST /api/driver/login`, dan `Accept: application/json`.
Waktu memakai zona aplikasi (WIB, `Asia/Pontianak`); tanggal dikirim `YYYY-MM-DD`, waktu dalam respons berformat ISO 8601.

## Alur dan status

```
pending (Belum di-approve) ──approve──▶ approved (Disetujui) ──completion──▶ completed (Selesai)
```

| Status | Pengaju | Supervisor driver (driver lain) |
|---|---|---|
| `pending` | ubah, hapus | approve |
| `approved` | isi jam pulang & selesaikan | - |
| `completed` | unduh PDF | unduh PDF |

Tidak ada penolakan dan tidak ada item tambahan setelah service: pekerjaan tambahan diajukan sebagai pengajuan baru. Supervisor tidak bisa meng-approve pengajuannya sendiri. Pengajuan juga bisa di-approve admin dari admin app.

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
| Ubah, Hapus | pemilik dan `status === "pending"` |
| Approve, daftar approval | punya `service-requests:approve`, bukan pemilik, dan `status === "pending"` |
| Isi jam pulang & selesaikan | pemilik dan `status === "approved"` |
| Unduh PDF | (pemilik atau punya `service-requests:approve`) dan `status === "completed"` |

Server tetap memeriksa aturan yang sama; aksi yang tidak boleh dibalas `403` dengan pesan alasannya.

## Endpoint per layar

| Layar | Method & URL |
|---|---|
| Daftar "Pengajuan saya" | `GET /service-requests` |
| Daftar approval (supervisor) | `GET /service-requests?scope=approval` |
| Form: pilihan kendaraan | `GET /vehicles` |
| Form: checkbox jenis service | `GET /service-types` |
| Kirim pengajuan | `POST /service-requests` |
| Detail pengajuan | `GET /service-requests/{id}` |
| Ubah pengajuan | `PUT /service-requests/{id}` |
| Hapus pengajuan | `DELETE /service-requests/{id}` |
| Approve pengajuan | `POST /service-requests/{id}/approval` |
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
  { "value": "penggantian-sparepart", "label": "Penggantian Sparepart" },
  { "value": "lainnya", "label": "Lainnya" }
]
```

### `GET /service-requests`

- Tanpa `scope`: pengajuan milik driver yang login, urut tanggal service terbaru.
- `?scope=approval`: khusus supervisor (selain itu `403`), berisi pengajuan driver lain yang belum di-approve, urut terlama dulu.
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
| `complaint` | wajib, maks 2000. Penjelasan "Lainnya" ditulis di sini |
| `service_types` | opsional, array `value` dari `GET /service-types`, tidak boleh dobel. Urutan simpan mengikuti daftar pilihan |

`PUT` mengganti seluruh isi form: field opsional yang tidak dikirim dikosongkan.
`POST` membalas `201`, `PUT` membalas `200`, keduanya `{ "service_request": { ... } }`.

Jam pulang tidak dikirim di sini: diisi lewat `completion` setelah kendaraan kembali.

### `DELETE /service-requests/{id}`

Respons `204` tanpa isi.

### `POST /service-requests/{id}/approval`

Tanpa body. Respons `{ "service_request": { ... } }` dengan `status: "approved"`.

### `POST /service-requests/{id}/completion`

```json
{ "returned_at": "2026-12-02 14:15" }
```

Format `YYYY-MM-DD HH:MM` (tanggal + jam, karena kendaraan bisa menginap di bengkel). Tidak boleh sebelum jam pergi (atau tanggal service jika jam pergi kosong) dan tidak boleh di masa depan.

### `GET /service-requests/{id}/pdf`

PDF "Formulir Pengajuan Service Kendaraan" untuk pengajuan yang sudah selesai (`status === "completed"`): data kendaraan, keluhan, jenis service, pengaju, dan persetujuan digital, dengan cap DISETUJUI.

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
  "driver": { "id": 1, "fullname": "Amirudin" },
  "service_date": "2026-11-24",
  "departed_at": "2026-11-24T09:30:00+07:00",
  "returned_at": null,
  "workshop_name": "Bengkel Sinar Jaya",
  "complaint": "AC tidak dingin sejak 2 hari terakhir.",
  "service_types": [{ "value": "service-ac", "label": "Service AC" }],
  "approved_at": "2026-11-24T09:12:00+07:00",
  "approver_name": "Hendra",
  "approver_role": "supervisor",
  "completed_at": null,
  "created_at": "2026-11-24T08:40:00+07:00",
  "updated_at": "2026-11-24T09:12:00+07:00"
}
```

| Field | Catatan |
|---|---|
| `status` | `pending` / `approved` / `completed` |
| `plate_number` | salinan plat saat diajukan; tetap ada walau kendaraan dihapus |
| `vehicle`, `driver` | `null` jika kendaraan / driver sudah dihapus |
| `created_at` | waktu pengajuan ("Diajukan oleh Amirudin · 08.40") |
| `approver_name`, `approver_role` | `approver_role`: `supervisor` (driver dari PWA) atau `admin` (dari admin app); `null` jika belum di-approve |

## Error

| Kode | Arti | Body |
|---|---|---|
| `401` | token tidak ada / tidak valid / driver belum aktif | `{ "message": "Unauthenticated." }` |
| `403` | aksi tidak boleh untuk driver ini atau status saat ini | `{ "message": "Pengajuan yang sudah di-approve tidak bisa diubah atau dihapus." }` |
| `404` | pengajuan tidak ada / bukan milik driver | `{ "message": "..." }` |
| `422` | validasi gagal | `{ "message": "...", "errors": { "complaint": ["Keluhan kendaraan wajib diisi."] } }` |

Pesan `403` dan `422` berbahasa Indonesia dan bisa langsung ditampilkan ke driver.
