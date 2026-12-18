# CLAUDE.md — Sistem Informasi Inventaris & Peminjaman Alat Lab Berbasis Web dengan QR Code

## Aturan kerja
- Gunakan bahasa Indonesia, penjelasan sederhana, kerjakan bertahap.
- Kerjakan HANYA sprint yang diminta. Jangan mengubah konsep, alur, atau struktur database tanpa bertanya dulu.
- Sebelum menulis kode di setiap sprint, tampilkan rencana singkat (file yang akan dibuat/diubah) dan tunggu persetujuan.
- Setelah setiap sprint: jalankan `php artisan migrate:fresh --seed` dan `php artisan test`, pastikan tidak error, lalu buat git commit dengan pesan "Sprint N: <ringkasan>".
- Jangan pernah commit file .env.
- Beri komentar singkat bahasa Indonesia di bagian logika penting.

## Lingkungan
- Windows + Laragon, PHP 8.1+, MySQL, Composer, Node.js
- Laravel 10.x (install dengan: composer create-project laravel/laravel:^10.0 .)
- URL lokal: http://peminjaman-barang.test, database: peminjaman_barang (user root, tanpa password)
- MAIL_MAILER=log untuk uji lokal

## Paket
- laravel/breeze (Blade + Tailwind) untuk autentikasi
- simplesoftwareio/simple-qrcode untuk generate QR
- html5-qrcode (JS) untuk scan via kamera — simpan lokal di public/vendor, bukan CDN
- barryvdh/laravel-dompdf (PDF), maatwebsite/excel (Excel)
- spatie/laravel-activitylog (audit log, opsional)

## Konteks
Mitra: Laboratorium Kultur Jaringan, Sekolah Vokasi IPB University (web khusus peminjaman alat lab). Peminjaman barang masih manual; sulit melacak peminjam, ketersediaan, dan keterlambatan.
Metode: Agile Scrum, 5 sprint. Tim 3 orang.

## Peran
- admin: verifikasi ajuan, scan serah-terima & pengembalian, kelola data, laporan, pengaturan
- peminjam (TANPA login, diubah setelah Sprint 5): lihat katalog, ajukan peminjaman dengan mengisi identitas (nama, NIM/NIP, email, no. HP, unit), cek status & batalkan dengan kode peminjaman + NIM atau tautan email bertanda tangan
Login hanya untuk admin. Semua route /admin dilindungi middleware role:admin. Menyembunyikan menu saja tidak cukup.

## Alur sistem
1. Peminjam mengajukan (halaman publik, tanpa login): isi identitas (prodi dari 17 pilihan atau Lainnya), pilih alat + jumlah, kategori (Laboratorium / Dibawa Pulang), tanggal & jam pinjam, tanggal & jam rencana kembali, tujuan, surat (opsional; wajib bila lama pinjam > pengaturan). Peminjam menerima kode PJM-… + QR-nya (layar & email).
2. Admin memverifikasi: identitas, ketersediaan pada rentang tanggal, aturan peminjaman.
3. Disetujui, atau ditolak dengan alasan wajib. Peminjam mendapat notifikasi lewat email.
4. Serah-terima: admin scan QR kode peminjaman (dari layar/email peminjam), cocokkan kartu identitas asli, lalu scan QR setiap unit. Sistem cek jenis unit sesuai ajuan, status unit tersedia, jumlah tidak melebihi yang disetujui. Setelah lengkap → status Dipinjam, unit → dipinjam.
5. Pengembalian: admin scan QR unit, pilih kondisi (baik/rusak/hilang), catat tanggal kembali. Boleh sebagian.
6. Sistem memperbarui status unit, riwayat, keterlambatan, penangguhan, dan laporan.
Cabang: ajuan disetujui yang tidak diambil → admin klik "Tandai tidak diambil" (kedaluwarsa), atau otomatis bila pengaturan kedaluwarsa_otomatis_hari > 0 (default 0 = mati); peminjam boleh membatalkan sebelum diambil; unit rusak/hilang tidak bisa dipinjam.

## Aturan bisnis (disimpan di tabel pengaturan, bisa diubah admin)
- Lama pinjam maksimal [7] hari (tanpa batas unit per ajuan; dihapus Sprint 6)
- Surat wajib bila lama pinjam lebih dari [3] hari (0 = tidak pernah wajib); alat bertanda hanya_di_lab tidak boleh dibawa pulang
- Tanpa denda. Peminjam yang mengembalikan terlambat ditangguhkan (tidak bisa mengajukan) selama [7] hari sejak tanggal pengembalian terlambat (0 = tanpa penangguhan)
- Peminjam yang punya pinjaman terlambat tidak boleh mengajukan baru
- Cek ketersediaan WAJIB menghitung ajuan berstatus disetujui/dipinjam yang rentang tanggalnya bertabrakan (mulai_A <= selesai_B dan selesai_A >= mulai_B), bukan hanya stok hari ini. Cek ulang di dalam DB::transaction saat admin menyetujui.

## Database
Semua primary key ULID (tanpa auto increment), foreign key `foreignUlid`.
- users: name, email, password (nullable — peminjam tanpa password), role (admin, peminjam), nomor_identitas, unit, no_hp, status (aktif, nonaktif). Peminjam dicocokkan berdasarkan nomor_identitas.
- kategori: nama
- (Dihapus Sprint 6) lokasi
- barang: kategori_id, kode (prefix kode unit, unik, 2–5 huruf/angka), metode_pencatatan (qr | jumlah, Sprint 6), hanya_di_lab (Sprint 7), nama, deskripsi, foto
- unit_barang: barang_id, kode_unit (unik, nullable — kosong untuk stok jumlah; isi QR, otomatis, contoh PRJ-001), kondisi (baik, rusak, hilang), status (tersedia, dipinjam, perbaikan, hilang), tanggal_perolehan, keterangan_perolehan (Sprint 7)
- peminjaman: kode_peminjaman (unik), user_id, tujuan, kategori_pemakaian (laboratorium | dibawa_pulang), surat_peminjaman (nullable, disk privat), tanggal_pinjam, jam_pinjam, tanggal_rencana_kembali, jam_rencana_kembali, status (menunggu, disetujui, ditolak, dipinjam, selesai, dibatalkan, kedaluwarsa), alasan_penolakan, diverifikasi_oleh, diverifikasi_pada, diserahkan_pada
- peminjaman_detail: peminjaman_id, barang_id, jumlah
- peminjaman_unit: peminjaman_id, unit_barang_id, dikembalikan_pada, kondisi_kembali, hari_terlambat, catatan
- pengaturan: key, value
- riwayat_kondisi_unit: unit_barang_id, jenis (pengembalian, ubah_manual, perbaikan_selesai), kondisi_lama, kondisi_baru, status_lama, status_baru, keterangan, dicatat_oleh, peminjaman_id (ditambahkan 21 Okt 2026)
"Terlambat" dihitung otomatis, bukan kolom.
Seeder: 2 admin (admin@, petugas@), 5 peminjam tanpa akun login (NIM format SV IPB, mis. J0301201001), 4 kategori alat lab (Alat Ukur & Analisis, Peralatan Inokulasi, Persiapan Media & Sterilisasi, Wadah & Gelas Kultur), 3 lokasi (Ruang Persiapan Media, Ruang Tanam Aseptik, Gudang Alat), 10 jenis alat kultur jaringan (MKR, PHM, HPS, TBA, BNS, PSN, MPP, CTP, ERL, STR), 30 unit, contoh transaksi di semua status.

## Menu
Admin (sidebar, urutan & deskripsi sebagai subjudul halaman):
- Dashboard — Ringkasan inventaris dan transaksi aktif
- Data Barang (Jenis Barang, Unit & Kondisi, Kategori, Cetak Label Barcode) — Pengelolaan data barang, jenis, kategori, unit, kondisi, lokasi, serta barcode
- Data Peminjam — Pengelolaan identitas dan riwayat peminjaman setiap peminjam
- Transaksi (Ajuan Peminjaman + badge, Peminjaman Aktif [+ tombol Catat Pengembalian], Jadwal Pemakaian, Riwayat Transaksi [+ Unduh PDF/Excel]) — Pengelolaan pengajuan, peminjaman aktif & pengembalian, jadwal pemakaian, dan riwayat transaksi
- Scan Barcode — Pemindaian barcode untuk mencatat penyerahan dan pengembalian barang
- Laporan (Pengembalian, Inventaris, Keterlambatan, Statistik Pemakaian — PDF/Excel, filter tanggal) — Rekapitulasi pengembalian, inventaris, keterlambatan, dan statistik pemakaian
- Pengaturan (Data Admin, Aturan Peminjaman) — Pengelolaan data admin dan aturan peminjaman
- avatar: profil, ganti password, logout
Peminjam (navbar publik): Katalog Barang, Jadwal Alat, Ajukan Peminjaman, Cek Status; tautan Login Admin.
Teknologi label tetap QR Code (dibaca scanner 2D & kamera); di menu disebut "barcode".
Responsif, menu aktif ditandai, pesan sukses/gagal jelas.

## Arsitektur
- Controller per peran: app/Http/Controllers/Admin, app/Http/Controllers/Peminjam
- Service: KetersediaanService, PeminjamanService (ajukan, setujui, tolak, serahkan, kembalikan — semua dalam DB::transaction), KeterlambatanService
- Validasi di Form Request; otorisasi dengan middleware/Policy; eager loading untuk hindari N+1
- Input scanner USB: auto-focus, proses otomatis saat Enter, cegah scan ganda, tampilkan pesan jika kode tidak dikenal

## Sprint
1. Analisis & perancangan: install Laravel 10 + Breeze, migration + model + relasi + seeder, middleware role, layout admin & peminjam, dashboard kosong
2. Web dasar: CRUD kategori, lokasi, barang, unit (kode otomatis), peminjam, pengaturan
3. Transaksi & laporan: ajuan, verifikasi, pembatalan, pengembalian, keterlambatan & denda, riwayat, dashboard, laporan PDF/Excel, notifikasi + scheduler
4. QR Code & scan: generate QR per unit, cetak label massal, kartu QR peminjam, scan kamera, input manual, pencocokan scan dengan ajuan
5. Hardware & pengujian: input scanner USB, penanganan error scan, Feature Test untuk ketersediaan, persetujuan, pencocokan scan, dan denda

## Catatan desain (disetujui di Sprint 1)
- Registrasi publik selalu role `peminjam`. Middleware `role` → 403 jika role tidak cocok; akun `nonaktif` otomatis logout.
- Prefix route: `/admin` (name `admin.`), `/peminjam` (name `peminjam.`). `/dashboard` redirect sesuai role.
- Kunci pengaturan (kini): lama_pinjam_maks, lama_penangguhan_hari, estimasi_peninjauan_hari, surat_wajib_lebih_dari_hari, kedaluwarsa_otomatis_hari, syarat_peminjaman, template_surat. (unit_maks_per_ajuan & batas_ambil_hari dihapus Sprint 6.)
- Tabel `notifications` ditambahkan di Sprint 3.

## Catatan desain (disetujui di Sprint 3)
- Lama pinjam = tanggal rencana kembali − tanggal pinjam (tgl 1 → tgl 8 = 7 hari).
- Ketersediaan (KetersediaanService): kapasitas = unit kondisi baik berstatus tersedia/dipinjam; terpakai = jumlah ajuan "disetujui" yang bertabrakan + unit BELUM kembali dari pinjaman "dipinjam" yang bertabrakan. Diubah di Sprint 5 (disetujui): pinjaman yang sudah terlambat memblokir SEMUA tanggal ke depan sampai unitnya kembali.
- (Diganti Sprint 7) Batas ambil lama dihapus; lihat "Tidak diambil" di catatan Sprint 7. Pengingat: peminjaman:pengingat 07:00 mengirim H-1, hari jatuh tempo, dan setiap hari selama terlambat; tidak dobel (H-1 & hari H sekali per peminjaman, terlambat sekali per tanggal). Keduanya punya opsi --tanggal untuk uji manual.
- Serah-terima Sprint 3 lewat form pilih/ketik kode unit; Sprint 4 (scan QR) memanggil PeminjamanService::cekUnitUntukSerah() dan serahkan() yang sama.
- (Dihapus) Denda: kolom peminjaman_unit.denda di-drop lewat migration 2026_10_19_000001; hari_terlambat tetap disimpan per unit.
- Nama mitra untuk kop laporan/email: MITRA_NAMA di .env (config/peminjaman.php).

## Catatan desain (disetujui di Sprint 4)
- (Diubah 15 Des 2026, disetujui) Isi QR unit = alamat {APP_URL}/u/{kode_unit} (QrService::isiUnit, memakai APP_URL bukan host request). Dipindai kamera HP → route publik peminjam.unit.pinjam (Peminjam\PindaiQrController::unit) → redirect ke /ajuan?barang_id=… (kode tak dikenal → katalog + pesan). QR per jenis alat (label rak/wadah, terutama alat stok jumlah) = {APP_URL}/a/{kode_barang} (QrService::isiJenis, route peminjam.jenis.pinjam → PindaiQrController::jenis); dicetak di admin.label-jenis (/admin/label-jenis, filter metode bawaan jumlah / kategori / barang[], tombol "QR Rak" di detail jenis barang). Scan admin menolak QR jenis dengan pesan jelas. Scan admin/scanner USB mengambil kode dari alamat (ScanService::normalisasi & bersihkanKode di scan-qr.js); label lama berisi kode langsung tetap terbaca. Label dicetak ulang bila APP_URL berubah. (Kartu QR peminjam PMJ.… dihapus — lihat catatan clean code.)
- Halaman /admin/scan: mode serah|kembali. Langkah 1 ScanService::cari() (PJM-… atau kode unit untuk pengembalian); langkah 2 ScanService::cekUnit() per scan (JSON, daftar unit disimpan di browser); langkah 3 form ke endpoint serahkan/pengembalian.store yang sama dengan form (dari_scan=1 → kembali ke halaman scan).
- html5-qrcode 2.3.8 disimpan di public/vendor/html5-qrcode (bukan CDN). Kamera butuh HTTPS atau localhost.
- Debounce kamera: kode sama diabaikan 2,5 detik.

## Catatan desain (Sprint 5)
- Logika halaman scan ada di resources/js/scan-qr.js, didaftarkan via Alpine.data('halamanScan') di app.js (harus sebelum Alpine.start()).
- Scanner USB: penangkap keydown global (ketikan < 50 ms/karakter + Enter/Tab = scan) walau fokus di luar input; antrean berurutan; debounce 2,5 detik untuk kamera & scanner (ketik manual tidak); indikator "Scanner siap".
- Foto QR (tanpa HTTPS): tombol "Foto QR dengan kamera HP" = input file accept=image/* capture=environment → scanFoto() memperkecil foto ke 1600 px lalu Html5Qrcode.scanFile(); hasil masuk proses(..., 'foto') tanpa saringan scan ganda. Kamera langsung tetap butuh HTTPS/localhost.
- Normalisasi kode (browser & ScanService::normalisasi): buang karakter kontrol, prefix AIM "]Xn", spasi; huruf besar; maks 100 karakter.
- Dokumen pengujian: docs/STLC.md.

## Catatan desain (perubahan setelah Sprint 5, disetujui)
- Peminjam tanpa login: route publik /, /katalog/{barang}, /ajuan, /status, /status/{kode} (nama route peminjam.*). Registrasi dihapus; login & reset password hanya role admin.
- IdentitasPeminjamService: NIM terdaftar → email harus sama (dicegah pengalihan email); NIM baru → email belum dipakai; peminjam nonaktif ditolak; nama/email tidak ditimpa dari form, unit & no. HP diperbarui.
- Akses halaman status: kode + NIM (StatusController, disimpan di session), tautan URL::signedRoute di email, atau langsung setelah mengirim ajuan. POST /ajuan & /status dibatasi throttle 10/menit + honeypot "website".
- Notifikasi peminjam hanya email (+ AjuanTerkirim berisi kode); tetap dicatat di tabel notifications.
- Pengaturan > Data Admin (AkunAdminController, {akunAdmin} hanya role admin): tidak bisa menonaktifkan/menghapus diri sendiri, minimal satu admin aktif, admin yang pernah memverifikasi tidak bisa dihapus.
- Kartu QR peminjam diganti QR kode peminjaman.

## Catatan desain tampilan (disetujui)
- Warna tunggal: gradasi Marian Blue, skala `marian-50 … marian-950` (#263C92 = marian-800) di tailwind.config.js; `indigo` dipetakan ke skala yang sama. Merah hanya untuk pesan gagal/ditolak/hilang.
- Gaya halaman publik mengikuti referensi kartu membulat (rounded-4xl/5xl, shadow-lembut): navbar pil, hero gradasi + ilustrasi SVG kultur jaringan (ganti foto: taruh public/images/hero-lab.jpg), kartu fitur, kartu aturan, kategori bento, katalog `x-kartu-alat`, banner alur, footer gradasi.
- Card dikurangi (disetujui): fitur beranda = ikon + teks tanpa kotak; aturan + cek status = satu pita gradasi; kartu kategori bento dihapus; langkah alur tanpa kotak; detail alat & halaman status = satu panel (`x-detail-peminjaman polos`); ringkasan form ajuan satu kartu; dashboard admin = satu strip statistik bersekat. Kartu alat katalog tetap.
- Katalog di beranda (#katalog, tanpa halaman terpisah) bergaya etalase toko: sidebar filter kiri (Cari nama/kode, Cek Tanggal mulai–selesai → sisa unit dihitung KetersediaanService untuk rentang itu, Hanya yang tersedia, Kategori + jumlah, Lokasi, Paling Sering Dipinjam = top 3 jumlah unit dari pinjaman dipinjam/selesai), tanpa pilihan Urutkan (selalu nama A–Z) dan tanpa teks jumlah hasil; paginasi bawaan juga tanpa ringkasan (nama, nama_desc, sisa), grid 9 alat/halaman. Validasi di Peminjam\KatalogRequest; filter tersedia dikerjakan di koleksi lalu LengthAwarePaginator. Responsif katalog: HP tegak 2 kolom + tombol "Filter" yang membuka laci filter dari kiri; ≥640 px 3 kolom; ≥768 px sidebar langsung tampil + 2 kolom; ≥1024 px 3 kolom; ≥1280 px 4 kolom. Kartu alat ukuran ringkas sampai lg.
- Foto contoh alat disimpan per alat dasar di database/seeders/foto/{slug}.jpg (mis. erlenmeyer.jpg untuk semua ukuran Erlenmeyer; foto Wikimedia Commons; ikut git); MasterBarangSeeder menyalinnya per kode ke storage public (barang/{KODE}.jpg) dan mengisi kolom foto, jadi migrate:fresh --seed tidak menghilangkan foto. Kredit (pembuat, lisensi, md5 isi file) di config/kredit_foto.php; App\Support\KreditFoto mencocokkan md5 → keterangan "Foto ilustrasi: …" di detail alat (hilang bila admin mengganti foto) dan halaman publik /sumber-foto (peminjam.sumber-foto, tautan di footer). Foto pengganti dari Commons → perbarui md5 & kredit di config. Foto yang diunggah admin setelah itu tetap hilang saat migrate:fresh — tambahkan ke folder seeder bila ingin permanen.
- Foto jenis barang dipotong di browser sebelum diunggah (Cropper.js 1.6.2 via npm/Vite, resources/js/potong-foto.js, Alpine.data('potongFoto')): bentuk persegi (default, sesuai kartu katalog) / 4:3 / bebas, zoom, putar; hasil JPEG maks 1200 px menggantikan file di input. Validasi server tetap BarangRequest.
- Palet 80/15/5: Marian Blue (utama), Gold `gold` #FED80B (15%), Vivid Magenta `magenta` #E01184 (5%) di tailwind.config.js. Nuansa per section beranda: hero = gradasi biru tua; fitur = panel putih + ikon emas; aturan + cek status = pita gradasi biru; katalog = latar biru muda; cara meminjam = biru tua + nomor langkah magenta. Kartu alat: outline magenta saat hover/klik.
- Responsif & fleksibel: grid `repeat(auto-fit|auto-fill, minmax(min(100%,Xrem),1fr))` dan ukuran huruf `clamp()`; tanpa scroll horizontal di 360 px.
- Komponen: `x-ikon-alat` (ikon garis per jenis alat/kategori), `x-ilustrasi-lab`, `x-kartu-alat`. Font: Plus Jakarta Sans (bunny.net).
- Info lab di config/peminjaman.php: MITRA_NAMA, MITRA_SINGKAT, MITRA_ALAMAT, MITRA_JAM_LAYANAN.

## Catatan desain (clean code, disetujui)
- Primary key ULID (trait HasUlids) di semua tabel aplikasi; validasi id memakai rule `ulid`. Tabel notifications: uuid + ulidMorphs. Hanya tabel internal `migrations` yang tetap auto increment.
- Field ganda dihapus: `peminjaman_unit.diserahkan_pada` (waktu serah-terima cukup di `peminjaman.diserahkan_pada`).
- Nilai status/peran memakai PHP Enum di app/Enums (Peran, StatusAkun, StatusPeminjaman, StatusUnit, KondisiUnit) + cast Eloquent; Form Request memakai Rule::enum. Bandingkan dengan Enum, bukan string.
- Kartu QR peminjam PMJ.… beserta logikanya dihapus; kode PMJ lama dianggap "QR tidak dikenal".
- Menu sidebar admin disiapkan App\View\Composers\AdminLayoutComposer (didaftarkan di AppServiceProvider).
- (Dihapus) Helper `rupiah()` & app/helpers.php — tidak dipakai sejak denda dihapus. Komponen Breeze modal/nav-link/responsive-nav-link juga dihapus.
- "Admin aktif" selalu lewat scope `User::admin()->aktif()`.
- Kode mati dihapus: Sanctum + routes/api.php, verifikasi email & konfirmasi password Breeze, failed_jobs/personal_access_tokens.
- Kolom users.email_verified_at di-drop lewat migration 2026_10_24_000001 (tidak dipakai sejak verifikasi email dihapus).
- Format kode: Laravel Pint (`vendor\bin\pint`).

## Catatan desain (denda dihapus, disetujui)
- Fitur denda tidak dipakai. Migration baru 2026_10_19_000001_hapus_denda_tambah_penangguhan: drop peminjaman_unit.denda, hapus pengaturan denda_per_hari, tambah lama_penangguhan_hari (default 7). Migration lama tidak diubah.
- KeterlambatanService (pengganti DendaService): hariTerlambat(), penangguhanBerakhir(User) = tanggal kembali terlambat terakhir (startOfDay) + N hari; pesanPenangguhan() dipakai AjuanRequest (error di kolom NIM) & PeminjamanService::ajukan().
- Jumlah keterlambatan per peminjam: scope User::withJumlahTerlambat() (peminjaman yang punya unit hari_terlambat > 0 atau sedang terlambat) → Data Peminjam (index & detail) dan panel verifikasi ajuan.
- Pengingat email: PengingatPengembalian (H-1), PengingatJatuhTempo (hari H), PengingatTerlambat (tiap hari, data.tanggal untuk cegah dobel). Email tidak menyebut denda; PengembalianDicatat menyebut tanggal boleh mengajukan lagi bila terlambat.
- Laporan "statistik" (Statistik Pemakaian) menggantikan "denda": per jenis alat, jumlah transaksi & unit dipinjam berdasarkan tanggal serah-terima, urut terbanyak; alat tanpa pemakaian tetap tampil; ringkasan paling sering/jarang. /admin/laporan/denda → 404.
- Dashboard: kartu "Denda bulan ini" diganti "Kembali terlambat (bulan ini)". Beranda: pita aturan menampilkan lama penangguhan.

## Catatan desain (bukti, pembatalan email, syarat — disetujui)
- Bukti peminjaman PDF: BuktiPeminjamanService (dompdf, A4, font subset ±25 KB), view resources/views/pdf/bukti-peminjaman.blade.php berisi kop lab, kode PJM + QR (SVG data URI), identitas peminjam, daftar barang & unit diserahkan, tanggal pinjam/rencana kembali, kolom tanda tangan peminjam & petugas. Route admin.peminjaman.bukti (tombol "Cetak Bukti (PDF)" di detail transaksi) dan dilampirkan di email AjuanDisetujui.
- Pembatalan dari email: StatusController::tautanBatal() = URL::temporarySignedRoute('peminjam.status.batal.konfirmasi', berlaku s/d tanggal rencana kembali). GET (middleware signed) = halaman konfirmasi peminjam/status/batal.blade.php; POST ke URL yang sama (tanda tangan ikut) atau lewat akses sesi. Tautan ada di email AjuanTerkirim & AjuanDisetujui. Tetap hanya status menunggu / disetujui yang belum diambil (StatusPeminjaman::bisaDibatalkan); status dibatalkan sudah ada sejak Sprint 1.
- Syarat peminjaman: migration 2026_10_19_000002 mengubah pengaturan.value menjadi TEXT. Pengaturan::SYARAT_PEMINJAMAN + Pengaturan::teks(), default di TEKS_DEFAULT, diubah admin di Aturan Peminjaman (textarea, 10–3000 karakter). Form ajuan menampilkan syarat + checkbox wajib `setuju_syarat` (rule accepted).

## Catatan desain (surat peminjaman, disetujui)
- Migration 2026_10_19_000003: kolom peminjaman.surat_peminjaman (string nullable). File surat wajib di form ajuan (bagian 6, paling akhir): required|file|mimes:pdf,doc,docx|max:4096; disimpan di disk local (privat) folder surat/, dihapus lagi bila ajuan gagal diproses. Admin membuka lewat admin.peminjaman.surat (tombol "Lihat Surat Peminjaman" + checklist di panel verifikasi).
- Kotak info di atas form ajuan: "Surat peminjaman wajib disiapkan…" + tombol "Buka Template Surat" (route publik peminjam.ajuan.template) dan "Estimasi peninjauan maksimal N hari kerja".
- Template bawaan: resources/template/template-surat-peminjaman-alat.docx (diadaptasi dari format surat permohonan SV IPB). Admin bisa menggantinya di Aturan Peminjaman (upload DOCX/DOC/PDF → disk public template/, path di pengaturan template_surat). Pengaturan baru: estimasi_peninjauan_hari (default 2).
- Tes: Storage::fake('local') di tests/TestCase.php supaya unggahan tes tidak ditulis ke storage asli.

## Catatan audit (20 Okt 2026)
- Upload: ekstensi file disimpan selalu dari isi file ($file->extension()), jangan getClientOriginalExtension().
- Ekspor Excel: LaporanExport extends DefaultValueBinder + WithCustomValueBinder; teks diawali = + - @ tab CR (bukan angka) dipaksa TYPE_STRING. Baris kosong di array ekspor ditulis [''] (bukan []).
- tests/Feature/SemuaHalamanTest.php membuka semua route GET dengan data seeder — jalankan setelah menambah halaman.
- Untuk produksi: APP_DEBUG=false, APP_URL domain asli + HTTPS, php artisan storage:link, cron `php artisan schedule:run` tiap menit (kedaluwarsa & pengingat), SMTP untuk email.

## Catatan desain (Jadwal Pemakaian Alat, disetujui)
- Halaman admin /admin/jadwal (admin.jadwal, menu Transaksi) dan publik /jadwal (peminjam.jadwal, navbar "Jadwal Alat"); komponen bersama x-jadwal, data dari JadwalService::susun(mulai, filter, publik), validasi JadwalRequest (mulai, kategori_id, lokasi_id, barang_id, q, tab=tanggal|alat|minggu); detail alat punya tombol "Lihat Alat Ini dalam Matriks" → /jadwal?barang_id=… (pita "Tampilkan semua alat"). Tidak ada perubahan database.
- Tab Per Tanggal: baris = unit, kolom = 14 hari. Unit yang sudah diserahkan memakai data asli (dipinjam / terlambat sampai hari ini); ajuan disetujui (dan menunggu, khusus admin) ditempatkan ke unit kosong pertama dari jenisnya hanya untuk tampilan. Unit perbaikan/hilang = abu-abu "Tidak tersedia".
- Tab Per Alat: terpakai/kapasitas per hari dari KetersediaanService (ajuan menunggu tidak dihitung). Tab Ringkasan Mingguan: tingkat pemakaian %, ajuan, unit diserahkan, kembali terlambat, sedang terlambat, 3 alat terpopuler.
- Publik: tanpa nama peminjam, kode PJM, dan ajuan menunggu; sel kosong/sisa > 0 menaut ke /ajuan?barang_id=…&tanggal_pinjam=… (AjuanController mengisi tanggal; tanggal lampau diganti hari ini).
- Warna: putih tersedia, gold menunggu (admin), marian-300 disetujui/dipesan, marian-800 dipinjam, red-600 terlambat, abu tidak tersedia.

## Catatan desain (menu dirampingkan, disetujui)
- Halaman/menu Transaksi → Pengembalian (route admin.pengembalian.index) dihapus; pencatatan tetap lewat tombol "Catat Pengembalian" di Peminjaman Aktif / detail transaksi / Scan (route pengembalian.create & store tetap). /admin/pengembalian → 404.
- Laporan Transaksi (jenis "peminjaman") dihapus dari Laporan; diganti tombol Unduh PDF/Excel di Riwayat Transaksi (RiwayatController ?format=pdf|excel) yang mengikuti filter status, kata kunci, dan rentang tanggal. LaporanService::riwayat() + LaporanService::unduh() dipakai bersama halaman Laporan. /admin/laporan diarahkan ke laporan pengembalian.

## Catatan desain (rapikan + fitur 21 Okt 2026, disetujui)
- Data Peminjam tanpa "Tambah Peminjam": resource peminjam ->except(['create','store']); peminjam dibuat otomatis lewat ajuan. Admin hanya lihat/ubah/nonaktifkan.
- Teks syarat di form ajuan dilipat (line-clamp-3 + tombol "Baca selengkapnya", Alpine); checkbox setuju tetap wajib.
- Seeder: database/seeders/surat/contoh-surat.pdf (ikut git) disalin ke disk local surat/{kode}.pdf untuk setiap transaksi contoh.
- Riwayat kondisi unit: migration 2026_10_21_000001, model RiwayatKondisiUnit, KondisiUnitService::catat() (riwayat hanya ditulis bila kondisi/status berubah) dipakai PeminjamanService::kembalikan (jenis pengembalian), UnitBarangController::update (ubah_manual, field keterangan opsional), dan perbaikanSelesai() (route admin.unit.perbaikan-selesai, keterangan wajib 5–500, hanya unit berstatus perbaikan → baik + tersedia, lockForUpdate). Riwayat tampil di halaman ubah unit; tautan "Perbaikan selesai" di daftar unit & detail jenis barang.
- Tombol WhatsApp: App\Support\WhatsApp (nomor 08…/+62…/8… → 628…, validasi 628 + 7–12 digit; tautan wa.me + pesan pengingat terlambat), komponen x-admin.tombol-wa di Peminjaman Aktif (baris terlambat) dan detail transaksi terlambat. Tidak tampil bila no. HP kosong/tidak valid. Tanpa API — admin mengirim dari WhatsApp sendiri.
- Grafik Dashboard: Chart.js 4.4.4 (npm, dynamic import di resources/js/grafik-dashboard.js → chunk terpisah, hanya dimuat di Dashboard; Alpine.data('grafikDashboard')). Dua grafik batang satu warna marian-800: peminjaman per bulan (6 bulan, berdasarkan diserahkan_pada) dan 5 alat terpopuler (jumlah unit diserahkan, 6 bulan). Tabel alternatif di <details> "Lihat tabel".

## Catatan desain (tampilan Laporan gaya kartu, disetujui)
- Halaman admin/laporan/show: 4 kartu angka (komponen x-admin.kartu-angka, gradasi marian-800→500, batang mini hiasan, garis tepi magenta bila angka perlu perhatian), "Rincian ringkasan" lipat (<details>), judul besar tipis + pil Jenis (select pindah laporan) / Periode / PDF / Excel, lalu baris kartu: kolom utama di baris, kolom lain + tautan aksi di panel detail yang dibuka dengan klik (Alpine). HP: kartu 2×2, baris bertumpuk dengan label kecil.
- Data tampilan di LaporanService kunci "web" (kartu, utama = indeks kolom => lebar grid, pil, aksi per baris); PDF/Excel tetap hanya memakai judul/periode/kolom/baris/ringkasan. Aksi: inventaris → Buka unit (& perbaikan), pengembalian/keterlambatan → Buka transaksi, keterlambatan berjalan → WhatsApp, statistik → Lihat jadwal alat.

## Catatan desain (pilih banyak + hapus terpilih, disetujui)
- Enam halaman (Jenis Barang, Unit & Kondisi, Kategori, Lokasi, Data Peminjam, Data Admin): checkbox per baris + "pilih semua di halaman ini" (Alpine.data('pilihBanyak'), resources/js/pilih-banyak.js) dan bilah x-admin.bilah-pilih (muncul saat ada pilihan, konfirmasi browser sebelum hapus). Unit: checkbox dipakai bersama untuk Cetak label terpilih (form GET "form-label").
- Route DELETE admin.{kategori|lokasi|barang|unit|peminjam|akun-admin}.hapus-terpilih (didaftarkan sebelum resource) → method hapusTerpilih() memakai trait App\Http\Controllers\Concerns\HapusBanyak: validasi id[] (1–100, ulid), DB::transaction + lockForUpdate, data dicek satu per satu, yang dilindungi dilewati dan disebutkan di pesan ("2 unit berhasil dihapus. 1 dilewati: PRJ-001 (tercatat di riwayat peminjaman).").
- Satu sumber aturan hapus: alasanTidakBisaDihapus() di model Kategori, Lokasi, Barang, UnitBarang, User (admin: akun sendiri / pernah memverifikasi / admin aktif terakhir; peminjam: punya riwayat) — dipakai hapus satuan dan hapus banyak. Akun sendiri tidak diberi checkbox.

## Catatan desain (Sprint 6, dari commit 5e57548)
- Lokasi dihapus (tabel, menu, filter). Barang punya metode_pencatatan: `qr` (unit berkode, scan per unit) atau `jumlah` (stok tanpa kode; serah-terima/pengembalian dengan isian jumlah, kode_unit NULL).
- Pengaturan unit_maks_per_ajuan & batas_ambil_hari dihapus. Jadwal publik /jadwal dihapus (jadwal hanya admin).
- Migration 2026_11_22_000001 menyalin isi kode_unit sebelum kolom dibuat nullable (perbaikan 6f0bdb7 — versi awal menghapus semua kode unit).

## Catatan desain (Sprint 7, disetujui 11 Des 2026)
- Form ajuan: urutan Identitas → Alat → Kategori Peminjaman (enum KategoriPemakaian: laboratorium | dibawa_pulang) → Tanggal & Jam → Tujuan * → Syarat → Surat. Prodi: 17 pilihan + "Lainnya" (AjuanRequest::LAINNYA) dengan isian unit_lainnya yang disimpan ke users.unit.
- Jam (peminjaman.jam_pinjam / jam_rencana_kembali, `time`) hanya dicatat & ditampilkan (Peminjaman::waktuPinjam()/waktuRencanaKembali()); ketersediaan tetap dihitung per tanggal. Hari sama → jam kembali harus > jam pinjam.
- Surat peminjaman opsional; wajib bila lama pinjam > Pengaturan::SURAT_WAJIB_LEBIH_DARI_HARI (default 3, 0 = tidak pernah). Tanda * di form muncul otomatis (Alpine) sesuai durasi.
- barang.hanya_di_lab (checkbox di form jenis barang): ajuan Dibawa Pulang yang memuat alat itu ditolak di AjuanRequest (error di kolom kategori_pemakaian). Seeder: LAF, Autoclave, Oven, Centrifuge, Elektroforesis, Water Bath, Shaker, Refrigerator.
- Tidak diambil: PeminjamanService::tandaiTidakDiambil() (route POST admin.peminjaman.tidak-diambil, hanya status disetujui & sejak tanggal pinjam) → kedaluwarsa + email AjuanKedaluwarsa. prosesKedaluwarsa() (peminjaman:kedaluwarsa 00:05, opsi --tanggal) memakai Pengaturan::KEDALUWARSA_OTOMATIS_HARI (default 0 = mati): kedaluwarsa bila hari ini > tanggal pinjam + N.
- Inventaris: menu aksi dropdown x-admin.menu-aksi / x-admin.menu-aksi-item (panel position:fixed) di Jenis Barang, Unit & Kondisi, detail jenis barang. unit_barang.keterangan_perolehan + panel "Riwayat Penerimaan" (kelompok tanggal & keterangan perolehan) di detail jenis barang & kolom di Laporan Inventaris. Tambah stok jumlah maks 1.000 sekali simpan, unit ber-QR maks 50. Varian/tipe alat (mis. Autoclave beberapa tipe) dicatat sebagai jenis barang terpisah.
- Jadwal admin: balok menampilkan jam; bilah atas admin z-[25] supaya tidak tertimpa kolom unit yang sticky saat digulir di HP.
- Dashboard: ?periode=3|6|12 (DashboardController::PERIODE, default 6); grafik per bulan, Most Borrowed Items (unit), Frekuensi penggunaan alat (transaksi). Laporan Statistik: kunci "grafik" di LaporanService (web saja) — paling sering dipinjam, frekuensi, rekap per bulan. resources/js/grafik-dashboard.js = grafik generik [{ref,label,nilai,jenis,horizontal,satuan}]. Jenis grafik (disetujui 15 Des 2026): per bulan = area/garis (jenis 'area', monotone), Most Borrowed = batang horizontal, Frekuensi = batang vertikal (label sumbu dipendekkan, nama lengkap di tooltip).
- Node/npm Laragon: C:\laragon\bin\nodejs\node-v18 (tambahkan ke PATH untuk `npm run build`).

## Catatan desain (audit bug 17 Des 2026, disetujui)
- Ajuan yang tanggal rencana kembalinya sudah lewat tidak bisa disetujui; serah-terima hanya dari tanggal pinjam s/d tanggal rencana kembali (setelah itu: "Tandai tidak diambil").
- Semua notifikasi lewat PeminjamanService::beriTahu() (try/catch + report): email gagal tidak membatalkan/menggagalkan proses yang sudah tersimpan.
- Cek status: NIM tidak peka huruf besar/kecil. Kode jenis barang "PJM" dicadangkan (ditolak).
- KetersediaanService::peringatanKekurangan(): peringatan (flash error) bila ubah unit / pengembalian rusak membuat ajuan disetujui kekurangan stok; perubahan tetap disimpan.
- Pengembalian dari halaman scan (dari_scan=1) selalu bertanggal hari ini menurut server.
- Tes: tests/Feature/AuditBug17DesTest.php; log di docs/STLC.md bagian 16.

## Catatan desain (ajuan bersaing, disetujui 18 Des 2026)
- Ajuan "menunggu" tetap TIDAK mengurangi stok. KetersediaanService::hitung() kini juga mengembalikan `diajukan` (jumlah unit ajuan menunggu lain yang bertabrakan) sebagai informasi antrean; ajuanBersaing(Peminjaman) = daftar ajuan menunggu lain untuk alat & tanggal yang sama (urut created_at).
- Publik: kartu alat, detail alat, dan form ajuan (endpoint /ketersediaan kini JSON {barang_id: {sisa, diajukan}}) menampilkan "N unit sedang diajukan orang lain" (magenta).
- Panel verifikasi admin: kolom "Diajukan lain", kotak gold daftar ajuan bersaing (+ label "diajukan lebih dulu"); bila stok sudah tidak cukup, tombol Setujui nonaktif dan tombol "Tolak (stok tidak cukup)" berisi saran alasan (PeminjamanService::saranAlasanStokKurang).
- setujui() melempar StokTidakCukupException (turunan PeminjamanException, membawa saranAlasan); AjuanController mem-flash `saran_tolak` → form Tolak terbuka otomatis dengan alasan terisi (bisa diubah). Tes: tests/Feature/Transaksi/AjuanBersaingTest.php; STLC bagian 17.
