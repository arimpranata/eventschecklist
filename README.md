# EventChecklist — Tema & Plugin WordPress untuk Event Planner

Paket WordPress untuk mengelola **banyak event sekaligus** beserta vendor, tim, dan seluruh checklist persiapannya. Semua progres terlihat di satu dasbor: timeline, files, divisi, vendor, tim inti, tim pendukung, surat-menyurat, RAB, proposal sponsor, dan **daftar desain** yang harus dikerjakan.

| Folder | Isi |
|---|---|
| `plugin/eventchecklist` | Plugin inti: data, hak akses, login sosial, laporan, UU PDP |
| `theme/eventchecklist-theme` | Tema landing page + kanvas aplikasi layar penuh |
| `docs/screenshots` | Tangkapan layar hasil uji |
| `build.sh` | Membuat `dist/eventchecklist-plugin.zip` dan `dist/eventchecklist-theme.zip` |

![Ringkasan event](docs/screenshots/04-overview.png)

## Fitur

- **Multi event**: tiap event punya anggota, peran, dan data sendiri. Pengalih event di sidebar.
- **10 modul checklist**, masing-masing dengan field lengkap: judul, deskripsi, status, progres %, target, tanggal mulai, deadline, prioritas, PIC, divisi, vendor, unggah file **atau tempel link**, komentar, dan riwayat aktivitas.
  - **Timeline**: milestone H-60 s.d. H+14 (tampilan Gantt di laporan).
  - **Daftar Desain**: jenis desain, ukuran/format, kanal, revisi, link referensi, file final, alur *Brief → Draft → Review → Revisi → Disetujui → Final*. Tampilan tabel atau **papan Kanban** (drag & drop).
  - **Files**: repositori dokumen event, file disimpan privat.
- **Lampiran link (semua modul & divisi)**: selain upload ke server, tempel link Google Drive/Docs, Canva, Figma, Dropbox, OneDrive/SharePoint, WeTransfer, Notion, YouTube, dll. Cocok untuk file desain besar tanpa membebani hosting. Link tampil dengan ikon layanan, label *Draft/Final/Referensi*, dibuka di tab baru, dan hanya terlihat oleh anggota tim yang berhak.

  ![Lampiran file & link](docs/screenshots/13-lampiran-link.png)
  - **Divisi**, **Tim Inti**, **Tim Pendukung**, **Vendor** (kontrak, nilai, pembayaran).
  - **Surat-menyurat**: nomor surat, masuk/keluar, tujuan, tanggal kirim/balas.
  - **RAB**: qty × harga satuan dihitung otomatis, realisasi, persetujuan.
  - **Proposal Sponsor**: paket, nilai, tahap pipeline hingga deal.
- **Template event** siap pakai: 7 divisi, 16 milestone, 15 item desain, 5 surat, 6 baris RAB.
- **Aksi cepat**: ubah status langsung dari tabel (REST), ubah status massal, filter & pencarian, ekspor CSV.
- **Laporan**: untuk Ketua Event (seluruh event), Ketua Divisi (divisinya), dan anggota (tugas saya): progres per modul, kesehatan event, Gantt, rekap desain, keuangan RAB vs realisasi & sponsor, item terlambat, beban kerja. Bisa dicetak / simpan PDF.
- **Pengingat email harian** untuk tugas yang mendekati atau melewati deadline, plus notifikasi penugasan, komentar, dan undangan.
- **Pendaftaran**: email biasa atau **Google** (Gmail). Undangan via email otomatis terhubung saat orang itu mendaftar.
- **Gabung ke event**:
  - **Link undangan**: Admin Event membuat link dengan peran (Ketua Divisi, Team, Vendor, Pengamat), divisi, masa berlaku, dan batas pemakaian. Orang yang mendaftar atau masuk lewat link langsung menjadi anggota. Link bisa dicabut kapan saja.
  - **Permintaan bergabung**: bila event mengaktifkan *Terima permintaan bergabung*, calon anggota memilih event saat mendaftar (atau dari dashboard). Ketua/Admin event mendapat email, lalu menyetujui (sekalian menetapkan peran & divisi) atau menolak.
- **wp-admin bermerek**: Pengaturan, Pengguna & Peran (filter per peran, cari, metode masuk, jumlah event), dan Log PDP (filter, cari, ekspor CSV).

## Hak akses

Peran global (WordPress):

| Peran | Bisa |
|---|---|
| Administrator | Semua event, pengaturan, pengguna & peran, log persetujuan |
| Admin Event | Membuat event baru dan mengelola event miliknya |
| Team Event | Ikut sebagai tim di event tempat dia diundang |
| User Biasa | Hanya event tempat dia diundang (mis. sebagai vendor/pengamat) |

Peran per event:

| Peran event | Lihat | Ubah | Setujui |
|---|---|---|---|
| Ketua Event | Semua modul & laporan event | Semua | Desain, vendor, RAB |
| Admin Event | Semua | Semua, kelola anggota | Desain, vendor, RAB |
| Ketua Divisi | Semua modul tim | Item divisinya | Desain divisinya |
| Tim | Semua modul tim | Item yang ditugaskan / dibuatnya | — |
| Vendor | Timeline, Desain, Files, Vendor — hanya yang terkait vendornya | Status & file item vendornya | — |
| Pengamat | Modul non-rahasia (tanpa RAB, sponsor, surat) | — | — |

Setiap pengguna hanya bisa membuka event tempat ia menjadi anggota (Administrator melihat semua).

### Mengatur anggota & menu dari wp-admin

- **Event Check List → Pengguna & Peran**: setiap pengguna menampilkan event dan perannya. Klik **Tambah ke event** untuk langsung memasukkan pengguna baru ke event, memilih peran dan divisi (pengguna mendapat email). Tab **Belum di event** dan angka di menu menandai pendaftar baru yang belum ditempatkan. Tombol × mengeluarkan dari event.
- **Event Check List → Akses Menu**: centang menu dashboard event (Ringkasan, tiap modul, Laporan, Anggota & Akses) yang boleh dibuka tiap peran. Menu yang tidak dicentang disembunyikan dan diblokir walau alamatnya dibuka langsung. Bila Ringkasan ditutup, anggota diarahkan ke menu pertama yang dibuka. Vendor tetap terbatas pada Timeline, Desain, Files, dan data vendornya. Tombol *Kembalikan bawaan* tersedia.
- **Jabatan Team**: selain *Team* biasa ada *Team · Desain*, *Team · Marketing*, *Team · Akunting*, *Team · Sponsorship*, dan *Team · Administrasi*. Haknya sama dengan Team, tetapi tiap jabatan punya kolom sendiri di **Akses Menu** (bawaan: Desain → Daftar Desain & Vendor; Marketing → Desain, Sponsor, Vendor; Akunting → RAB, Vendor, Sponsor, Surat; Sponsorship → Proposal Sponsor, Surat, Desain; Administrasi → Surat & Vendor; plus Ringkasan, Timeline, Files, Divisi, Team, Laporan, Anggota).
- **Event Check List → Riwayat & Log**: semua masuk, gagal masuk, keluar, halaman yang dibuka, akses yang ditolak, unduhan/buka link, setiap aksi form (beserta hasilnya), dan ubah cepat (drag status/jadwal). Filter per pengguna, event, jenis, tanggal; ekspor CSV. Pengguna melihat riwayat masuk akunnya sendiri di Profil.

| | |
|---|---|
| ![Tambah ke event](docs/screenshots/14-admin-tambah-ke-event.png) | ![Akses menu per peran](docs/screenshots/15-akses-menu-per-peran.png) |
| ![Riwayat akses](docs/screenshots/16-riwayat-akses.png) | ![Popup data pribadi](docs/screenshots/17-popup-data-pribadi.png) |
| ![Akses menu per jabatan Team](docs/screenshots/19-akses-menu-jabatan.png) | ![Dashboard Administrator](docs/screenshots/18-dashboard-administrator.png) |

## Demo publik

Dua event contoh, **Bali Authentic Gastronomy 2026** (selesai, 97%) dan **Sanur Village Festival 2027** (persiapan, 35%), bisa dibuka pengunjung tanpa akun dalam mode **hanya-baca**. Halaman depan tema menampilkan keduanya sebagai studi kasus dengan tombol *Buka dashboard demo* dan *Lihat laporan*.

- Buat dari **wp-admin → Event Checklist → Pengaturan → Demo publik → Buat event demo**. Tombol yang sama membuat ulang data; *Hapus event demo* menghapus keduanya.
- Hanya event yang dibuat dari tombol ini yang bisa menjadi demo, jadi event sungguhan tidak pernah terbuka untuk umum.
- Pengunjung demo melihat semua modul dan laporan kecuali *Anggota & Akses*. Tidak ada tombol tambah/ubah, dan semua aksi tulis ditolak di server.
- Nama panitia, angka anggaran, sponsor, dan dokumen adalah **data contoh fiktif** (tanpa nomor telepon/email). Tanggal dan lokasi bisa diubah admin.
- Matikan *Tampilkan demo* untuk menyembunyikan demo tanpa menghapus datanya.

| | |
|---|---|
| ![Studi kasus di halaman depan](docs/screenshots/20-landing-demo.png) | ![Dashboard demo](docs/screenshots/21-demo-dashboard.png) |
| ![Kartu Demo publik di Pengaturan](docs/screenshots/24-admin-demo.png) | ![Halaman masuk dengan demo](docs/screenshots/23-login.png) |

## Instalasi

1. Jalankan `./build.sh` atau zip folder `plugin/eventchecklist` dan `theme/eventchecklist-theme`.
2. WordPress → **Plugins → Add New → Upload** → `eventchecklist-plugin.zip` → Aktifkan.
   Plugin otomatis membuat tabel, peran, dan halaman **Dashboard Event** (`/dashboard-event/`), **Masuk** (`/masuk/`), **Daftar** (`/daftar/`).
3. **Appearance → Themes → Upload** → `eventchecklist-theme.zip` → Aktifkan. Atur warna & teks landing di **Customize**.
4. **Settings → Permalinks** → pilih *Post name* (disarankan).
5. Buka **Event Checklist → Pengaturan**: isi nama & kontak pengendali data, halaman Kebijakan Privasi, masa retensi, dan (opsional) kunci login Google.
6. Pastikan situs memakai **HTTPS**.

Butuh PHP 7.4+ dan WordPress 6.0+. Plugin juga bisa dipakai dengan tema lain: halaman aplikasi memakai shortcode.

### Login Google

1. Google Cloud Console → *APIs & Services → Credentials → Create OAuth client ID* (Web application).
2. *Authorized redirect URI*: salin dari halaman Pengaturan, bentuknya `https://domain-anda/?ecl_oauth_cb=google`.
3. Tempel Client ID & Client Secret di Pengaturan.

4. Di *OAuth consent screen*, isi nama aplikasi, logo, dan tautan Kebijakan Privasi, lalu ubah status ke *In production* supaya semua akun Google bisa masuk.

### SEO dengan Rank Math

Tema sudah menyiapkan: judul & deskripsi beranda, gambar berbagi (`assets/img/social-card.jpg`), favicon, FAQ dengan schema `FAQPage`, breadcrumb Rank Math, dan `noindex` otomatis untuk halaman Dashboard/Masuk/Daftar (juga dikeluarkan dari sitemap). Langkah di Rank Math:

1. **Setup Wizard** → tipe situs *Organization*, unggah logo (`theme/eventchecklist-theme/assets/img/logo-960.png`).
2. **Titles & Meta → Homepage**: judul mis. `Aplikasi Event Planner & Checklist Panitia | %sitename%`, deskripsi ±150 karakter.
3. **Sitemap Settings**: aktif; kirim `https://domain-anda/sitemap_index.xml` ke Google Search Console & Bing Webmaster Tools.
4. Kata kunci fokus untuk beranda dan artikel blog: *aplikasi event planner*, *checklist persiapan event*, *manajemen panitia event*, *timeline acara*, *template RAB event*, *proposal sponsor event*.
5. Tulis artikel panduan (mis. "Checklist persiapan event H-60") dan tautkan ke halaman Daftar.

## Pembaruan otomatis dari GitHub

Plugin mengecek **GitHub Releases** repositori ini setiap 6 jam. Bila ada versi baru, plugin dan tema muncul di **Dasbor → Pembaruan** dan bisa dipasang dengan satu klik (atau otomatis bila *Enable auto-updates* diaktifkan). Status dan tombol *Cek pembaruan sekarang* ada di **Event Check List → Pengaturan → Pembaruan**.

Cara merilis versi baru:

1. Naikkan versi di `plugin/eventchecklist/eventchecklist.php` (header `Version` dan `ECL_VERSION`) dan di `theme/eventchecklist-theme/style.css`.
2. Commit ke `main`, lalu buat tag yang sama: `git tag v1.2.0 && git push origin v1.2.0`.
   Atau lewat browser: GitHub → **Releases → Draft a new release** → *Choose a tag* ketik `v1.2.0` (*Create new tag on publish*, target `main`) → **Publish release**.
3. GitHub Action **Release** mengecek versi, lint PHP, menjalankan `build.sh`, dan menerbitkan rilis berisi `eventchecklist-plugin.zip` dan `eventchecklist-theme.zip`.

Repositori publik tidak butuh token. Bila repositori dibuat privat, isi *Token GitHub* (fine-grained, **Contents: Read-only**, hanya repo ini) di Pengaturan. Pembaruan tema berjalan selama plugin aktif.

## Shortcode

| Shortcode | Fungsi |
|---|---|
| `[ecl_app]` | Aplikasi lengkap (dasbor, event, modul, laporan, profil) |
| `[ecl_login]` | Form masuk + tombol Google |
| `[ecl_register]` | Form daftar dengan pemberitahuan & persetujuan UU PDP |
| `[ecl_my_tasks]` | Daftar tugas pengguna yang sedang login |
| `[ecl_privacy_notice context="..."]` | Snippet pemberitahuan pemrosesan data |
| `[ecl_privacy_policy]` | Kebijakan Privasi lengkap (13 bagian), terisi otomatis dari Pengaturan |

Template bisa ditimpa dari tema: salin file dari `plugin/eventchecklist/templates/` ke `tema-anda/eventchecklist/`.

## Keamanan & privasi (UU 27/2022)

- File unggahan disimpan di `uploads/ecl-private/` (diblokir `.htaccess`), dibuka hanya lewat pemeriksaan hak akses; nama file diacak, tipe file dibatasi.
- Lampiran link disimpan sebagai alamat saja (hanya `http`/`https`); isinya tetap di layanan pihak ketiga, jadi atur izin berbagi link di layanan tersebut agar hanya tim yang bisa membuka.
- Semua aksi memakai nonce & pemeriksaan kemampuan; percobaan login dibatasi; honeypot pada form.
- Halaman aplikasi, masuk, dan daftar dikirim dengan `Cache-Control: no-store, private` dan `DONOTCACHEPAGE` (WP Rocket, LiteSpeed, W3TC, CDN) agar dashboard seseorang tidak pernah tersaji dari cache ke orang lain.
- Riwayat akses: IP lengkap disimpan untuk audit keamanan (bisa diubah menjadi IP disamarkan di Pengaturan → Privasi), perangkat disimpan sebagai label singkat (browser · OS), dihapus otomatis setelah 180 hari (dasar: kepentingan yang sah untuk keamanan, Pasal 20 ayat 2 huruf f), ikut diekspor/dihapus lewat alat data pribadi WordPress.
- Form daftar, permintaan bergabung, dan undangan memuat pemberitahuan 7 unsur Pasal 21 dalam satu baris ringkas + popup *Info data pribadi*; bukti pemberitahuan disimpan (waktu, versi teks, konteks, tujuan, hash IP) di Log PDP. Layanan dinyatakan untuk pengguna 18 tahun ke atas.
- Tidak ada skrip pihak ketiga, Google Fonts, atau Gravatar (avatar memakai inisial).
- Terhubung ke alat **Ekspor / Hapus Data Pribadi** WordPress; pengguna bisa mengunduh dan meminta penghapusan data dari halaman Profil.
- Email notifikasi hanya berisi judul tugas dan tautan, tanpa data pribadi lain.

- **Halaman Kebijakan Privasi** dibuat otomatis (`/kebijakan-privasi/`, shortcode `[ecl_privacy_policy]`) dan dipasang sebagai halaman privasi WordPress bila belum ada yang diterbitkan. Isinya 13 bagian: pengendali & prosesor (Pasal 51), data, tujuan & dasar hukum (Pasal 20), penerima, transfer luar negeri (Pasal 56), retensi, cookie, keamanan, hak subjek & tenggat 3×24 jam, anak, insiden (Pasal 46), perubahan, kontak. Nama pengendali, kontak, dan masa simpan diambil dari Pengaturan → Privasi. Tautannya ada di popup data pribadi, halaman masuk/daftar, dan footer tema.

  ![Kebijakan Privasi](docs/screenshots/22-kebijakan-privasi.png)

Ini alat bantu, bukan nasihat hukum. Pemilik situs tetap menjadi Pengendali Data Pribadi.

## Tangkapan layar

| | |
|---|---|
| ![Landing](docs/screenshots/01-landing.png) | ![Daftar](docs/screenshots/02-register.png) |
| ![Papan desain](docs/screenshots/06-design-board.png) | ![Laporan](docs/screenshots/10-report.png) |
| ![Anggota & link undangan](docs/screenshots/05-members.png) | ![Daftar lewat link undangan](docs/screenshots/02b-register-invite.png) |
| ![Pengaturan admin](docs/screenshots/11-admin-settings.png) | ![Pengguna & Peran](docs/screenshots/12-admin-users.png) |
