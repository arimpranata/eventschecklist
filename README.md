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
- **10 modul checklist**, masing-masing dengan field lengkap: judul, deskripsi, status, progres %, target, tanggal mulai, deadline, prioritas, PIC, divisi, vendor, unggah file, komentar, dan riwayat aktivitas.
  - **Timeline**: milestone H-60 s.d. H+14 (tampilan Gantt di laporan).
  - **Daftar Desain**: jenis desain, ukuran/format, kanal, revisi, link referensi, file final, alur *Brief → Draft → Review → Revisi → Disetujui → Final*. Tampilan tabel atau **papan Kanban** (drag & drop).
  - **Files**: repositori dokumen event, file disimpan privat.
  - **Divisi**, **Tim Inti**, **Tim Pendukung**, **Vendor** (kontrak, nilai, pembayaran).
  - **Surat-menyurat**: nomor surat, masuk/keluar, tujuan, tanggal kirim/balas.
  - **RAB**: qty × harga satuan dihitung otomatis, realisasi, persetujuan.
  - **Proposal Sponsor**: paket, nilai, tahap pipeline hingga deal.
- **Template event** siap pakai: 7 divisi, 16 milestone, 15 item desain, 5 surat, 6 baris RAB.
- **Aksi cepat**: ubah status langsung dari tabel (REST), ubah status massal, filter & pencarian, ekspor CSV.
- **Laporan**: untuk Ketua Event (seluruh event), Ketua Divisi (divisinya), dan anggota (tugas saya): progres per modul, kesehatan event, Gantt, rekap desain, keuangan RAB vs realisasi & sponsor, item terlambat, beban kerja. Bisa dicetak / simpan PDF.
- **Pengingat email harian** untuk tugas yang mendekati atau melewati deadline, plus notifikasi penugasan, komentar, dan undangan.
- **Pendaftaran**: email biasa, **Google**, atau **Facebook**. Undangan via email otomatis terhubung saat orang itu mendaftar.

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

## Instalasi

1. Jalankan `./build.sh` atau zip folder `plugin/eventchecklist` dan `theme/eventchecklist-theme`.
2. WordPress → **Plugins → Add New → Upload** → `eventchecklist-plugin.zip` → Aktifkan.
   Plugin otomatis membuat tabel, peran, dan halaman **Dashboard Event** (`/dashboard-event/`), **Masuk** (`/masuk/`), **Daftar** (`/daftar/`).
3. **Appearance → Themes → Upload** → `eventchecklist-theme.zip` → Aktifkan. Atur warna & teks landing di **Customize**.
4. **Settings → Permalinks** → pilih *Post name* (disarankan).
5. Buka **EventChecklist → Pengaturan**: isi nama & kontak pengendali data, halaman Kebijakan Privasi, masa retensi, dan (opsional) kunci login sosial.
6. Pastikan situs memakai **HTTPS**.

Butuh PHP 7.4+ dan WordPress 6.0+. Plugin juga bisa dipakai dengan tema lain: halaman aplikasi memakai shortcode.

### Login Google

1. Google Cloud Console → *APIs & Services → Credentials → Create OAuth client ID* (Web application).
2. *Authorized redirect URI*: salin dari halaman Pengaturan, bentuknya `https://domain-anda/?ecl_oauth_cb=google`.
3. Tempel Client ID & Client Secret di Pengaturan.

### Login Facebook

1. developers.facebook.com → buat App → tambahkan *Facebook Login*.
2. *Valid OAuth Redirect URIs*: `https://domain-anda/?ecl_oauth_cb=facebook`.
3. Tempel App ID & App Secret di Pengaturan. Izin yang diminta hanya `email` dan `public_profile`.

## Shortcode

| Shortcode | Fungsi |
|---|---|
| `[ecl_app]` | Aplikasi lengkap (dasbor, event, modul, laporan, profil) |
| `[ecl_login]` | Form masuk + tombol Google/Facebook |
| `[ecl_register]` | Form daftar dengan pemberitahuan & persetujuan UU PDP |
| `[ecl_my_tasks]` | Daftar tugas pengguna yang sedang login |
| `[ecl_privacy_notice context="..."]` | Snippet pemberitahuan pemrosesan data |

Template bisa ditimpa dari tema: salin file dari `plugin/eventchecklist/templates/` ke `tema-anda/eventchecklist/`.

## Keamanan & privasi (UU 27/2022)

- File unggahan disimpan di `uploads/ecl-private/` (diblokir `.htaccess`), dibuka hanya lewat pemeriksaan hak akses; nama file diacak, tipe file dibatasi.
- Semua aksi memakai nonce & pemeriksaan kemampuan; percobaan login dibatasi; honeypot pada form.
- Form daftar memuat pemberitahuan 7 unsur Pasal 21, kotak persetujuan tidak tercentang, konfirmasi usia 18+ (Pasal 25), bukti persetujuan disimpan (waktu, versi teks, tujuan, hash IP).
- Tidak ada skrip pihak ketiga, Google Fonts, atau Gravatar (avatar memakai inisial).
- Terhubung ke alat **Ekspor / Hapus Data Pribadi** WordPress; pengguna bisa mengunduh dan meminta penghapusan data dari halaman Profil.
- Email notifikasi hanya berisi judul tugas dan tautan, tanpa data pribadi lain.

Ini alat bantu, bukan nasihat hukum. Pemilik situs tetap menjadi Pengendali Data Pribadi.

## Tangkapan layar

| | |
|---|---|
| ![Landing](docs/screenshots/01-landing.png) | ![Daftar](docs/screenshots/02-register.png) |
| ![Papan desain](docs/screenshots/06-design-board.png) | ![Laporan](docs/screenshots/10-report.png) |
| ![Anggota](docs/screenshots/05-members.png) | |
