# Navigation Structure
## Sistem Informasi Peminjaman Barang Laboratorium Kultur Jaringan

## Daftar Isi
1. [Admin Navigation](#admin-navigation)
2. [Peminjam Navigation (Publik)](#peminjam-navigation-publik)
3. [Route Mapping](#route-mapping)
4. [Access Control](#access-control)
5. [Navigation Flow](#navigation-flow)
6. [Responsive Design](#responsive-design)

---

## Admin Navigation

### Sidebar Structure (Authenticated & Role: Admin)

```
📊 DASHBOARD
├── Ringkasan inventaris dan transaksi aktif
└── Path: /admin/dashboard

📦 DATA BARANG
├── 1️⃣ Jenis Barang
│   ├── Daftar, tambah, edit, hapus kategori alat lab
│   └── Path: /admin/barang
├── 2️⃣ Unit & Kondisi
│   ├── Daftar unit fisik, status, kondisi
│   └── Path: /admin/unit
├── 3️⃣ Kategori
│   ├── Kelola kategori alat
│   └── Path: /admin/kategori
├── 4️⃣ Lokasi
│   ├── Kelola lokasi penyimpanan
│   └── Path: /admin/lokasi
└── 5️⃣ Cetak Label Barcode
    ├── Generate & print QR label massal
    └── Path: /admin/unit/label

👥 DATA PEMINJAM
├── Lihat semua data peminjam
├── Riwayat peminjaman per peminjam
├── Info keterlambatan
└── Path: /admin/peminjam

📋 TRANSAKSI
├── 1️⃣ Ajuan Peminjaman [Badge: Jumlah]
│   ├── Lihat, verifikasi, tolak ajuan
│   └── Path: /admin/ajuan
├── 2️⃣ Peminjaman Aktif
│   ├── Daftar peminjaman status dipinjam
│   └── Path: /admin/peminjaman
├── 3️⃣ Pengembalian
│   ├── Proses pengembalian barang
│   └── Path: /admin/pengembalian
└── 4️⃣ Riwayat Transaksi
    ├── Semua transaksi dengan filter
    └── Path: /admin/riwayat

📸 SCAN BARCODE
├── Pemindaian untuk serah terima & pengembalian
├── Mode: Serah | Kembali
└── Path: /admin/scan

📊 LAPORAN
├── 1️⃣ Transaksi
│   ├── Daftar peminjaman & status
│   ├── Filter: Tanggal, status
│   ├── Export: PDF, Excel
│   └── Path: /admin/laporan/peminjaman
├── 2️⃣ Pengembalian
│   ├── Daftar pengembalian & kondisi
│   ├── Filter: Tanggal, kondisi
│   ├── Export: PDF, Excel
│   └── Path: /admin/laporan/pengembalian
├── 3️⃣ Inventaris
│   ├── Status unit per lokasi
│   ├── Filter: Kategori, lokasi, status
│   ├── Export: PDF, Excel
│   └── Path: /admin/laporan/inventaris
├── 4️⃣ Keterlambatan
│   ├── Peminjam & peminjaman terlambat
│   ├── Filter: Tanggal, peminjam
│   ├── Export: PDF, Excel
│   └── Path: /admin/laporan/keterlambatan
└── 5️⃣ Statistik Pemakaian
    ├── Alat paling/jarang dipinjam
    ├── Jumlah transaksi per jenis
    ├── Export: PDF, Excel
    └── Path: /admin/laporan/statistik

⚙️ PENGATURAN
├── 1️⃣ Aturan Peminjaman
│   ├── Lama pinjam maks, unit maks
│   ├── Lama penangguhan
│   ├── Batas ambil
│   ├── Syarat peminjaman (TEXT)
│   ├── Template surat
│   ├── Estimasi peninjauan
│   └── Path: /admin/pengaturan/aturan
└── 2️⃣ Data Admin
    ├── Kelola akun admin lain
    ├── Tambah, edit, hapus admin
    ├── Jangan hapus diri sendiri
    ├── Minimal 1 admin aktif
    └── Path: /admin/pengaturan/admin

👤 PROFILE (Top Right)
├── Lihat profil, ganti password
├── Path: /profile
└── Logout
    └── Akses: Tombol di navbar

```

### Admin Routes & Endpoints

```php
// Routes prefix: /admin, middleware: auth + role:admin

// Dashboard
GET  /admin/dashboard                    → DashboardController@index

// Data Barang - Full CRUD
GET    /admin/kategori                   → KategoriController@index
POST   /admin/kategori                   → KategoriController@store
GET    /admin/kategori/{id}/edit         → KategoriController@edit
PATCH  /admin/kategori/{id}              → KategoriController@update
DELETE /admin/kategori/{id}              → KategoriController@destroy

GET    /admin/lokasi                     → LokasiController@index
POST   /admin/lokasi                     → LokasiController@store
GET    /admin/lokasi/{id}/edit           → LokasiController@edit
PATCH  /admin/lokasi/{id}                → LokasiController@update
DELETE /admin/lokasi/{id}                → LokasiController@destroy

GET    /admin/barang                     → BarangController@index
GET    /admin/barang/create              → BarangController@create
POST   /admin/barang                     → BarangController@store
GET    /admin/barang/{id}                → BarangController@show
GET    /admin/barang/{id}/edit           → BarangController@edit
PATCH  /admin/barang/{id}                → BarangController@update
DELETE /admin/barang/{id}                → BarangController@destroy

GET    /admin/unit                       → UnitBarangController@index
GET    /admin/unit/create                → UnitBarangController@create
POST   /admin/unit                       → UnitBarangController@store
GET    /admin/unit/{id}/edit             → UnitBarangController@edit
PATCH  /admin/unit/{id}                  → UnitBarangController@update
DELETE /admin/unit/{id}                  → UnitBarangController@destroy
GET    /admin/unit/label                 → QrController@label
GET    /admin/unit/{id}/qr               → QrController@unit

// Data Peminjam
GET    /admin/peminjam                   → PeminjamController@index
GET    /admin/peminjam/{id}              → PeminjamController@show
GET    /admin/peminjam/{id}/edit         → PeminjamController@edit
PATCH  /admin/peminjam/{id}              → PeminjamController@update
DELETE /admin/peminjam/{id}              → PeminjamController@destroy

// Transaksi
GET    /admin/ajuan                      → AjuanController@index
POST   /admin/ajuan/{peminjaman}/setujui → AjuanController@setujui
POST   /admin/ajuan/{peminjaman}/tolak   → AjuanController@tolak

GET    /admin/peminjaman                 → PeminjamanController@index
GET    /admin/peminjaman/{peminjaman}    → PeminjamanController@show
GET    /admin/peminjaman/{peminjaman}/serah
                                         → PeminjamanController@serahForm
POST   /admin/peminjaman/{peminjaman}/serah
                                         → PeminjamanController@serahkan
GET    /admin/peminjaman/{peminjaman}/bukti
                                         → PeminjamanController@bukti
GET    /admin/peminjaman/{peminjaman}/surat
                                         → PeminjamanController@surat

GET    /admin/pengembalian               → PengembalianController@index
GET    /admin/pengembalian/{peminjaman}  → PengembalianController@create
POST   /admin/pengembalian/{peminjaman}  → PengembalianController@store

GET    /admin/riwayat                    → RiwayatController@index

// Scan
GET    /admin/scan                       → ScanController@index
POST   /admin/scan/cari                  → ScanController@cari
POST   /admin/scan/cek-unit              → ScanController@cekUnit

// Laporan
GET    /admin/laporan                    → LaporanController@index
GET    /admin/laporan/{jenis}            → LaporanController@show
       jenis: peminjaman, pengembalian, inventaris, keterlambatan, statistik

// Pengaturan
GET    /admin/pengaturan/aturan          → PengaturanController@edit
PUT    /admin/pengaturan/aturan          → PengaturanController@update

GET    /admin/pengaturan/admin           → AkunAdminController@index
GET    /admin/pengaturan/admin/create    → AkunAdminController@create
POST   /admin/pengaturan/admin           → AkunAdminController@store
GET    /admin/pengaturan/admin/{id}/edit → AkunAdminController@edit
PATCH  /admin/pengaturan/admin/{id}      → AkunAdminController@update
DELETE /admin/pengaturan/admin/{id}      → AkunAdminController@destroy

// Profile
GET    /profile                          → ProfileController@edit
PATCH  /profile                          → ProfileController@update
```

---

## Peminjam Navigation (Publik)

### Navbar Structure (Tanpa Login)

```
🏠 Navbar (Responsif)
├── 🏷️ Logo Lab (Linkage ke beranda)
├── 📌 Navigasi Publik
│   ├── 📚 Katalog Barang
│   │   └── Path: / (Beranda dengan katalog)
│   ├── 📋 Ajukan Peminjaman
│   │   └── Path: /ajuan
│   ├── 🔍 Cek Status Peminjaman
│   │   └── Path: /status
│   └── 🔐 Login Admin
│       └── Path: /login
├── ☰ Menu Mobile (Hamburger)
│   └── Collapse menu di <640px
└── 📱 Responsif
    ├── HP: 2 kolom katalog, laci filter
    ├── Tablet: Sidebar filter, 2-3 kolom
    └── Desktop: Sidebar + 3-4 kolom
```

### Peminjam Routes & Endpoints

```php
// Routes prefix: peminjam.*, public (tanpa middleware auth)

// Katalog & Ketersediaan
GET  /                                   → KatalogController@index
     (Halaman beranda + katalog barang)
GET  /katalog/{barang}                   → KatalogController@show
     (Detail alat lab)
GET  /ketersediaan                       → KetersediaanController@index
     (AJAX check ketersediaan per tanggal)

// Ajuan Peminjaman
GET  /ajuan                              → AjuanController@create
POST /ajuan                              → AjuanController@store
     (middleware: throttle:10,1)
GET  /ajuan/template-surat               → AjuanController@templateSurat
     (Download template surat)

// Cek Status
GET  /status                             → StatusController@form
     (Form input kode PJM + NIM)
POST /status                             → StatusController@cek
     (middleware: throttle:10,1)
GET  /status/{kode}                      → StatusController@show
     (Tampilkan status detail)
GET  /status/{kode}/batal                → StatusController@konfirmasiBatal
     (middleware: signed)
     (Halaman konfirmasi pembatalan)
POST /status/{kode}/batal                → StatusController@batal
     (middleware: throttle:10,1)
     (Eksekusi pembatalan)
```

### Peminjam Pages

#### 1. Beranda (/) - Katalog Barang

**URL**: `/`  
**Method**: GET  
**Konten**:
- Hero section dengan gradasi biru + ilustrasi lab
- Fitur sistem (ikon + teks, tanpa kotak)
- Pita aturan & cek status (satu pita gradasi)
- Katalog barang dengan filter sidebar (kiri)
- Footer gradasi

**Filter Sidebar**:
- Cari nama/kode barang
- Cek tanggal ketersediaan (mulai–selesai)
- Hanya yang tersedia (checkbox)
- Kategori (multi-select)
- Lokasi (multi-select)
- Paling Sering Dipinjam (top 3)

**Grid**: 9 alat/halaman (paginated)

---

#### 2. Detail Alat (/katalog/{barang})

**URL**: `/katalog/{id}`  
**Method**: GET  
**Konten**:
- Foto alat (ukuran besar)
- Nama, kode, kategori, lokasi
- Deskripsi lengkap
- Jumlah unit tersedia
- Tombol "Ajukan Peminjaman" (ke form /ajuan)
- Related items (alat sejenis)

---

#### 3. Form Ajuan Peminjaman (/ajuan)

**URL**: `/ajuan`  
**Method**: GET / POST  
**Form Sections**:

**1️⃣ Info Alur**
- Kotak info: "Surat peminjaman wajib…"
- Tombol "Buka Template Surat"
- Info: "Estimasi peninjauan maksimal N hari kerja"

**2️⃣ Identitas Peminjam**
- Nama (required, max 100)
- NIM/NIP (required, format, cek terdaftar)
- Email (required, cocok dengan NIM jika terdaftar)
- No. HP (required)
- Unit/Departemen (required, max 100)

**3️⃣ Pilih Barang & Jumlah**
- Dropdown / Multi-select barang (max 3 unit)
- Input jumlah per barang

**4️⃣ Tanggal & Tujuan**
- Tanggal pinjam (date picker, >= hari ini)
- Tanggal rencana kembali (date picker, <= tanggal_pinjam + 7)
- Tujuan peminjaman (required, textarea, max 500)

**5️⃣ Upload Surat**
- File input: PDF / DOC / DOCX (required, maks 4MB)

**6️⃣ Checklist Setuju Syarat**
- Tampilkan syarat peminjaman (dari pengaturan)
- Checkbox: "Saya setuju dengan syarat & ketentuan"

**Validasi**:
- Form Request: Peminjam\AjuanRequest
- Throttle: 10/menit
- Honeypot: field "website" (cegah bot)

**Submit**:
- POST /ajuan
- Response: Redirect ke /status/{kode} + flash pesan + tampilkan kode PJM + QR

---

#### 4. Halaman Cek Status (/status)

**URL**: `/status`  
**Method**: GET / POST  
**Konten**:

**Form Input** (POST /status):
- Kode PJM (text, format: PJM-YYYYMMDD-XXX)
- NIM/NIP peminjam (text)
- Tombol "Cek Status"
- Validasi: Throttle 10/menit, honeypot

**Hasil** (GET /status/{kode}):
- Panel status peminjaman:
  - Kode PJM + QR (tampilkan & tombol download)
  - Identitas peminjam
  - Daftar barang & unit diserahkan
  - Tanggal pinjam & rencana kembali
  - Status current + badge warna
  - Tanggal diserahkan (jika dipinjam)
  - Tanggal dikembalikan (jika selesai)
  - Info penangguhan (jika terlambat)
- Tombol aksi:
  - "Batalkan Peminjaman" (jika status menunggu/disetujui belum diambil)
  - "Cetak Bukti (PDF)" (jika status disetujui/dipinjam)

---

#### 5. Konfirmasi Pembatalan (/status/{kode}/batal)

**URL**: `/status/{kode}/batal`  
**Method**: GET / POST  
**Middleware**: signed (tautan dari email)  
**Konten**:

**GET** (Tampilkan Konfirmasi):
- Pesan: "Yakin batalkan peminjaman?"
- Detail peminjaman:
  - Kode PJM
  - Daftar barang
  - Tanggal pinjam/kembali
  - Status current
- Tombol:
  - "Batalkan" (POST)
  - "Kembali ke Status" (GET /status/{kode})

**POST** (Eksekusi Pembatalan):
- Validasi status = menunggu / disetujui
- Update status → dibatalkan
- Redirect /status/{kode} + flash pesan

---

#### 6. Template Surat (GET /ajuan/template-surat)

**URL**: `/ajuan/template-surat`  
**Method**: GET  
**Response**: Download file template DOCX / PDF

---

### Halaman Publik Views

```
resources/views/peminjam/
├── layouts/
│   └── app.blade.php          (Navbar publik, footer)
├── katalog/
│   ├── index.blade.php        (Beranda + katalog)
│   └── show.blade.php         (Detail alat)
├── ajuan/
│   ├── create.blade.php       (Form 6 section)
│   └── success.blade.php      (Tampilkan kode + QR)
├── status/
│   ├── form.blade.php         (Cek status)
│   ├── show.blade.php         (Detail status)
│   └── batal.blade.php        (Konfirmasi pembatalan)
└── components/
    ├── x-kartu-alat.blade.php          (Kartu katalog)
    ├── x-detail-peminjaman.blade.php   (Panel status)
    └── x-ikon-alat.blade.php           (Ikon kategori)
```

---

## Route Mapping

### Ringkasan Semua Routes

| Method | Path | Deskripsi | Auth | Role |
|--------|------|-----------|------|------|
| **PEMINJAM (Publik)** | | | | |
| GET | / | Katalog barang | ✗ | - |
| GET | /katalog/{id} | Detail alat | ✗ | - |
| GET | /ketersediaan | AJAX ketersediaan | ✗ | - |
| GET | /ajuan | Form ajuan | ✗ | - |
| POST | /ajuan | Submit ajuan | ✗ | - |
| GET | /ajuan/template-surat | Download template | ✗ | - |
| GET | /status | Form cek status | ✗ | - |
| POST | /status | Cek status | ✗ | - |
| GET | /status/{kode} | Lihat status detail | ✗ | - |
| GET | /status/{kode}/batal | Konfirmasi batal | ✗ | - |
| POST | /status/{kode}/batal | Eksekusi batal | ✗ | - |
| **ADMIN** | | | | |
| GET | /dashboard | Dashboard | ✓ | admin |
| GET | /admin/kategori | Daftar kategori | ✓ | admin |
| GET | /admin/kategori/create | Form tambah | ✓ | admin |
| POST | /admin/kategori | Simpan | ✓ | admin |
| GET | /admin/kategori/{id}/edit | Form edit | ✓ | admin |
| PATCH | /admin/kategori/{id} | Update | ✓ | admin |
| DELETE | /admin/kategori/{id} | Hapus | ✓ | admin |
| (sama untuk lokasi, barang, unit, peminjam) | | | | |
| GET | /admin/unit/label | Halaman cetak label | ✓ | admin |
| GET | /admin/unit/{id}/qr | QR code unit | ✓ | admin |
| GET | /admin/ajuan | Daftar ajuan | ✓ | admin |
| POST | /admin/ajuan/{id}/setujui | Setujui ajuan | ✓ | admin |
| POST | /admin/ajuan/{id}/tolak | Tolak ajuan | ✓ | admin |
| GET | /admin/peminjaman | Daftar peminjaman | ✓ | admin |
| GET | /admin/peminjaman/{id} | Detail peminjaman | ✓ | admin |
| GET | /admin/peminjaman/{id}/bukti | Download bukti PDF | ✓ | admin |
| GET | /admin/peminjaman/{id}/surat | Lihat surat | ✓ | admin |
| GET | /admin/peminjaman/{id}/serah | Form serah | ✓ | admin |
| POST | /admin/peminjaman/{id}/serah | Submit serah | ✓ | admin |
| GET | /admin/pengembalian | Daftar pengembalian | ✓ | admin |
| GET | /admin/pengembalian/{id} | Form pengembalian | ✓ | admin |
| POST | /admin/pengembalian/{id} | Submit pengembalian | ✓ | admin |
| GET | /admin/riwayat | Riwayat transaksi | ✓ | admin |
| GET | /admin/scan | Halaman scan QR | ✓ | admin |
| POST | /admin/scan/cari | AJAX cari kode | ✓ | admin |
| POST | /admin/scan/cek-unit | AJAX cek unit | ✓ | admin |
| GET | /admin/laporan | Index laporan | ✓ | admin |
| GET | /admin/laporan/{jenis} | Lihat laporan | ✓ | admin |
| GET | /admin/pengaturan/aturan | Edit aturan | ✓ | admin |
| PUT | /admin/pengaturan/aturan | Update aturan | ✓ | admin |
| GET | /admin/pengaturan/admin | Daftar admin | ✓ | admin |
| GET | /admin/pengaturan/admin/create | Form tambah admin | ✓ | admin |
| POST | /admin/pengaturan/admin | Simpan admin | ✓ | admin |
| GET | /admin/pengaturan/admin/{id}/edit | Form edit admin | ✓ | admin |
| PATCH | /admin/pengaturan/admin/{id} | Update admin | ✓ | admin |
| DELETE | /admin/pengaturan/admin/{id} | Hapus admin | ✓ | admin |
| GET | /profile | Edit profil | ✓ | admin |
| PATCH | /profile | Update profil | ✓ | admin |
| **AUTH** | | | | |
| GET | /login | Form login | ✗ | - |
| POST | /login | Submit login | ✗ | - |
| POST | /logout | Logout | ✓ | - |

---

## Access Control

### Middleware & Policy

#### 1. Middleware: `role:admin`

```php
// app/Http/Middleware/EnsureUserHasRole.php
protected function allowed(Request $request, string ...$roles): bool {
    return $request->user()?->role->in($roles);
    // Jika role tidak cocok → 403 Forbidden
}

// Routes:
Route::middleware(['auth', 'role:admin'])->group(...)
```

**Routes Protected**:
- `/admin/*` (semua route admin)
- `/dashboard` (redirect ke `/admin/dashboard`)

#### 2. Throttling

```php
// Routes:
Route::post('/ajuan')    ->middleware('throttle:10,1')    // 10 per menit
Route::post('/status')   ->middleware('throttle:10,1')    // 10 per menit
Route::get('/ketersediaan')->middleware('throttle:60,1')  // 60 per menit
```

#### 3. Signed URLs

```php
// Email pembatalan:
URL::temporarySignedRoute(
    'peminjam.status.batal.konfirmasi',
    now()->addDays(tanggal_rencana_kembali - hari_ini),
    ['kode' => $peminjaman->kode_peminjaman]
)

// Middleware: signed (di route definition)
Route::get('/status/{kode}/batal', ...)->middleware('signed')
```

#### 4. Status Akun

```php
// Middleware di AppServiceProvider atau kernel:
// User status = nonaktif → logout otomatis (di controller)
// Cek di AjuanRequest & PeminjamanService::ajukan()
```

---

## Navigation Flow

### Flow Diagram: Peminjam (Publik)

```
START
  ↓
[Buka / - Beranda]
  ├─ Lihat hero + fitur
  ├─ Scroll ke katalog
  ├─ Lihat kartu alat (grid 9/halaman)
  │   ├─ Klik kartu → /katalog/{id} [Detail]
  │   │   ├─ Lihat foto, deskripsi lengkap
  │   │   └─ Klik "Ajukan Peminjaman"
  │   │       ↓
  │   │   [/ajuan - Form Ajuan]
  │   │       ├─ Isi identitas, barang, tanggal
  │   │       ├─ Upload surat
  │   │       ├─ Check syarat
  │   │       └─ Submit
  │   │           ├─ ✓ POST /ajuan → Berhasil
  │   │           │   ↓
  │   │           │  [Tampilkan Kode PJM + QR]
  │   │           │  "Simpan kode untuk cek status"
  │   │           │  "Email terkirim"
  │   │           └─ Redirect ke /status/{kode}
  │   │
  │   │           ✗ Error
  │   │           └─ Tampilkan error message
  │   │               ↓ Fix & resubmit
  │   │
  │   └─ Filter sidebar: cari, kategori, lokasi, ketersediaan
  │       └─ Update katalog real-time
  │
  ├─ Klik "Cek Status" (navbar)
  │   ↓
  │  [/status - Form Cek Status]
  │   ├─ Input kode PJM + NIM
  │   ├─ POST /status
  │   ├─ ✓ Redirect /status/{kode}
  │   │   ↓
  │   │  [Detail Status]
  │   │   ├─ Lihat status peminjaman
  │   │   ├─ Download bukti (PDF)
  │   │   └─ Batalkan (jika disetujui belum diambil)
  │   │       ├─ Klik "Batalkan"
  │   │       │   ↓
  │   │       │  [/status/{kode}/batal - Konfirmasi]
  │   │       │   ├─ Pesan konfirmasi
  │   │       │   ├─ Tombol "Batalkan"
  │   │       │   │   └─ POST /status/{kode}/batal
  │   │       │   │       ↓
  │   │       │   │      [Redirect /status/{kode}]
  │   │       │   │       "Pembatalan berhasil"
  │   │       │   └─ Tombol "Kembali"
  │   │       │       └─ GET /status/{kode}
  │   │       └─ Tautan email bertanda tangan
  │   │           └─ GET /status/{kode}/batal
  │   │               ↓ Verifikasi signature
  │   │               Tampilkan konfirmasi
  │   │
  │   └─ ✗ Error / Tidak ditemukan
  │       └─ Pesan error "Kode atau NIM tidak cocok"
  │           ↓ Coba lagi
  │
  └─ Klik "Ajukan Peminjaman" (navbar)
      └─ Direct ke [/ajuan - Form Ajuan] ↑
         (sama dengan flow di atas)

END - Peminjam keluar atau refresh halaman
```

### Flow Diagram: Admin (Authenticated)

```
START [/login]
  ↓
[Input email & password]
  ├─ ✓ Auth berhasil
  │   ├─ Redirect /dashboard
  │   └─ Sidebar muncul
  │
  └─ ✗ Auth gagal
      └─ Error message, retry

[/admin/dashboard - Dashboard]
  ├─ Statistik inventaris
  ├─ Transaksi aktif
  └─ Shortcut ke menu utama
      ↓

[/admin/ajuan - Daftar Ajuan] [Badge: Jumlah]
  ├─ Filter: status, tanggal, peminjam
  ├─ Klik detail ajuan
  │   ↓
  │  [Halaman Detail Ajuan]
  │   ├─ Lihat identitas, surat, barang, riwayat
  │   ├─ Panel verifikasi (checklist)
  │   ├─ Tombol "Setujui"
  │   │   ├─ POST /admin/ajuan/{id}/setujui
  │   │   ├─ ✓ Ajuan disetujui
  │   │   │   ├─ Email peminjam + bukti PDF
  │   │   │   ├─ Redirect /admin/peminjaman
  │   │   │   └─ Flash: "Ajuan disetujui"
  │   │   └─ ✗ Ketersediaan berubah
  │   │       └─ Error: "Barang sudah tidak tersedia"
  │   │
  │   └─ Tombol "Tolak"
  │       ├─ Form alasan (wajib)
  │       ├─ POST /admin/ajuan/{id}/tolak
  │       ├─ Email peminjam + alasan
  │       └─ Redirect /admin/ajuan

[/admin/peminjaman - Peminjaman Aktif] [status: dipinjam]
  ├─ Filter: peminjam, barang, tanggal
  ├─ Klik detail
  │   ├─ Lihat barang & unit diserahkan
  │   ├─ Tombol "Cetak Bukti (PDF)"
  │   ├─ Tombol "Lihat Surat"
  │   └─ (Jika belum diserahkan)
  │       └─ Tombol "Serah Terima" → /admin/peminjaman/{id}/serah

[/admin/scan - Halaman Scan QR]
  ├─ Pilih mode: Serah | Kembali
  │
  ├─ Mode: Serah Terima
  │   ├─ Input kamera atau scanner USB
  │   ├─ Langkah 1: Scan QR kode peminjaman
  │   │   ├─ POST /admin/scan/cari → JSON
  │   │   ├─ ✓ Peminjaman ditemukan
  │   │   │   ├─ Tampilkan info
  │   │   │   └─ Focus ke input unit
  │   │   └─ ✗ Error: QR tidak dikenal, etc
  │   │
  │   ├─ Langkah 2: Scan QR unit (loop)
  │   │   ├─ POST /admin/scan/cek-unit → JSON
  │   │   ├─ ✓ Unit OK → Tambah ke daftar
  │   │   └─ ✗ Error: jenis tidak cocok, etc
  │   │
  │   └─ Langkah 3: Selesaikan
  │       ├─ Cocokkan KTP asli
  │       ├─ POST /admin/peminjaman/{id}/serahkan
  │       ├─ ✓ Serah terima berhasil
  │       │   ├─ Status → dipinjam
  │       │   ├─ Email peminjam
  │       │   └─ Reset form
  │       └─ ✗ Error
  │
  └─ Mode: Pengembalian
      ├─ Scan QR unit dikembalikan
      │   ├─ POST /admin/scan/cari → JSON
      │   ├─ ✓ Unit dipinjam ditemukan
      │   │   ├─ Tampilkan info peminjaman
      │   │   └─ Focus ke form kondisi
      │   └─ ✗ Error
      │
      └─ Isi form kondisi & submit
          ├─ POST /admin/pengembalian/{peminjaman_id}.store
          ├─ ✓ Pengembalian dicatat
          │   ├─ Update status unit
          │   ├─ Hitung keterlambatan
          │   ├─ Email peminjam
          │   └─ Reset form (siap scan unit lain)
          └─ ✗ Error

[/admin/laporan - Daftar Laporan]
  ├─ Peminjaman (PDF, Excel, preview)
  ├─ Pengembalian
  ├─ Inventaris
  ├─ Keterlambatan
  └─ Statistik Pemakaian
      ├─ Filter: tanggal mulai - selesai
      ├─ Export: PDF / Excel
      └─ Download file

[/admin/pengaturan/aturan - Pengaturan Aturan]
  ├─ Form edit:
  │   ├─ Lama pinjam maks (hari)
  │   ├─ Unit maks per ajuan
  │   ├─ Lama penangguhan (hari)
  │   ├─ Batas ambil (hari)
  │   ├─ Syarat peminjaman (TEXT)
  │   ├─ Upload template surat
  │   └─ Estimasi peninjauan (hari)
  ├─ PUT /admin/pengaturan/aturan
  └─ Flash: "Aturan diperbarui"

[/admin/pengaturan/admin - Kelola Admin]
  ├─ Daftar akun admin
  ├─ Tombol "Tambah Admin"
  │   ├─ GET /admin/pengaturan/admin/create
  │   └─ Form: nama, email, password
  ├─ Klik admin → edit
  │   ├─ GET /admin/pengaturan/admin/{id}/edit
  │   ├─ PATCH /admin/pengaturan/admin/{id}
  │   └─ Flash: "Admin diperbarui"
  └─ Tombol "Hapus"
      ├─ Cek: tidak boleh hapus diri sendiri
      ├─ Cek: minimal 1 admin aktif
      ├─ DELETE /admin/pengaturan/admin/{id}
      └─ Flash: "Admin dihapus"

[/profile - Edit Profil]
  ├─ Lihat email, password
  ├─ Ganti password (opsional)
  ├─ PATCH /profile
  └─ Flash: "Profil diperbarui"

[Tombol Logout (navbar)]
  └─ POST /logout → Redirect /login

END - Admin logout
```

---

## Responsive Design

### Breakpoints (Tailwind CSS)

```css
/* Referensi dari tailwind.config.js */
- sm: 640px   /* Tablet portrait */
- md: 768px   /* Tablet landscape */
- lg: 1024px  /* Desktop kecil */
- xl: 1280px  /* Desktop besar */
- 2xl: 1536px /* Desktop sangat besar */
```

### Layout Responsif: Beranda & Katalog

#### **HP Tegak (<640px)**
- Navbar: logo + hamburger
- Menu: Kolaps ke laci (drawer) di kiri/atas
- Filter sidebar: Tombol "Filter" → Modal/Laci
- Katalog: 2 kolom
- Kartu alat: ukuran ringkas
- Footer: 1 kolom

#### **Tablet (640px - 1024px)**
- Navbar: Logo + menu inline
- Filter sidebar: Lihat langsung (kiri)
- Katalog: 2-3 kolom (768px → 3)
- Padding: sedang
- Footer: 2-3 kolom

#### **Desktop (1024px+)**
- Navbar: Logo + menu inline + profile
- Filter sidebar: Lebar penuh di kiri
- Katalog: 3-4 kolom (1280px → 4)
- Padding: besar
- Footer: 4+ kolom

### Admin Sidebar

#### **HP Tegak (<640px)**
- Sidebar: Kolaps, tombol hamburger
- Content: Full width
- Tabel: Scroll horizontal (di card)

#### **Tablet & Desktop**
- Sidebar: Lihat langsung (lebar tetap ~200px)
- Content: Flexible, adjust ke sisa lebar
- Tabel: Responsive, tidak perlu scroll

### Form & Input

**Responsive Input**:
- Font: `clamp(14px, 2vw, 16px)` untuk readability
- Padding: `clamp(0.5rem, 2vw, 1rem)`
- Mobile first: stacked form, desktop inline

**Kartu (Card)**:
```css
grid { repeat(auto-fit, minmax(min(100%, 20rem), 1fr)) }
```
- Fleksibel, tidak ada scroll di 360px
- Responsif ke ukuran container

### Komponen Responsif

#### **x-kartu-alat** (Katalog)
```
HP:    2 kolom, ukuran ringkas
Tablet: 2-3 kolom
Desktop: 3-4 kolom
```

#### **Navbar**
```
HP:    Logo + hamburger (menu kolaps)
Desktop: Logo + menu inline + profile
```

#### **Sidebar Admin**
```
HP:    Kolaps (drawer dengan hamburger)
Desktop: Lihat langsung
```

---

## Navigation UX Tips

### 1. Visual Indicators

- **Active Menu**: Highlight & ikon aktif di sidebar admin
- **Badge Count**: Jumlah pending di menu (mis. "Ajuan Peminjaman [5]")
- **Status Badge**: Warna per status (menunggu, disetujui, ditolak, dipinjam, selesai)
- **Flash Messages**: Success (hijau), error (merah), info (biru)

### 2. Breadcrumb

**Admin**:
```
Dashboard > Data Barang > Jenis Barang > Edit
Admin > Ajuan Peminjaman > Detail > Setujui
```

**Peminjam**:
```
Beranda > Katalog > Detail Alat > Ajuan
Status > Detail > Batalkan > Konfirmasi
```

### 3. Form Navigation

- **Multi-Step Form** (Ajuan):
  - Progress indicator: Section 1/6, 2/6, ..., 6/6
  - Next/Prev buttons atau scrollable
  - Scroll-to-top saat pindah section

- **Modal/Dialog**:
  - Close button (X) di kanan atas
  - Escape key → close (opsional)

### 4. Error & Success Feedback

- **Error**: Toast/Alert merah, dismissible
- **Success**: Flash message hijau, auto-dismiss (3s)
- **Validation**: Error message di bawah input + highlight input merah
- **Loading**: Spinner/skeleton saat proses

### 5. Navigation Performance

- **Lazy Load**: Katalog paginated (9 per halaman)
- **AJAX**: Sidebar filter, cek ketersediaan (tanpa full refresh)
- **Preload**: Link prefetch ke halaman sering dikunjungi
- **Cache**: Static assets (CSS, JS) di browser cache (long expires)

---

**Versi**: 1.0  
**Tanggal**: 14 Desember 2026  
**Mitra**: Laboratorium Kultur Jaringan, Sekolah Vokasi IPB University
