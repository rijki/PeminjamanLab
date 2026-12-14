# Entity Relationship Diagram (ERD)
## Sistem Informasi Peminjaman Barang Laboratorium Kultur Jaringan

### Diagram Relasi Tabel

```mermaid
erDiagram
    users ||--o{ peminjaman : "mengajukan"
    users ||--o{ peminjaman_verified : "memverifikasi"
    kategori ||--o{ barang : "memiliki"
    lokasi ||--o{ unit_barang : "menyimpan"
    barang ||--o{ unit_barang : "memiliki_unit"
    barang ||--o{ peminjaman_detail : "tercantum_dalam"
    peminjaman ||--o{ peminjaman_detail : "berisi"
    peminjaman ||--o{ peminjaman_unit : "mencakup"
    unit_barang ||--o{ peminjaman_unit : "dipinjam_melalui"

    users {
        ulid id PK
        string name
        string email
        string password "nullable - peminjam tanpa password"
        enum role "admin, peminjam"
        string nomor_identitas "NIM/NIP"
        string unit "Departemen/Unit"
        string no_hp
        enum status "aktif, nonaktif"
        timestamps created_at
        timestamps updated_at
    }

    kategori {
        ulid id PK
        string nama
        timestamps created_at
        timestamps updated_at
    }

    lokasi {
        ulid id PK
        string nama
        text keterangan "nullable"
        timestamps created_at
        timestamps updated_at
    }

    barang {
        ulid id PK
        ulid kategori_id FK
        string kode "unik, prefix unit"
        string nama
        text deskripsi "nullable"
        string foto "nullable, path storage"
        timestamps created_at
        timestamps updated_at
    }

    unit_barang {
        ulid id PK
        ulid barang_id FK
        ulid lokasi_id FK
        string kode_unit "unik, isi QR - contoh PRJ-001"
        enum kondisi "baik, rusak, hilang"
        enum status "tersedia, dipinjam, perbaikan, hilang"
        date tanggal_perolehan "nullable"
        timestamps created_at
        timestamps updated_at
    }

    peminjaman {
        ulid id PK
        string kode_peminjaman "unik, format PJM-YYYYMMDD-XXX"
        ulid user_id FK "peminjam"
        string tujuan
        string surat_peminjaman "path file, disk private"
        date tanggal_pinjam
        date tanggal_rencana_kembali
        enum status "menunggu, disetujui, ditolak, dipinjam, selesai, dibatalkan, kedaluwarsa"
        text alasan_penolakan "nullable"
        ulid diverifikasi_oleh FK "admin, nullable"
        timestamp diverifikasi_pada "nullable"
        timestamp diserahkan_pada "nullable"
        timestamps created_at
        timestamps updated_at
    }

    peminjaman_detail {
        ulid id PK
        ulid peminjaman_id FK
        ulid barang_id FK
        integer jumlah
        timestamps created_at
        timestamps updated_at
    }

    peminjaman_unit {
        ulid id PK
        ulid peminjaman_id FK
        ulid unit_barang_id FK
        timestamp dikembalikan_pada "nullable"
        enum kondisi_kembali "nullable - baik, rusak, hilang"
        integer hari_terlambat "default 0"
        text catatan "nullable"
        timestamps created_at
        timestamps updated_at
    }

    pengaturan {
        ulid id PK
        string key "unik"
        text value
        timestamps created_at
        timestamps updated_at
    }

    notifications {
        uuid id PK
        string type
        morphs notifiable "user_id"
        text data
        timestamp read_at "nullable"
        timestamps created_at
        timestamps updated_at
    }

    peminjaman_verified {
        ulid id PK
        string placeholder "relasi ke users.diverifikasi_oleh"
    }
```

### Keterangan Relasi

#### 1. users → peminjaman (1:N)
- Satu peminjam dapat mengajukan banyak peminjaman
- Foreign key: `peminjaman.user_id`

#### 2. users → peminjaman (1:N - verifikasi)
- Satu admin dapat memverifikasi banyak ajuan
- Foreign key: `peminjaman.diverifikasi_oleh`

#### 3. kategori → barang (1:N)
- Satu kategori memiliki banyak jenis barang
- Foreign key: `barang.kategori_id`

#### 4. lokasi → unit_barang (1:N)
- Satu lokasi menyimpan banyak unit barang
- Foreign key: `unit_barang.lokasi_id`

#### 5. barang → unit_barang (1:N)
- Satu jenis barang memiliki banyak unit fisik
- Foreign key: `unit_barang.barang_id`

#### 6. peminjaman → peminjaman_detail (1:N)
- Satu peminjaman berisi banyak jenis barang
- Foreign key: `peminjaman_detail.peminjaman_id`

#### 7. barang → peminjaman_detail (1:N)
- Satu jenis barang dapat tercantum dalam banyak peminjaman
- Foreign key: `peminjaman_detail.barang_id`

#### 8. peminjaman → peminjaman_unit (1:N)
- Satu peminjaman mencakup banyak unit fisik yang diserahkan
- Foreign key: `peminjaman_unit.peminjaman_id`

#### 9. unit_barang → peminjaman_unit (1:N)
- Satu unit fisik dapat dipinjam berkali-kali (berbeda waktu)
- Foreign key: `peminjaman_unit.unit_barang_id`

### Enum Types

#### Peran (users.role)
```php
enum Peran: string {
    case ADMIN = 'admin';
    case PEMINJAM = 'peminjam';
}
```

#### StatusAkun (users.status)
```php
enum StatusAkun: string {
    case AKTIF = 'aktif';
    case NONAKTIF = 'nonaktif';
}
```

#### StatusPeminjaman (peminjaman.status)
```php
enum StatusPeminjaman: string {
    case MENUNGGU = 'menunggu';        // Ajuan baru
    case DISETUJUI = 'disetujui';      // Disetujui admin, belum diambil
    case DITOLAK = 'ditolak';          // Ditolak admin
    case DIPINJAM = 'dipinjam';        // Sudah diserahkan
    case SELESAI = 'selesai';          // Semua unit dikembalikan
    case DIBATALKAN = 'dibatalkan';    // Dibatalkan peminjam
    case KEDALUWARSA = 'kedaluwarsa';  // Tidak diambil dalam batas waktu
}
```

#### StatusUnit (unit_barang.status)
```php
enum StatusUnit: string {
    case TERSEDIA = 'tersedia';
    case DIPINJAM = 'dipinjam';
    case PERBAIKAN = 'perbaikan';
    case HILANG = 'hilang';
}
```

#### KondisiUnit (unit_barang.kondisi & peminjaman_unit.kondisi_kembali)
```php
enum KondisiUnit: string {
    case BAIK = 'baik';
    case RUSAK = 'rusak';
    case HILANG = 'hilang';
}
```

### Pengaturan Sistem (pengaturan.key)

Konfigurasi dinamis yang dapat diubah admin:

| Key | Deskripsi | Default |
|-----|-----------|---------|
| `lama_pinjam_maks` | Lama maksimal peminjaman (hari) | 7 |
| `unit_maks_per_ajuan` | Jumlah maksimal unit per ajuan | 3 |
| `lama_penangguhan_hari` | Lama penangguhan setelah terlambat (hari) | 7 |
| `batas_ambil_hari` | Batas waktu pengambilan setelah disetujui (hari) | 1 |
| `syarat_peminjaman` | Syarat & ketentuan peminjaman (TEXT) | - |
| `template_surat` | Path template surat peminjaman | - |
| `estimasi_peninjauan_hari` | Estimasi waktu peninjauan ajuan (hari) | 2 |

### Catatan Desain Database

1. **Primary Key ULID**: Semua tabel aplikasi menggunakan ULID (26 karakter) kecuali `notifications` (UUID Laravel bawaan)

2. **Peminjam Tanpa Login**: 
   - User dengan role `peminjam` tidak memiliki password
   - Identifikasi lewat `nomor_identitas` (NIM/NIP)
   - Email untuk notifikasi

3. **Soft Delete**: Tidak digunakan - data historis dijaga dengan status

4. **Timestamps**: Semua tabel memiliki `created_at` dan `updated_at`

5. **Storage**:
   - `barang.foto`: disk `public` (barang/{KODE}.jpg)
   - `peminjaman.surat_peminjaman`: disk `local` private (surat/)

6. **Kode Unik**:
   - `barang.kode`: Prefix untuk unit (contoh: PRJ, MKR, PHM)
   - `unit_barang.kode_unit`: Format PREFIX-NNN (contoh: PRJ-001)
   - `peminjaman.kode_peminjaman`: Format PJM-YYYYMMDD-XXX

7. **Kalkulasi Keterlambatan**:
   - `hari_terlambat` disimpan saat pengembalian
   - Formula: `max(0, tanggal_kembali - tanggal_rencana_kembali)`
   - Denda dihapus - diganti sistem penangguhan

---

**Versi**: 1.0  
**Tanggal**: 14 Desember 2026  
**Mitra**: Laboratorium Kultur Jaringan, Sekolah Vokasi IPB University
