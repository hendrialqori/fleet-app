# API Notifikasi & Push (PWA Driver)

Base URL: `/api/driver`. Semua endpoint butuh header `Authorization: Bearer <token>` dari `POST /api/driver/login`, dan `Accept: application/json`.
Waktu dalam respons berformat ISO 8601 (zona aplikasi WIB, `Asia/Pontianak`).

## Notifikasi yang dikirim

| `type` | Penerima | Kapan | Judul / contoh isi |
|---|---|---|---|
| `service_request_submitted` | Semua supervisor driver aktif | Driver biasa mengirim pengajuan service (pengajuan supervisor driver tidak dikirim ke supervisor karena hanya admin yang memutuskannya) | "Pengajuan service masuk" / "AMIRUDIN mengajukan service KB 8082 CG tanggal 24/11/2026. Menunggu approve." |
| `service_request_approved` | Driver pengaju | Pengajuan di-approve, oleh supervisor driver di PWA **atau** admin di admin app | "Pengajuan service disetujui" / "Pengajuan service KB 8082 CG tanggal 24/11/2026 di-approve oleh HENDRA." |
| `service_request_rejected` | Driver pengaju | Pengajuan ditolak (final), oleh supervisor driver di PWA **atau** admin di admin app | "Pengajuan service ditolak" / "Pengajuan service KB 8082 CG tanggal 24/11/2026 ditolak oleh HENDRA: Mohon ajukan ke Bengkel Sinar Jaya (rekanan)." |

Setiap notifikasi disimpan (untuk halaman Notifikasi) **dan** dikirim sebagai push ke semua HP driver yang berlangganan. Keduanya membawa `service_request_id`; PWA membuka detail pengajuan itu (`GET /service-requests/{id}`). Server tidak mengirim URL halaman PWA.

Notifikasi dikirim lewat queue, jadi bisa terlambat beberapa detik.

## Endpoint

| Kegunaan | Method & URL |
|---|---|
| Daftar notifikasi (halaman Notifikasi) | `GET /notifications?page=` |
| Jumlah belum dibaca (badge) | `GET /notifications/unread-count` |
| Tandai satu dibaca | `POST /notifications/{id}/read` |
| Tandai semua dibaca | `POST /notifications/read-all` |
| Kunci publik VAPID | `GET /push-subscriptions/public-key` |
| Simpan langganan push HP ini | `POST /push-subscriptions` |
| Hapus langganan push HP ini | `DELETE /push-subscriptions` |
| Kirim push uji | `POST /push-subscriptions/test` |

### `GET /notifications`

Notifikasi milik driver yang login, terbaru dulu, 20 per halaman (`?page=2` untuk berikutnya).

```json
{
  "data": [
    {
      "id": "9b2f3c1e-5d7a-4c8e-9f10-2a3b4c5d6e7f",
      "type": "service_request_approved",
      "title": "Pengajuan service disetujui",
      "description": "Pengajuan service KB 8082 CG tanggal 24/11/2026 di-approve oleh HENDRA.",
      "service_request_id": 12,
      "read": false,
      "created_at": "2026-11-24T09:12:00+07:00"
    }
  ],
  "current_page": 1,
  "last_page": 1,
  "per_page": 20,
  "total": 1,
  "unread_count": 1
}
```

- `id` berupa UUID (string).
- `type` bisa bertambah di masa depan; tampilkan ikon umum untuk nilai yang tidak dikenal.
- `service_request_id` bisa `null` untuk jenis notifikasi lain.

### `GET /notifications/unread-count`

```json
{ "unread_count": 3 }
```

Ringan, untuk badge lonceng/menu. Panggil saat aplikasi dibuka, saat kembali ke foreground, setelah menerima push, dan berkala (misalnya setiap 30 detik saat aplikasi terbuka).

### `POST /notifications/{id}/read` dan `POST /notifications/read-all`

Tanpa body, respons `204`. Notifikasi milik driver lain dibalas `404`.

## Push notification

### 1. Ambil kunci publik

`GET /push-subscriptions/public-key` → `{ "public_key": "BExample..." }`.
Jika `public_key` bernilai `null`, push belum diatur di server: sembunyikan toggle notifikasi push (halaman Notifikasi tetap bisa dipakai).

### 2. Berlangganan (dari tombol yang ditekan pengguna)

```js
const permission = await Notification.requestPermission();
if (permission !== 'granted') return;

const registration = await navigator.serviceWorker.ready;
const subscription = await registration.pushManager.subscribe({
  userVisibleOnly: true,
  applicationServerKey: urlBase64ToUint8Array(publicKey),
});

await fetch('/api/driver/push-subscriptions', {
  method: 'POST',
  headers: { Authorization: `Bearer ${token}`, 'Content-Type': 'application/json', Accept: 'application/json' },
  body: JSON.stringify(subscription.toJSON()), // { endpoint, keys: { p256dh, auth } }
});
```

- Respons `204`. Validasi gagal → `422` (misalnya endpoint bukan dari layanan push resmi).
- Mengirim ulang langganan yang sama aman (memperbarui baris). Jika HP yang sama dipakai login driver lain, langganannya pindah ke driver itu.
- Kirim ulang langganan setiap kali aplikasi dibuka dalam keadaan login (`registration.pushManager.getSubscription()`), karena browser kadang memperbarui endpoint.
- iPhone: push hanya bisa dipakai jika PWA sudah di-install ke Home Screen (iOS 16.4+), dan izin harus diminta dari tombol yang ditekan pengguna.

### 3. Berhenti berlangganan (matikan notifikasi atau logout)

```js
const subscription = await registration.pushManager.getSubscription();
if (subscription) {
  await fetch('/api/driver/push-subscriptions', {
    method: 'DELETE',
    headers: { Authorization: `Bearer ${token}`, 'Content-Type': 'application/json', Accept: 'application/json' },
    body: JSON.stringify({ endpoint: subscription.endpoint }),
  });
  await subscription.unsubscribe();
}
```

Saat logout, lakukan ini **sebelum** token dibuang, agar HP tidak lagi menerima notifikasi driver sebelumnya. Respons `204`.

### 4. Payload push (dibaca service worker)

```json
{
  "title": "Pengajuan service masuk",
  "body": "AMIRUDIN mengajukan service KB 8082 CG tanggal 24/11/2026. Menunggu approve.",
  "type": "service_request_submitted",
  "service_request_id": 12,
  "tag": "service_request_submitted-12"
}
```

Contoh service worker:

```js
self.addEventListener('push', (event) => {
  const data = event.data?.json() ?? {};
  event.waitUntil((async () => {
    await self.registration.showNotification(data.title ?? 'Fleet Driver', {
      body: data.body,
      tag: data.tag,
      icon: '/icons/icon-192.png',
      data,
    });
    // Beri tahu tab yang terbuka agar daftar & badge diperbarui
    const tabs = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    tabs.forEach((tab) => tab.postMessage({ type: 'push-received', payload: data }));
  })());
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const id = event.notification.data?.service_request_id;
  const url = id ? `/service/${id}` : '/notifikasi'; // sesuaikan dengan route PWA
  event.waitUntil(self.clients.openWindow(url));
});
```

Push tidak otomatis menandai notifikasi dibaca; tandai lewat `POST /notifications/{id}/read` saat pengguna membukanya dari halaman Notifikasi.

### `POST /push-subscriptions/test`

Kirim push uji langsung ke semua HP driver yang login (tanpa queue). Payload-nya `type: "test"` dan `service_request_id: null`.

```json
{ "sent": 1, "failed": 0, "expired": 0 }
```

`expired` = langganan yang sudah tidak berlaku dan langsung dihapus server.

## Error

| Kode | Arti |
|---|---|
| `401` | token tidak ada / tidak valid / driver belum aktif |
| `404` | notifikasi tidak ada atau milik driver lain |
| `422` | langganan push tidak valid, `{ "message": "...", "errors": { "endpoint": ["..."] } }` |
