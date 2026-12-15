# Sequence Diagram
## Sistem Informasi Peminjaman Barang Laboratorium Kultur Jaringan

### 1. Sequence Diagram: Ajuan Peminjaman (Happy Path)

```mermaid
sequenceDiagram
    actor Peminjam
    participant Browser
    participant Laravel as Laravel<br/>Aplikasi
    participant DB as Database
    participant Email as Email<br/>Service
    participant QRGenerator as QR<br/>Generator
    
    Peminjam->>Browser: Buka /ajuan
    Browser->>Laravel: GET /ajuan
    Laravel->>Laravel: Validasi middleware throttle (60/min)
    Laravel->>Browser: Render form ajuan
    
    Peminjam->>Browser: Isi form + upload surat
    Peminjam->>Browser: Click Submit
    
    Browser->>Laravel: POST /ajuan
    Laravel->>Laravel: Throttle check (10/min)
    Laravel->>Laravel: Validasi form request<br/>(identitas, barang, surat)
    
    alt Validasi Gagal
        Laravel->>Browser: Redirect + Error messages
        Browser->>Peminjam: Tampilkan error
    else Validasi Berhasil
        Laravel->>DB: Begin Transaction
        
        alt NIM Terdaftar?
            DB->>DB: Cek user by nomor_identitas
            DB->>Laravel: User ditemukan
            
            alt Email Cocok?
                DB->>DB: Cek email = email di form
                alt Email Berbeda
                    Laravel->>DB: Rollback
                    Laravel->>Browser: Error: Email tidak cocok
                end
            end
            
            Laravel->>DB: Update user: unit, no_hp
        else NIM Baru
            DB->>DB: Cek email tidak terdaftar
            alt Email Sudah Ada
                Laravel->>DB: Rollback
                Laravel->>Browser: Error: Email terdaftar NIM lain
            end
            
            Laravel->>DB: Insert user baru<br/>role=peminjam, password=null
        end
        
        note over Laravel: Cek Validasi Tambahan
        Laravel->>DB: Cek status akun = aktif
        alt Status Nonaktif
            Laravel->>DB: Rollback
            Laravel->>Browser: Error: Akun nonaktif
        end
        
        Laravel->>DB: Cek penangguhan (tgl kembali terlambat + N hari)
        alt Dalam Masa Penangguhan
            Laravel->>DB: Rollback
            Laravel->>Browser: Error: Penangguhan hingga tanggal X
        end
        
        Laravel->>DB: Cek pinjaman terlambat aktif
        alt Ada Terlambat
            Laravel->>DB: Rollback
            Laravel->>Browser: Error: Kembalikan terlambat dulu
        end
        
        note over Laravel: Cek Aturan Peminjaman
        Laravel->>DB: Ambil pengaturan<br/>(lama_maks, unit_maks)
        
        alt Lama > 7 hari
            Laravel->>DB: Rollback
            Laravel->>Browser: Error: Maks 7 hari
        end
        
        alt Total Unit > 3
            Laravel->>DB: Rollback
            Laravel->>Browser: Error: Maks 3 unit
        end
        
        note over Laravel: Cek Ketersediaan (Lock)
        Laravel->>DB: SELECT... FOR UPDATE<br/>cek unit tersedia
        alt Ada Barang Kurang Stok
            Laravel->>DB: Rollback
            Laravel->>Browser: Error: Barang X kurang
        end
        
        note over Laravel: Generate Kode & Simpan
        Laravel->>Laravel: Generate kode PJM-YYYYMMDD-XXX
        Laravel->>DB: INSERT peminjaman<br/>(status=menunggu)
        Laravel->>DB: INSERT peminjaman_detail<br/>(jenis barang & jumlah)
        Laravel->>Browser: Get surat file
        Laravel->>DB: Simpan file surat<br/>to storage private
        
        note over Laravel: Generate QR & Kirim Email
        QRGenerator->>QRGenerator: Generate QR<br/>isi: kode_peminjaman
        Laravel->>DB: Commit Transaction
        
        Email->>Email: Render template:<br/>Ajuan Terkirim
        Email->>Email: Embed QR code SVG
        Email->>Peminjam: Kirim email<br/>+ QR code
        
        note over Django: Simpan Notifikasi
        Laravel->>DB: INSERT notifications<br/>type=AjuanTerkirim
        
        Laravel->>Browser: Flash + Render<br/>Kode PJM & QR
        Browser->>Peminjam: Tampilkan kode PJM<br/>+ QR code (save/print)
    end
```

### 2. Sequence Diagram: Verifikasi & Persetujuan Ajuan

```mermaid
sequenceDiagram
    actor Admin
    participant Browser
    participant Laravel
    participant DB
    participant Email
    participant PDF as PDF<br/>Generator
    
    Admin->>Browser: Buka /admin/ajuan
    Browser->>Laravel: GET /admin/ajuan
    Laravel->>Laravel: Auth + Role:admin
    Laravel->>DB: Ambil peminjaman status=menunggu
    Laravel->>Browser: Render daftar ajuan
    
    Admin->>Browser: Klik detail ajuan
    Browser->>Laravel: GET /admin/ajuan/{id}
    Laravel->>DB: Ambil detail peminjaman + peminjam<br/>+ barang detail
    Laravel->>DB: Ambil riwayat peminjam<br/>(jumlah terlambat, pinjaman aktif)
    
    Laravel->>Browser: Render panel verifikasi<br/>+ checklist + tombol setujui/tolak
    
    Admin->>Admin: Periksa:<br/>- Identitas peminjam<br/>- Surat peminjaman<br/>- Riwayat peminjam
    
    alt Admin Tolak
        Admin->>Browser: Isi alasan penolakan
        Admin->>Browser: Klik Tolak
        
        Browser->>Laravel: POST /admin/ajuan/{id}/tolak
        Laravel->>Laravel: Validasi alasan wajib
        
        alt Validasi Gagal
            Laravel->>Browser: Error: Alasan wajib
        else Validasi Berhasil
            Laravel->>DB: Update peminjaman<br/>status=ditolak,<br/>alasan_penolakan,<br/>diverifikasi_oleh,<br/>diverifikasi_pada
            
            Email->>Email: Render template:<br/>Ajuan Ditolak
            Email->>Email: Include: alasan
            Email->>Admin: Kirim email peminjam<br/>+ alasan penolakan
            
            Laravel->>DB: INSERT notifications<br/>type=AjuanDitolak
            
            Laravel->>Browser: Flash message:<br/>Ajuan ditolak
        end
    
    else Admin Setujui
        Admin->>Browser: Klik Setujui
        Browser->>Laravel: POST /admin/ajuan/{id}/setujui
        
        Laravel->>DB: Begin Transaction
        
        note over Laravel: Cek Ketersediaan Lagi (Lock)
        Laravel->>DB: SELECT... FOR UPDATE<br/>unit tersedia sesuai<br/>tanggal pinjam-rencana kembali
        
        alt Ada Barang Kurang
            Laravel->>DB: Rollback
            Laravel->>Browser: Error: Barang X sudah<br/>tidak tersedia
        else Semua OK
            Laravel->>DB: Update peminjaman<br/>status=disetujui,<br/>diverifikasi_oleh,<br/>diverifikasi_pada
            Laravel->>DB: Commit Transaction
            
            note over PDF: Generate Bukti Peminjaman
            PDF->>PDF: Render template PDF<br/>- Kop lab<br/>- Kode PJM + QR SVG<br/>- Identitas peminjam<br/>- Daftar barang<br/>- Tanggal pinjam/kembali<br/>- Kolom tanda tangan
            
            Email->>Email: Render template:<br/>Ajuan Disetujui
            Email->>Email: Lampirkan bukti PDF
            Email->>Email: Include: batas ambil,<br/>aturan peminjaman
            Email->>Admin: Kirim email peminjam<br/>+ bukti PDF
            
            Laravel->>DB: INSERT notifications<br/>type=AjuanDisetujui
            
            Laravel->>Browser: Flash message:<br/>Ajuan disetujui
        end
    end
```

### 3. Sequence Diagram: Serah Terima Barang via Scan QR

```mermaid
sequenceDiagram
    actor Admin
    participant Browser as Browser/<br/>JavaScript
    participant Kamera
    participant Laravel as Laravel<br/>Backend
    participant ScanService
    participant DB
    participant Email
    
    Admin->>Browser: Buka /admin/scan<br/>(Mode: Serah Terima)
    Browser->>Browser: Load html5-qrcode<br/>inisialisasi kamera
    Browser->>Kamera: Request akses kamera
    Kamera->>Browser: Grant/Deny
    
    alt Kamera Ditolak
        Browser->>Admin: Error: Akses kamera ditolak
    else Kamera OK
        Browser->>Browser: Tampilkan video preview
        Browser->>Admin: Siap scan
        
        note over Admin: Langkah 1: Scan Kode Peminjaman
        Admin->>Browser: Scan QR kode peminjaman<br/>dari layar/email peminjam
        Browser->>Browser: Tangkap kode<br/>Normalisasi
        
        loop Debounce 2.5 detik
            alt Kode Duplikat
                Browser->>Browser: Abaikan
            else Kode Baru
                Browser->>Browser: Exit loop
            end
        end
        
        Browser->>Laravel: POST /admin/scan/cari<br/>{kode: PJM-...}
        Laravel->>ScanService: cari(PJM-...)
        ScanService->>DB: Cari peminjaman<br/>by kode_peminjaman
        
        alt Tidak Ditemukan
            ScanService->>Laravel: { error: 'QR tidak dikenal' }
            Laravel->>Browser: JSON error
            Browser->>Admin: Tampilkan error
        else Ditemukan
            alt Status ≠ Disetujui
                ScanService->>Laravel: { error: 'Status harus disetujui' }
                Laravel->>Browser: JSON error
                Browser->>Admin: Error
            else Status OK
                ScanService->>DB: Ambil peminjaman detail<br/>(daftar jenis barang & jumlah)
                ScanService->>Laravel: { peminjaman, detail }
                Laravel->>Browser: JSON data
                
                Browser->>Browser: Simpan di localStorage<br/>Inisialisasi daftar unit kosong<br/>Tampilkan info peminjaman
                Browser->>Browser: Input focus → input scan unit
                
                note over Admin: Langkah 2: Scan QR Setiap Unit
                Admin->>Browser: Scan QR unit 1<br/>(kode_unit: PRJ-001)
                Browser->>Browser: Tangkap kode<br/>Normalisasi
                
                loop Debounce 2.5 detik
                    alt Kode Duplikat
                        Browser->>Browser: Abaikan
                    else Kode Baru
                        Browser->>Browser: Exit loop
                    end
                end
                
                Browser->>Laravel: POST /admin/scan/cek-unit<br/>{kode_unit: PRJ-001}
                Laravel->>ScanService: cekUnit(PRJ-001, peminjaman_id)
                
                ScanService->>DB: Cari unit_barang<br/>by kode_unit
                alt Tidak Ditemukan
                    ScanService->>Laravel: { error: 'Unit tidak dikenal' }
                    Laravel->>Browser: JSON error
                    Browser->>Admin: Error
                else Ditemukan
                    alt Jenis ≠ Jenis di Ajuan
                        ScanService->>Laravel: { error: 'Jenis tidak sesuai' }
                        Laravel->>Browser: JSON error
                        Browser->>Admin: Error
                    else Jenis Cocok
                        alt Status ≠ Tersedia
                            ScanService->>Laravel: { error: 'Unit tidak tersedia' }
                            Laravel->>Browser: JSON error
                            Browser->>Admin: Error
                        else Status OK
                            alt Kuota Jenis Sudah Penuh
                                ScanService->>Laravel: { error: 'Kuota jenis penuh' }
                                Laravel->>Browser: JSON error
                                Browser->>Admin: Error
                            else Kuota OK
                                ScanService->>Laravel: { success: true,<br/>unit_barang }
                                Laravel->>Browser: JSON success
                                Browser->>Browser: Tambah unit ke daftar<br/>(localStorage)
                                Browser->>Browser: Update UI: list unit
                                Browser->>Browser: Clear input scan
                                Browser->>Admin: Tampilkan unit ditambah
                                
                                Admin->>Browser: Scan unit 2, 3, ... (loop)
                                
                                alt Semua Unit Terpenuhi
                                    Browser->>Browser: Tampilkan tombol<br/>'Selesaikan Serah Terima'
                                    Browser->>Admin: Siap finalisasi
                                end
                            end
                        end
                    end
                end
            end
        end
        
        note over Admin: Langkah 3: Submit & Simpan
        Admin->>Admin: Cocokkan kartu ID asli<br/>peminjam
        Admin->>Browser: Klik 'Selesaikan'
        
        Browser->>Browser: POST daftar unit ke server<br/>{dari_scan: 1}
        Browser->>Laravel: POST /admin/peminjaman/{id}/serahkan<br/>{unit_ids, dari_scan}
        
        Laravel->>Laravel: PeminjamanService::serahkan()
        Laravel->>DB: Begin Transaction
        
        Laravel->>DB: Update peminjaman<br/>status=dipinjam,<br/>diserahkan_pada=now
        
        note over Laravel: Loop setiap unit
        loop Setiap unit_barang
            Laravel->>DB: INSERT peminjaman_unit<br/>(peminjaman_id, unit_id,<br/>tanpa dikembalikan_pada)
            Laravel->>DB: UPDATE unit_barang<br/>status=dipinjam
        end
        
        Laravel->>DB: Commit Transaction
        
        Email->>Email: Render email:<br/>Barang Diserahkan
        Email->>Admin: Kirim email peminjam<br/>+ list unit + tanggal rencana kembali
        
        Laravel->>DB: INSERT notifications<br/>type=BarangDiserahkan
        
        Laravel->>Browser: Redirect /admin/scan<br/>+ flash success
        Browser->>Browser: Reset form & kamera
        Browser->>Admin: Siap scan PJM baru
    end
```

### 4. Sequence Diagram: Pengembalian Barang via Scan QR

```mermaid
sequenceDiagram
    actor Admin
    participant Browser
    participant Kamera
    participant Laravel
    participant ScanService
    participant DB
    participant Email
    
    Admin->>Browser: Buka /admin/scan<br/>(Mode: Pengembalian)
    Browser->>Browser: Load html5-qrcode
    Browser->>Kamera: Request akses kamera
    
    Admin->>Browser: Scan QR unit dikembalikan<br/>(kode_unit: PRJ-001)
    Browser->>Browser: Tangkap & normalisasi
    
    Browser->>Laravel: POST /admin/scan/cari<br/>{kode: PRJ-001, mode: kembali}
    Laravel->>ScanService: cari(PRJ-001)
    ScanService->>DB: Cari unit_barang
    
    alt Unit Tidak Ditemukan
        ScanService->>Laravel: { error }
        Laravel->>Browser: Error JSON
        Browser->>Admin: Error
    else Unit OK & Dipinjam
        ScanService->>DB: Cari peminjaman_unit aktif<br/>dari unit ini
        ScanService->>Laravel: { peminjaman, unit_barang }
        Laravel->>Browser: JSON data
        
        Browser->>Browser: Tampilkan form pilih kondisi
        Browser->>Browser: Clear input scan
        
        Admin->>Browser: Pilih kondisi kembali:<br/>Baik / Rusak / Hilang
        Admin->>Browser: Input catatan opsional
        Admin->>Browser: Klik Submit
        
        Browser->>Laravel: POST /admin/pengembalian/{id}.store<br/>{unit_id, kondisi, catatan}
        
        Laravel->>Laravel: PeminjamanService::kembalikan()
        Laravel->>DB: Begin Transaction
        
        Laravel->>DB: Ambil tanggal_rencana_kembali
        Laravel->>Laravel: tanggal_kembali = hari_ini
        Laravel->>Laravel: hari_terlambat = max(0,<br/>tanggal_kembali - rencana_kembali)
        
        note over Laravel: Update peminjaman_unit
        Laravel->>DB: UPDATE peminjaman_unit<br/>SET dikembalikan_pada=now,<br/>kondisi_kembali,<br/>hari_terlambat,<br/>catatan
        
        note over Laravel: Update status unit
        alt Kondisi = Baik
            Laravel->>DB: UPDATE unit_barang<br/>status=tersedia
        else Kondisi = Rusak
            Laravel->>DB: UPDATE unit_barang<br/>status=perbaikan
        else Kondisi = Hilang
            Laravel->>DB: UPDATE unit_barang<br/>status=hilang
        end
        
        note over Laravel: Cek semua unit kembali
        Laravel->>DB: SELECT peminjaman_unit<br/>WHERE peminjaman_id & dikembalikan_pada IS NULL
        
        alt Ada Unit Belum Kembali
            Laravel->>DB: Commit<br/>(peminjaman tetap status dipinjam)
        else Semua Unit Kembali
            Laravel->>DB: UPDATE peminjaman<br/>status=selesai
            Laravel->>DB: Commit
        end
        
        note over Email: Kirim Email
        alt Ada hari_terlambat > 0
            Email->>Email: Render template:<br/>Pengembalian + Info Penangguhan
            Email->>Email: Hitung tanggal boleh ajukan:<br/>hari_ini + 7 hari
            Email->>Admin: Kirim email peminjam<br/>+ info penangguhan
        else Tidak Terlambat
            Email->>Email: Render template:<br/>Pengembalian Normal
            Email->>Admin: Kirim email peminjam
        end
        
        Laravel->>DB: INSERT notifications<br/>type=PengembalianDicatat
        
        Laravel->>Browser: Flash success
        Browser->>Browser: Reset form
        Browser->>Admin: Siap scan unit lain
        
        note over Admin: Alur dilanjutkan: scan unit berikutnya atau selesai
    end
```

### 5. Sequence Diagram: Scheduler Pengingat Otomatis

```mermaid
sequenceDiagram
    participant Scheduler as Laravel<br/>Scheduler
    participant DB
    participant Email as Email<br/>Service
    participant Queue as Job<br/>Queue
    
    note over Scheduler: Jam 07:00 Setiap Hari
    Scheduler->>Scheduler: Trigger PengingatPengembalian
    
    Scheduler->>DB: SELECT peminjaman<br/>status=dipinjam<br/>+ rencana_kembali
    
    note over Scheduler: Loop setiap peminjaman
    loop Setiap Peminjaman Dipinjam
        Scheduler->>Scheduler: selisih = rencana_kembali - hari_ini
        
        alt selisih = 1 (H-1)
            Scheduler->>DB: Cek notifikasi H-1 sudah ada?<br/>(data.tanggal = besok,<br/>type = PengingatH1)
            
            alt Belum ada
                Email->>Email: Render: Pengingat H-1<br/>isi: tanggal rencana kembali
                Queue->>Email: Queue job kirim email<br/>peminjam
                Scheduler->>DB: INSERT notifications<br/>type=PengingatH1<br/>data={tanggal:besok}
            else Sudah ada
                Scheduler->>Scheduler: Skip (cegah duplikasi)
            end
        end
        
        alt selisih = 0 (Hari H)
            Scheduler->>DB: Cek notifikasi H sudah ada?<br/>(data.tanggal = hari_ini,<br/>type = PengingatHariH)
            
            alt Belum ada
                Email->>Email: Render: Jatuh Tempo Hari Ini
                Queue->>Email: Queue job
                Scheduler->>DB: INSERT notifications<br/>type=PengingatHariH<br/>data={tanggal:hari_ini}
            else Sudah ada
                Scheduler->>Scheduler: Skip
            end
        end
        
        alt selisih < 0 (Terlambat)
            Scheduler->>DB: Cek notifikasi terlambat<br/>hari ini sudah ada?<br/>(data.tanggal = hari_ini,<br/>type = PengingatTerlambat)
            
            alt Belum ada
                Email->>Email: Render: Terlambat<br/>N = abs(selisih)<br/>isi: hari ke-N terlambat
                Queue->>Email: Queue job
                Scheduler->>DB: INSERT notifications<br/>type=PengingatTerlambat<br/>data={tanggal:hari_ini}
            else Sudah ada
                Scheduler->>Scheduler: Skip
            end
        end
    end
    
    note over Scheduler: Jam 00:05 Setiap Hari
    Scheduler->>Scheduler: Trigger KedaluarseAjuan
    
    Scheduler->>DB: SELECT peminjaman<br/>status=disetujui &<br/>diserahkan_pada IS NULL
    
    note over Scheduler: Loop setiap ajuan belum diambil
    loop Setiap Ajuan Disetujui Belum Diambil
        Scheduler->>Scheduler: batas_ambil = min(<br/>tanggal_pinjam + 1, rencana_kembali)
        Scheduler->>Scheduler: IF hari_ini > batas_ambil
        
        alt Lewat Batas Ambil
            Scheduler->>DB: UPDATE peminjaman<br/>status=kedaluwarsa
            Email->>Email: Render: Ajuan Kedaluwarsa
            Queue->>Email: Queue job
            Scheduler->>DB: INSERT notifications<br/>type=AjuanKedaluwarsa
        end
    end
    
    Scheduler->>Scheduler: Job selesai
```

### Catatan Sequence

1. **Transaction Management**:
   - Ajuan, Verifikasi, Serah Terima, Pengembalian memakai DB::transaction
   - Rollback otomatis jika ada exception

2. **Email Queue**:
   - Email dikirim via job queue (asynchronous)
   - Jika queue digunakan, implementasi memakai Mailable + Mail::queue()

3. **Validasi Berlapis**:
   - Form Request (browser + server)
   - Service layer (KetersediaanService, ScanService)
   - Database constraints

4. **Notifikasi**:
   - Simpan ke tabel notifications setelah email terkirim
   - Mencegah duplikasi dengan cek data.tanggal & type

5. **Scan Debounce**:
   - Implementasi di JavaScript (html5-qrcode + scan.js)
   - Kode sama dalam 2,5 detik diabaikan

6. **QR Normalisasi**:
   - Di JavaScript: Browser
   - Di PHP: ScanService::normalisasi()

---

**Versi**: 1.0  
**Tanggal**: 14 Desember 2026  
**Mitra**: Laboratorium Kultur Jaringan, Sekolah Vokasi IPB University
