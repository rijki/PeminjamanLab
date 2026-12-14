# Use Case Diagram
## Sistem Informasi Peminjaman Barang Laboratorium Kultur Jaringan

### Diagram Aktor dan Use Case

```mermaid
graph TB
    subgraph "Sistem Peminjaman Barang Lab"
        subgraph "Use Case Peminjam (Tanpa Login)"
            UC1[Lihat Katalog Barang]
            UC2[Cek Ketersediaan Barang]
            UC3[Ajukan Peminjaman]
            UC4[Upload Surat Peminjaman]
            UC5[Cek Status Peminjaman]
            UC6[Batalkan Peminjaman]
            UC7[Terima Notifikasi Email]
        end
        
        subgraph "Use Case Admin (Dengan Login)"
            UC8[Login ke Sistem]
            UC9[Kelola Data Barang]
            UC10[Kelola Kategori & Lokasi]
            UC11[Kelola Unit Barang]
            UC12[Cetak Label QR Code]
            UC13[Kelola Data Peminjam]
            UC14[Verifikasi Ajuan Peminjaman]
            UC15[Scan QR - Serah Terima]
            UC16[Scan QR - Pengembalian]
            UC17[Catat Kondisi Pengembalian]
            UC18[Lihat Peminjaman Aktif]
            UC19[Lihat Riwayat Transaksi]
            UC20[Generate Laporan]
            UC21[Kelola Aturan Peminjaman]
            UC22[Kelola Akun Admin]
        end
        
        subgraph "Use Case Sistem"
            UC23[Hitung Ketersediaan]
            UC24[Generate Kode Peminjaman]
            UC25[Generate QR Code]
            UC26[Kirim Email Notifikasi]
            UC27[Hitung Keterlambatan]
            UC28[Terapkan Penangguhan]
            UC29[Kedaluwarsa Ajuan Otomatis]
            UC30[Kirim Pengingat Otomatis]
        end
    end
    
    Peminjam((Peminjam<br/>Tanpa Login))
    Admin((Admin<br/>Petugas Lab))
    Scheduler((Scheduler<br/>Laravel))
    
    Peminjam --> UC1
    Peminjam --> UC2
    Peminjam --> UC3
    Peminjam --> UC4
    Peminjam --> UC5
    Peminjam --> UC6
    Peminjam --> UC7
    
    Admin --> UC8
    Admin --> UC9
    Admin --> UC10
    Admin --> UC11
    Admin --> UC12
    Admin --> UC13
    Admin --> UC14
    Admin --> UC15
    Admin --> UC16
    Admin --> UC17
    Admin --> UC18
    Admin --> UC19
    Admin --> UC20
    Admin --> UC21
    Admin --> UC22
    
    UC3 -.include.-> UC23
    UC3 -.include.-> UC24
    UC3 -.include.-> UC25
    UC3 -.include.-> UC26
    
    UC14 -.include.-> UC23
    UC14 -.include.-> UC26
    
    UC15 -.include.-> UC25
    UC16 -.include.-> UC27
    UC16 -.include.-> UC28
    UC16 -.include.-> UC26
    
    Scheduler --> UC29
    Scheduler --> UC30
    
    UC29 -.include.-> UC26
    UC30 -.include.-> UC26

classDef peminjamStyle fill:#E8F4F8,stroke:#2C5282,stroke-width:2px
classDef adminStyle fill:#FFF5E6,stroke:#C05621,stroke-width:2px
classDef systemStyle fill:#F0FFF4,stroke:#2F855A,stroke-width:2px
classDef actorStyle fill:#EDF2F7,stroke:#4A5568,stroke-width:3px

class UC1,UC2,UC3,UC4,UC5,UC6,UC7 peminjamStyle
class UC8,UC9,UC10,UC11,UC12,UC13,UC14,UC15,UC16,UC17,UC18,UC19,UC20,UC21,UC22 adminStyle
class UC23,UC24,UC25,UC26,UC27,UC28,UC29,UC30 systemStyle
class Peminjam,Admin,Scheduler actorStyle
```

### Deskripsi Use Case

#### A. Use Case Peminjam (Tanpa Login)

| ID | Nama Use Case | Deskripsi | Aktor |
|----|---------------|-----------|-------|
| UC1 | Lihat Katalog Barang | Melihat daftar alat lab dengan foto, deskripsi, kategori, lokasi, dan sisa unit tersedia | Peminjam |
| UC2 | Cek Ketersediaan Barang | Mengecek ketersediaan barang pada rentang tanggal tertentu | Peminjam |
| UC3 | Ajukan Peminjaman | Mengisi form peminjaman: identitas (nama, NIM/NIP, email, no. HP, unit), pilih barang, jumlah, tujuan, tanggal pinjam & rencana kembali, upload surat | Peminjam |
| UC4 | Upload Surat Peminjaman | Mengunggah surat permohonan peminjaman (PDF/DOC/DOCX, maks 4MB) | Peminjam |
| UC5 | Cek Status Peminjaman | Mengecek status ajuan dengan kode peminjaman + NIM, atau lewat tautan email bertanda tangan | Peminjam |
| UC6 | Batalkan Peminjaman | Membatalkan ajuan dengan status "menunggu" atau "disetujui" yang belum diambil | Peminjam |
| UC7 | Terima Notifikasi Email | Menerima email: ajuan terkirim (kode PJM + QR), disetujui/ditolak, pengingat H-1, jatuh tempo, terlambat, pengembalian dicatat | Peminjam |

#### B. Use Case Admin (Dengan Login)

| ID | Nama Use Case | Deskripsi | Aktor |
|----|---------------|-----------|-------|
| UC8 | Login ke Sistem | Login dengan email & password (hanya role admin) | Admin |
| UC9 | Kelola Data Barang | CRUD jenis barang: kode, nama, kategori, deskripsi, foto | Admin |
| UC10 | Kelola Kategori & Lokasi | CRUD kategori alat dan lokasi penyimpanan | Admin |
| UC11 | Kelola Unit Barang | CRUD unit fisik: kode unit otomatis, barang, lokasi, kondisi, status, tanggal perolehan | Admin |
| UC12 | Cetak Label QR Code | Generate dan cetak label QR unit barang untuk ditempel (PDF massal) | Admin |
| UC13 | Kelola Data Peminjam | CRUD data peminjam: nama, NIM/NIP, email, unit, no. HP, status, lihat riwayat & keterlambatan | Admin |
| UC14 | Verifikasi Ajuan Peminjaman | Menyetujui atau menolak ajuan: cek identitas, surat, ketersediaan, aturan, riwayat keterlambatan | Admin |
| UC15 | Scan QR - Serah Terima | Scan QR kode peminjaman, lalu scan QR setiap unit yang diserahkan. Validasi jenis & status unit | Admin |
| UC16 | Scan QR - Pengembalian | Scan QR unit yang dikembalikan, pilih kondisi kembali (baik/rusak/hilang), catat tanggal | Admin |
| UC17 | Catat Kondisi Pengembalian | Mencatat kondisi unit saat dikembalikan & menghitung keterlambatan otomatis | Admin |
| UC18 | Lihat Peminjaman Aktif | Melihat daftar peminjaman berstatus "dipinjam" (belum kembali semua) | Admin |
| UC19 | Lihat Riwayat Transaksi | Melihat semua transaksi dengan filter status & tanggal | Admin |
| UC20 | Generate Laporan | Generate laporan PDF/Excel: transaksi, pengembalian, inventaris, keterlambatan, statistik pemakaian | Admin |
| UC21 | Kelola Aturan Peminjaman | Mengubah pengaturan: lama pinjam maks, unit maks, lama penangguhan, batas ambil, syarat, template surat | Admin |
| UC22 | Kelola Akun Admin | CRUD akun admin lain. Tidak bisa hapus diri sendiri atau admin terakhir | Admin |

#### C. Use Case Sistem (Otomatis)

| ID | Nama Use Case | Deskripsi | Aktor |
|----|---------------|-----------|-------|
| UC23 | Hitung Ketersediaan | Menghitung unit tersedia dengan memperhitungkan ajuan disetujui & peminjaman aktif yang bertabrakan rentang tanggal | Sistem |
| UC24 | Generate Kode Peminjaman | Generate kode unik format PJM-YYYYMMDD-XXX saat ajuan dibuat | Sistem |
| UC25 | Generate QR Code | Generate QR code untuk unit barang dan kode peminjaman | Sistem |
| UC26 | Kirim Email Notifikasi | Mengirim email ke peminjam untuk setiap perubahan status atau pengingat | Sistem |
| UC27 | Hitung Keterlambatan | Menghitung hari terlambat saat pengembalian (tanggal kembali - tanggal rencana kembali) | Sistem |
| UC28 | Terapkan Penangguhan | Menangguhkan peminjam yang terlambat selama N hari sejak pengembalian | Sistem |
| UC29 | Kedaluwarsa Ajuan Otomatis | Scheduler mengubah status "disetujui" menjadi "kedaluwarsa" jika lewat batas ambil (00:05 harian) | Scheduler |
| UC30 | Kirim Pengingat Otomatis | Scheduler mengirim pengingat H-1, hari jatuh tempo, dan setiap hari terlambat (07:00 harian) | Scheduler |

### Alur Interaksi Utama

#### 1. Alur Peminjaman (Happy Path)

```
Peminjam → UC3 (Ajukan Peminjaman)
         ↓
    Sistem → UC23 (Cek Ketersediaan)
         ↓
    Sistem → UC24 (Generate Kode PJM-...)
         ↓
    Sistem → UC25 (Generate QR)
         ↓
    Sistem → UC26 (Email: Ajuan Terkirim + QR)
         ↓
    Admin → UC14 (Verifikasi Ajuan)
         ↓
    Sistem → UC26 (Email: Ajuan Disetujui)
         ↓
    Admin → UC15 (Scan QR Serah Terima)
         ↓
Peminjam (meminjam alat)
         ↓
    Admin → UC16 (Scan QR Pengembalian)
         ↓
    Sistem → UC27 (Hitung Keterlambatan)
         ↓
    Sistem → UC26 (Email: Pengembalian Dicatat)
```

#### 2. Alur Penolakan

```
Peminjam → UC3 (Ajukan)
         ↓
    Admin → UC14 (Tolak + Alasan)
         ↓
    Sistem → UC26 (Email: Ajuan Ditolak)
```

#### 3. Alur Pembatalan

```
Peminjam → UC5 (Cek Status)
         ↓
Peminjam → UC6 (Batalkan)
         ↓
    Sistem (Update Status → Dibatalkan)
```

#### 4. Alur Kedaluwarsa

```
    Admin → UC14 (Setujui)
         ↓
    Sistem → UC26 (Email: Disetujui)
         ↓
Peminjam (tidak ambil dalam 1 hari)
         ↓
Scheduler → UC29 (Kedaluwarsa, 00:05)
         ↓
    Sistem → UC26 (Email: Kedaluwarsa)
```

#### 5. Alur Keterlambatan

```
Peminjam (lewat tanggal rencana kembali)
         ↓
Scheduler → UC30 (Pengingat Terlambat, 07:00)
         ↓
    Admin → UC16 (Pengembalian)
         ↓
    Sistem → UC27 (Hitung Hari Terlambat)
         ↓
    Sistem → UC28 (Terapkan Penangguhan N hari)
         ↓
    Sistem → UC26 (Email: Pengembalian + Info Penangguhan)
```

### Aturan Bisnis

1. **Peminjam Tanpa Login**: 
   - Identifikasi dengan NIM/NIP + email
   - Akses status lewat kode PJM + NIM atau tautan bertanda tangan di email

2. **Verifikasi Admin**:
   - Cek ketersediaan real-time (bertabrakan dengan ajuan lain)
   - Tolak peminjam yang punya pinjaman terlambat aktif
   - Tolak peminjam dalam masa penangguhan

3. **Batas Ajuan**:
   - Maksimal 7 hari peminjaman
   - Maksimal 3 unit per ajuan
   - Harus upload surat permohonan

4. **Serah Terima**:
   - Admin scan QR kode peminjaman dulu
   - Lalu scan QR setiap unit fisik
   - Sistem validasi jenis unit sesuai ajuan & status tersedia

5. **Pengembalian**:
   - Boleh sebagian (unit by unit)
   - Admin catat kondisi setiap unit
   - Sistem hitung keterlambatan otomatis

6. **Penangguhan** (bukan denda):
   - Peminjam terlambat ditangguhkan 7 hari sejak tanggal pengembalian
   - Tidak bisa ajukan baru selama masa penangguhan

7. **Kedaluwarsa**:
   - Ajuan disetujui tidak diambil dalam 1 hari → kedaluwarsa

### Batasan Sistem

- Peminjam tidak bisa login (tanpa registrasi)
- Admin tidak bisa menghapus diri sendiri
- Minimal harus ada 1 admin aktif
- Unit rusak/hilang tidak bisa dipinjam
- Scan QR memerlukan kamera (HTTPS/localhost) atau scanner USB

---

**Versi**: 1.0  
**Tanggal**: 14 Desember 2026  
**Mitra**: Laboratorium Kultur Jaringan, Sekolah Vokasi IPB University
