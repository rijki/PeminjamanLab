# Activity Diagram
## Sistem Informasi Peminjaman Barang Laboratorium Kultur Jaringan

### 1. Activity Diagram: Proses Ajuan Peminjaman

```mermaid
flowchart TD
    Start([Peminjam Mulai]) --> ViewKatalog[Lihat Katalog Barang]
    ViewKatalog --> CekKetersediaan{Cek Ketersediaan<br/>Tanggal Tertentu?}
    CekKetersediaan -->|Ya| InputTanggal[Input Rentang Tanggal]
    InputTanggal --> HitungSisa[Sistem Hitung Sisa Unit<br/>pada Rentang Tersebut]
    HitungSisa --> ShowSisa[Tampilkan Sisa Unit]
    ShowSisa --> DecidePinjam{Pilih Barang<br/>untuk Dipinjam?}
    CekKetersediaan -->|Tidak| DecidePinjam
    
    DecidePinjam -->|Tidak| ViewKatalog
    DecidePinjam -->|Ya| FormAjuan[Isi Form Ajuan]
    
    FormAjuan --> InputIdentitas[Input Identitas:<br/>Nama, NIM/NIP, Email,<br/>No. HP, Unit]
    InputIdentitas --> PilihBarang[Pilih Jenis Barang & Jumlah]
    PilihBarang --> InputTujuan[Input Tujuan Peminjaman]
    InputTujuan --> InputTanggalPinjam[Input Tanggal Pinjam &<br/>Rencana Kembali]
    InputTanggalPinjam --> UploadSurat[Upload Surat Peminjaman<br/>PDF/DOC/DOCX]
    UploadSurat --> CeklistSetuju[Checklist Setuju Syarat]
    CeklistSetuju --> SubmitAjuan[Submit Ajuan]
    
    SubmitAjuan --> ValidasiForm{Validasi Form}
    ValidasiForm -->|Gagal| ShowError[Tampilkan Error]
    ShowError --> FormAjuan
    
    ValidasiForm -->|Berhasil| CekNIM{NIM Terdaftar?}
    CekNIM -->|Ya| CekEmail{Email Sama?}
    CekEmail -->|Tidak| ShowErrorEmail[Error: Email Tidak Cocok<br/>dengan NIM Terdaftar]
    ShowErrorEmail --> FormAjuan
    
    CekEmail -->|Ya| UpdateDataPeminjam[Update Unit & No. HP<br/>Peminjam Lama]
    CekNIM -->|Tidak| CekEmailBaru{Email Sudah<br/>Dipakai?}
    CekEmailBaru -->|Ya| ShowErrorEmailExist[Error: Email Sudah<br/>Terdaftar untuk NIM Lain]
    ShowErrorEmailExist --> FormAjuan
    CekEmailBaru -->|Tidak| BuatUserBaru[Buat User Peminjam Baru<br/>Tanpa Password]
    
    BuatUserBaru --> CekStatusAktif
    UpdateDataPeminjam --> CekStatusAktif{Status Peminjam<br/>Aktif?}
    CekStatusAktif -->|Nonaktif| ShowErrorNonaktif[Error: Akun Nonaktif]
    ShowErrorNonaktif --> FormAjuan
    
    CekStatusAktif -->|Aktif| CekPenangguhan{Dalam Masa<br/>Penangguhan?}
    CekPenangguhan -->|Ya| ShowErrorPenangguhan[Error: Tidak Bisa Ajukan<br/>sampai Tanggal X]
    ShowErrorPenangguhan --> FormAjuan
    
    CekPenangguhan -->|Tidak| CekTerlambat{Punya Pinjaman<br/>Terlambat Aktif?}
    CekTerlambat -->|Ya| ShowErrorTerlambat[Error: Kembalikan<br/>Pinjaman Terlambat Dulu]
    ShowErrorTerlambat --> FormAjuan
    
    CekTerlambat -->|Tidak| CekLamaPinjam{Lama Pinjam<br/>≤ 7 Hari?}
    CekLamaPinjam -->|Tidak| ShowErrorLama[Error: Maks 7 Hari]
    ShowErrorLama --> FormAjuan
    
    CekLamaPinjam -->|Ya| CekJumlahUnit{Total Unit<br/>≤ 3?}
    CekJumlahUnit -->|Tidak| ShowErrorJumlah[Error: Maks 3 Unit]
    ShowErrorJumlah --> FormAjuan
    
    CekJumlahUnit -->|Ya| LockCekKetersediaan[DB Transaction:<br/>Cek Ketersediaan Real-time]
    LockCekKetersediaan --> CekTersedia{Semua Barang<br/>Tersedia?}
    CekTersedia -->|Tidak| RollbackTersedia[Rollback Transaction]
    RollbackTersedia --> ShowErrorTersedia[Error: Barang X<br/>Tidak Cukup]
    ShowErrorTersedia --> FormAjuan
    
    CekTersedia -->|Ya| GenerateKode[Generate Kode PJM-YYYYMMDD-XXX]
    GenerateKode --> SimpanAjuan[Simpan Peminjaman<br/>Status: Menunggu]
    SimpanAjuan --> SimpanDetail[Simpan Peminjaman Detail<br/>Jenis Barang & Jumlah]
    SimpanDetail --> SimpanSurat[Simpan File Surat<br/>ke Storage Private]
    SimpanSurat --> CommitTransaction[Commit Transaction]
    
    CommitTransaction --> GenerateQR[Generate QR Code<br/>Kode Peminjaman]
    GenerateQR --> KirimEmail[Kirim Email:<br/>Ajuan Terkirim + QR]
    KirimEmail --> SimpanNotifikasi[Simpan Notifikasi DB]
    SimpanNotifikasi --> TampilkanKode[Tampilkan Kode PJM + QR<br/>di Layar]
    TampilkanKode --> End([Selesai])
```

### 2. Activity Diagram: Verifikasi Ajuan oleh Admin

```mermaid
flowchart TD
    StartAdmin([Admin Login]) --> DashboardAdmin[Lihat Dashboard]
    DashboardAdmin --> MenuAjuan[Klik Menu Ajuan Peminjaman<br/>Badge Jumlah Menunggu]
    MenuAjuan --> DaftarAjuan[Tampilkan Daftar Ajuan<br/>Status: Menunggu]
    
    DaftarAjuan --> PilihAjuan{Pilih Ajuan<br/>untuk Diverifikasi}
    PilihAjuan -->|Tidak Ada| EndAdmin([Selesai])
    
    PilihAjuan -->|Ya| BukaDetail[Buka Detail Ajuan]
    BukaDetail --> LihatIdentitas[Lihat Identitas Peminjam:<br/>Nama, NIM, Email, Unit, HP]
    LihatIdentitas --> LihatBarang[Lihat Daftar Barang & Jumlah]
    LihatBarang --> LihatTanggal[Lihat Tanggal Pinjam<br/>& Rencana Kembali]
    LihatTanggal --> LihatTujuan[Lihat Tujuan Peminjaman]
    LihatTujuan --> BukaSurat[Buka & Periksa<br/>Surat Peminjaman]
    
    BukaSurat --> PanelVerifikasi[Panel Verifikasi Checklist]
    PanelVerifikasi --> CekRiwayat[Cek Riwayat Peminjam:<br/>Total Pinjaman, Keterlambatan]
    CekRiwayat --> CekKetersediaanAdmin[Cek Ketersediaan Real-time<br/>pada Rentang Tanggal]
    
    CekKetersediaanAdmin --> KeputusanAdmin{Keputusan Admin}
    
    KeputusanAdmin -->|Setujui| KonfirmasiSetuju[Konfirmasi Persetujuan]
    KonfirmasiSetuju --> TransaksiSetuju[DB Transaction]
    TransaksiSetuju --> CekLagiKetersediaan[Cek Lagi Ketersediaan<br/>dalam Lock]
    CekLagiKetersediaan --> MasihTersedia{Masih Tersedia?}
    
    MasihTersedia -->|Tidak| RollbackSetuju[Rollback]
    RollbackSetuju --> ErrorSetuju[Error: Barang Sudah<br/>Tidak Tersedia]
    ErrorSetuju --> DaftarAjuan
    
    MasihTersedia -->|Ya| UpdateStatusSetuju[Update Status: Disetujui<br/>+ Admin Verifikator + Waktu]
    UpdateStatusSetuju --> HitungBatasAmbil[Hitung Batas Ambil:<br/>min tanggal_pinjam + 1 hari, rencana_kembali]
    HitungBatasAmbil --> CommitSetuju[Commit Transaction]
    CommitSetuju --> GenerateBuktiPDF[Generate Bukti Peminjaman PDF]
    GenerateBuktiPDF --> KirimEmailSetuju[Kirim Email: Ajuan Disetujui<br/>+ Lampiran Bukti PDF]
    KirimEmailSetuju --> NotifSetuju[Simpan Notifikasi]
    NotifSetuju --> FlashSetuju[Flash Message: Berhasil Disetujui]
    FlashSetuju --> DaftarAjuan
    
    KeputusanAdmin -->|Tolak| FormTolak[Form Alasan Penolakan<br/>Wajib Diisi]
    FormTolak --> ValidasiTolak{Alasan<br/>Diisi?}
    ValidasiTolak -->|Tidak| ErrorAlasan[Error: Alasan Wajib]
    ErrorAlasan --> FormTolak
    
    ValidasiTolak -->|Ya| UpdateStatusTolak[Update Status: Ditolak<br/>+ Alasan + Admin + Waktu]
    UpdateStatusTolak --> KirimEmailTolak[Kirim Email: Ajuan Ditolak<br/>+ Alasan]
    KirimEmailTolak --> NotifTolak[Simpan Notifikasi]
    NotifTolak --> FlashTolak[Flash Message: Berhasil Ditolak]
    FlashTolak --> DaftarAjuan
```

### 3. Activity Diagram: Serah Terima Barang (Scan QR)

```mermaid
flowchart TD
    StartSerah([Admin Mulai]) --> HalamanScan[Buka Halaman Scan QR]
    HalamanScan --> PilihMode[Pilih Mode: Serah Terima]
    
    PilihMode --> ScanKodePeminjaman[Scan QR Kode Peminjaman<br/>dari Layar/Email Peminjam]
    ScanKodePeminjaman --> NormalisasiKode[Normalisasi Kode:<br/>Buang Karakter Kontrol, Spasi,<br/>Prefix AIM, Uppercase]
    NormalisasiKode --> CariPeminjaman[Cari Peminjaman<br/>berdasarkan Kode]
    
    CariPeminjaman --> KetemPeminjaman{Peminjaman<br/>Ditemukan?}
    KetemPeminjaman -->|Tidak| ErrorKodeTidakDikenal[Error: QR Tidak Dikenal]
    ErrorKodeTidakDikenal --> ScanKodePeminjaman
    
    KetemPeminjaman -->|Ya| CekStatusSerah{Status<br/>= Disetujui?}
    CekStatusSerah -->|Tidak| ErrorStatusSerah[Error: Status Harus Disetujui]
    ErrorStatusSerah --> ScanKodePeminjaman
    
    CekStatusSerah -->|Ya| TampilInfoPeminjaman[Tampilkan Info Peminjaman:<br/>Peminjam, Barang, Tanggal]
    TampilInfoPeminjaman --> TampilDaftarUnit[Daftar Unit Kosong,<br/>Siap Menerima Scan]
    
    TampilDaftarUnit --> ScanUnit[Scan QR Unit Barang]
    ScanUnit --> NormalisasiUnit[Normalisasi Kode Unit]
    NormalisasiUnit --> DebounceUnit{Kode Sama<br/>dalam 2.5 Detik?}
    DebounceUnit -->|Ya| AbaikanDuplikat[Abaikan Scan Duplikat]
    AbaikanDuplikat --> ScanUnit
    
    DebounceUnit -->|Tidak| CariUnit[Cari Unit Barang<br/>berdasarkan Kode Unit]
    CariUnit --> KetemUnit{Unit<br/>Ditemukan?}
    KetemUnit -->|Tidak| ErrorUnitTidakKenal[Error: Unit Tidak Dikenal]
    ErrorUnitTidakKenal --> ScanUnit
    
    KetemUnit -->|Ya| CekJenisUnit{Jenis Unit<br/>Sesuai Ajuan?}
    CekJenisUnit -->|Tidak| ErrorJenisUnit[Error: Jenis Tidak Sesuai]
    ErrorJenisUnit --> ScanUnit
    
    CekJenisUnit -->|Ya| CekStatusUnit{Status Unit<br/>= Tersedia?}
    CekStatusUnit -->|Tidak| ErrorStatusUnit[Error: Unit Tidak Tersedia]
    ErrorStatusUnit --> ScanUnit
    
    CekStatusUnit -->|Ya| CekKuotaJenis{Kuota Jenis<br/>Belum Penuh?}
    CekKuotaJenis -->|Tidak| ErrorKuota[Error: Kuota Jenis Ini<br/>Sudah Penuh]
    ErrorKuota --> ScanUnit
    
    CekKuotaJenis -->|Ya| TambahUnitList[Tambahkan Unit ke Daftar<br/>Simpan di Browser localStorage]
    TambahUnitList --> UpdateUIList[Update UI: Tampilkan Unit<br/>dengan Status Sukses]
    UpdateUIList --> CekLengkap{Semua Jenis<br/>Sudah Terpenuhi?}
    
    CekLengkap -->|Belum| ScanUnit
    CekLengkap -->|Ya| TampilTombolSelesai[Tampilkan Tombol<br/>Selesaikan Serah Terima]
    TampilTombolSelesai --> KeputusanSelesai{Admin Klik<br/>Selesaikan?}
    
    KeputusanSelesai -->|Belum| TambahUnit{Tambah<br/>Unit Lagi?}
    TambahUnit -->|Ya| ScanUnit
    TambahUnit -->|Tidak| KeputusanSelesai
    
    KeputusanSelesai -->|Ya| KonfirmasiIdentitas[Cocokkan Kartu Identitas<br/>Asli Peminjam]
    KonfirmasiIdentitas --> SubmitSerah[Submit Data Unit<br/>ke Server]
    
    SubmitSerah --> TransaksiSerah[DB Transaction]
    TransaksiSerah --> UpdateStatusPeminjaman[Update Status: Dipinjam<br/>+ Tanggal Diserahkan]
    UpdateStatusPeminjaman --> LoopUnit[Loop Setiap Unit]
    
    LoopUnit --> SimpanPeminjamanUnit[Simpan Peminjaman Unit<br/>Tanpa Tanggal Kembali]
    SimpanPeminjamanUnit --> UpdateStatusUnitDipinjam[Update Status Unit: Dipinjam]
    UpdateStatusUnitDipinjam --> NextUnit{Unit<br/>Berikutnya?}
    NextUnit -->|Ya| LoopUnit
    
    NextUnit -->|Tidak| CommitSerah[Commit Transaction]
    CommitSerah --> KirimEmailSerah[Kirim Email:<br/>Barang Diserahkan]
    KirimEmailSerah --> NotifSerah[Simpan Notifikasi]
    NotifSerah --> FlashSerah[Flash Message: Serah Terima Berhasil]
    FlashSerah --> ResetScan[Reset Halaman Scan]
    ResetScan --> EndSerah([Selesai])
```

### 4. Activity Diagram: Pengembalian Barang

```mermaid
flowchart TD
    StartKembali([Admin Mulai]) --> PilihModeKembali[Pilih Mode:<br/>Scan Pengembalian]
    
    PilihModeKembali --> ScanUnitKembali[Scan QR Unit<br/>yang Dikembalikan]
    ScanUnitKembali --> NormalisasiUnitKembali[Normalisasi Kode Unit]
    NormalisasiUnitKembali --> DebounceKembali{Kode Sama<br/>dalam 2.5 Detik?}
    DebounceKembali -->|Ya| AbaikanKembali[Abaikan Duplikat]
    AbaikanKembali --> ScanUnitKembali
    
    DebounceKembali -->|Tidak| CariUnitKembali[Cari Unit Barang]
    CariUnitKembali --> KetemUnitKembali{Unit<br/>Ditemukan?}
    KetemUnitKembali -->|Tidak| ErrorUnitKembali[Error: Unit Tidak Dikenal]
    ErrorUnitKembali --> ScanUnitKembali
    
    KetemUnitKembali -->|Ya| CekStatusUnitKembali{Status Unit<br/>= Dipinjam?}
    CekStatusUnitKembali -->|Tidak| ErrorStatusKembali[Error: Unit Tidak<br/>Sedang Dipinjam]
    ErrorStatusKembali --> ScanUnitKembali
    
    CekStatusUnitKembali -->|Ya| CariPeminjamanAktif[Cari Peminjaman Aktif<br/>dari Unit Ini]
    CariPeminjamanAktif --> TampilInfoKembali[Tampilkan Info Peminjaman<br/>& Peminjam]
    TampilInfoKembali --> FormKondisi[Form Pilih Kondisi Kembali:<br/>Baik / Rusak / Hilang]
    FormKondisi --> InputCatatan[Input Catatan Opsional]
    InputCatatan --> SubmitKembali[Submit Pengembalian]
    
    SubmitKembali --> TransaksiKembali[DB Transaction]
    TransaksiKembali --> TanggalKembali[Catat Tanggal Kembali<br/>= Hari Ini]
    TanggalKembali --> HitungTerlambat[Hitung Hari Terlambat:<br/>max 0, tanggal_kembali - rencana_kembali]
    HitungTerlambat --> UpdatePeminjamanUnit[Update Peminjaman Unit:<br/>Tanggal, Kondisi, Hari Terlambat, Catatan]
    
    UpdatePeminjamanUnit --> UpdateStatusUnit[Update Status Unit<br/>Sesuai Kondisi Kembali]
    UpdateStatusUnit --> StatusBaru{Kondisi<br/>Kembali?}
    StatusBaru -->|Baik| SetTersedia[Status Unit: Tersedia]
    StatusBaru -->|Rusak| SetPerbaikan[Status Unit: Perbaikan]
    StatusBaru -->|Hilang| SetHilang[Status Unit: Hilang]
    
    SetTersedia --> CekSemuaKembali
    SetPerbaikan --> CekSemuaKembali
    SetHilang --> CekSemuaKembali
    
    CekSemuaKembali{Semua Unit<br/>Sudah Kembali?}
    CekSemuaKembali -->|Belum| CommitKembali[Commit Transaction]
    CekSemuaKembali -->|Ya| UpdateSelesai[Update Status Peminjaman:<br/>Selesai]
    UpdateSelesai --> CommitKembali
    
    CommitKembali --> AdaTerlambat{Ada Unit<br/>Terlambat?}
    AdaTerlambat -->|Tidak| KirimEmailKembali[Kirim Email:<br/>Pengembalian Dicatat]
    AdaTerlambat -->|Ya| HitungPenangguhan[Hitung Tanggal<br/>Penangguhan Berakhir:<br/>Hari Ini + 7 Hari]
    HitungPenangguhan --> KirimEmailTerlambat[Kirim Email: Pengembalian<br/>+ Info Penangguhan sampai Tanggal X]
    KirimEmailTerlambat --> NotifKembali
    KirimEmailKembali --> NotifKembali[Simpan Notifikasi]
    
    NotifKembali --> FlashKembali[Flash Message:<br/>Pengembalian Berhasil]
    FlashKembali --> ResetFormKembali[Reset Form]
    ResetFormKembali --> LanjutScan{Scan Unit<br/>Lain?}
    LanjutScan -->|Ya| ScanUnitKembali
    LanjutScan -->|Tidak| EndKembali([Selesai])
```

### 5. Activity Diagram: Scheduler Otomatis

```mermaid
flowchart TD
    StartScheduler([Laravel Scheduler<br/>Cron Tiap Menit]) --> CekWaktu{Waktu?}
    
    CekWaktu -->|00:05| JobKedaluwarsa[Job: Kedaluwarsa Ajuan]
    JobKedaluwarsa --> CariDisetujui[Cari Peminjaman Status: Disetujui<br/>+ Belum Diserahkan]
    CariDisetujui --> LoopDisetujui[Loop Setiap Peminjaman]
    
    LoopDisetujui --> HitungBatas[Hitung Batas Ambil:<br/>min tanggal_pinjam + 1, rencana_kembali]
    HitungBatas --> CekLewat{Hari Ini ><br/>Batas Ambil?}
    CekLewat -->|Tidak| NextDisetujui{Berikutnya?}
    CekLewat -->|Ya| UpdateKedaluwarsa[Update Status: Kedaluwarsa]
    UpdateKedaluwarsa --> EmailKedaluwarsa[Kirim Email: Ajuan Kedaluwarsa]
    EmailKedaluwarsa --> NotifKedaluwarsa[Simpan Notifikasi]
    NotifKedaluwarsa --> NextDisetujui
    
    NextDisetujui -->|Ya| LoopDisetujui
    NextDisetujui -->|Tidak| EndScheduler1([Selesai])
    
    CekWaktu -->|07:00| JobPengingat[Job: Pengingat Pengembalian]
    JobPengingat --> CariDipinjam[Cari Peminjaman Status: Dipinjam]
    CariDipinjam --> LoopDipinjam[Loop Setiap Peminjaman]
    
    LoopDipinjam --> HitungSelisih[Hitung Selisih:<br/>rencana_kembali - hari_ini]
    HitungSelisih --> TipePengingat{Selisih?}
    
    TipePengingat -->|= 1 Hari| CekSudahH1{Sudah Dikirim<br/>Pengingat H-1?}
    CekSudahH1 -->|Ya| NextDipinjam
    CekSudahH1 -->|Tidak| EmailH1[Kirim Email: Pengingat H-1<br/>+ data.tanggal = besok]
    EmailH1 --> NotifH1[Simpan Notifikasi]
    NotifH1 --> NextDipinjam
    
    TipePengingat -->|= 0 Hari| CekSudahHariH{Sudah Dikirim<br/>Pengingat Hari H?}
    CekSudahHariH -->|Ya| NextDipinjam
    CekSudahHariH -->|Tidak| EmailHariH[Kirim Email: Jatuh Tempo Hari Ini<br/>+ data.tanggal = hari_ini]
    EmailHariH --> NotifHariH[Simpan Notifikasi]
    NotifHariH --> NextDipinjam
    
    TipePengingat -->|< 0 Terlambat| CekSudahTerlambat{Sudah Dikirim<br/>Terlambat Hari Ini?}
    CekSudahTerlambat -->|Ya| NextDipinjam
    CekSudahTerlambat -->|Tidak| EmailTerlambat[Kirim Email: Terlambat N Hari<br/>+ data.tanggal = hari_ini]
    EmailTerlambat --> NotifTerlambat[Simpan Notifikasi]
    NotifTerlambat --> NextDipinjam
    
    TipePengingat -->|> 1 Hari| NextDipinjam
    
    NextDipinjam{Berikutnya?}
    NextDipinjam -->|Ya| LoopDipinjam
    NextDipinjam -->|Tidak| EndScheduler2([Selesai])
    
    CekWaktu -->|Waktu Lain| EndScheduler3([Tidak Ada Job])
```

### Keterangan Activity

#### Notasi Umum
- **Rounded Rectangle**: Aktivitas/Proses
- **Diamond**: Decision Point (Ya/Tidak)
- **Rectangle with Border**: Sub-proses/Transaction
- **Circle Start/End**: Titik Mulai/Selesai

#### Poin Penting

1. **Validasi Bertingkat**: 
   - Form → Identitas → Ketersediaan → Aturan
   - Semua validasi gagal kembali ke form dengan pesan error spesifik

2. **Database Transaction**:
   - Ajuan, Verifikasi, Serah Terima, Pengembalian memakai DB::transaction
   - Rollback jika ada error di tengah proses

3. **Debounce Scan**:
   - Kode sama diabaikan dalam 2,5 detik
   - Cegah scan ganda dari kamera atau scanner USB

4. **Normalisasi QR**:
   - Buang karakter kontrol, spasi, prefix AIM `]Xn`
   - Uppercase semua huruf
   - Maksimal 100 karakter

5. **Email Notifikasi**:
   - Setiap perubahan status → email ke peminjam
   - Scheduler kirim pengingat tanpa duplikasi (cek data.tanggal di notifikasi)

6. **Penangguhan**:
   - Dihitung sejak tanggal pengembalian (bukan rencana)
   - Peminjam tidak bisa ajukan baru sampai penangguhan berakhir

---

**Versi**: 1.0  
**Tanggal**: 14 Desember 2026  
**Mitra**: Laboratorium Kultur Jaringan, Sekolah Vokasi IPB University
