# Product Requirements Document (PRD)
## Sistem Informasi Manajemen Seleksi Internal PKM
### PKM Center UPN Veteran Yogyakarta

---

> **Versi:** 2.0  
> **Tanggal:** 21 Juli 2026  
> **Status:** Draft  
> **Disusun oleh:** Tim Pengembang  
> **Institusi:** UPN Veteran Yogyakarta

---

## 1. Ringkasan Eksekutif

Sistem yang akan dibangun adalah aplikasi web untuk manajemen seleksi internal PKM UPNYK. Sistem ini terdiri dari tiga aktor: mahasiswa, admin PKM Center, dan dosen reviewer.

Tujuan utama:
- Menyediakan proses autentikasi multi-role menggunakan MySQL.
- Menyediakan registrasi untuk mahasiswa dan dosen reviewer.
- Menyediakan dashboard dan menu role-based tanpa mengubah UI atau style yang sudah ada.
- Menyediakan alur pengajuan proposal, review, revisi, dan keputusan akhir.

---

## 2. Aktor dan Autentikasi

### 2.1 Aktor

1. **Mahasiswa**
   - Registrasi dengan data:
     - Nama lengkap
     - NIM
     - Fakultas
     - Prodi
     - No HP
     - Email
     - Password
   - Login menggunakan email dan password

2. **Dosen Reviewer**
   - Registrasi dengan data:
     - Nama lengkap
     - NUPTK
     - Fakultas
     - Prodi
     - No HP
     - Email
     - Password
   - Login menggunakan email dan password

3. **Admin PKM Center**
   - Akun sudah tersimpan di database
   - Email: `adminpkmupn@gmail.com`
   - Password: `admin123`
   - Tidak menggunakan registrasi via UI

### 2.2 Autentikasi

- Mahasiswa dan dosen reviewer login memakai email dan password.
- Admin login dengan akun default.
- Semua permintaan login/register akan dikirim ke `api/auth.php`.
- `login.html` dan `register.html` akan diarahkan ke `login.php` dan `register.php` agar link lama tetap berfungsi.
- UI dan style tidak diubah.

---

## 3. Interface Role

### 3.1 Mahasiswa

**Sidebar menu:**
- Dashboard
- Tambah Proposal
- Proposal Saya
- Panduan PKM
- Pengumuman
- Keluar

**Dashboard Mahasiswa:**
- Menampilkan proposal yang sudah diajukan dan draft proposal.
- Menampilkan status pengajuan proposal.

**Tambah Proposal:**
- Input data proposal.
- Input anggota kelompok.
- Input link Drive proposal.
- Preview sebelum diajukan.
- Proposal dapat disimpan sebagai draft.

**Proposal Saya:**
- Halaman terpisah yang menampilkan daftar proposal pribadi.
- Presentasi status proposal serupa dashboard.

**Panduan PKM:**
- Menyediakan panduan pengerjaan PKM sesuai skema.

**Pengumuman:**
- Menampilkan pengumuman dari Admin PKM Center.

### 3.2 Admin PKM Center

**Sidebar menu:**
- Dashboard
- Data Usulan
- Assign Reviewer
- Manajemen Akun(Akun mahasiswa dan akun dosen reviewer)
- Kelola Berita dan Prestasi(pengumuman dan galeri dokumentasi kegiatan)
- Logout

**Dashboard Admin:**
- Chart jumlah proposal yang masuk berdasarkan skema pada tiap periode.
- Menampilkan jadwal PKM yang dapat diedit oleh admin.
- Jadwal ini tampil di halaman awal sebelum login.

**Data Usulan:**
- Menampilkan proposal yang diajukan beserta statusnya.
- Status proposal: diajukan, review t1, review t2, lolos t2, review t3, lolos final, tidak lolos.

**Assign Reviewer:**
- Menampilkan data dosen reviewer terdaftar.
- Menugaskan reviewer ke proposal yang lolos seleksi tahap 1.
- Assign reviewer hanya dapat dilakukan ketika status proposal sudah `lolos t1`.

**Manajemen Akun:**
- Menampilkan data mahasiswa dan dosen reviewer yang terdaftar.
- Admin dapat melihat detail akun dan menghapus akun.

**Kelola Berita dan Prestasi:**
- Menambah, menghapus, dan mengedit berita atau pengumuman.
- Menampilkan informasi ke halaman awal publik.

### 3.3 Dosen Reviewer

**Sidebar menu:**
- Dashboard
- Penugasan Review
- Riwayat Review
- Panduan Penilaian
- Logout

**Dashboard Reviewer:**
- Menampilkan jumlah proposal yang masuk berdasarkan status:
  - Belum dinilai
  - Lolos
  - Perlu revisi
  - Tidak lolos

**Penugasan Review:**
- Menampilkan proposal yang ditugaskan oleh admin.
- Dosen dapat membuka proposal dan melihat link Drive.

**Riwayat Review:**
- Menampilkan proposal yang sudah direview setelah tahap 3 / seleksi final.

**Panduan Penilaian:**
- Berisi panduan penilaian untuk setiap skema proposal.

---

## 4. Alur Proses Bisnis

### 4.1 Alur Mahasiswa

1. Mahasiswa mendaftar melalui `register.php`.
2. Login dengan email dan password.
3. Masuk ke menu Tambah Proposal.
4. Mengisi bagian 1: judul proposal, skema proposal, nama dosen pembimbing, NUPTK dosen pembimbing, abstrak.
5. Mengisi bagian 2: anggota kelompok.
   - Ketua otomatis diisi dari akun login mahasiswa.
   - Minimal 4 orang termasuk ketua, maksimal 5 orang.
6. Mengisi bagian 3: link Google Drive proposal.
7. Preview data sebelum diajukan.
8. Simpan sebagai draft jika belum yakin.
9. Klik `Ajukan Sekarang` jika sudah siap.
10. Setelah diajukan, status proposal menjadi `diajukan`.

### 4.2 Alur Admin PKM

1. Admin login dengan akun di database.
2. Melihat data usulan proposal.
3. Buka detail proposal untuk review awal.
4. Seleksi tahap 1 berdasarkan checklist penilaian.
5. Jika nilai < 70%, pilih `Tidak Lolos` → status menjadi `tidak lolos`. (otomatis oleh sistem)
6. Jika nilai ≥ 70%, pilih `Lolos Tahap 1` → status menjadi `lolos t1`. (otomatis oleh sistem)
7. Hasil review tahap 1 berupa borang form ceklis bisa dilihat oleh mahasiswa pengususl
8. Pilih reviewer di halaman Assign Reviewer.
9. Setelah ditugaskan, status menjadi `review t2` untuk semua aktor.

### 4.3 Alur Dosen Reviewer

1. Dosen login.
2. Masuk ke Penugasan Review.
3. Melihat proposal yang ditugaskan.
4. Klik tombol `Baca` untuk melihat detail proposal.
5. Buka link Google Drive proposal dan beri komentar.
6. Review isi proposal pada tahap 2.
7. Beri catatan dan feedback.
8. Pilih keputusan:
   - `Perlu Revisi` → status `revisi t2`.
   - `Naikkan ke Tahap 3` → status `review t3`.

### 4.4 Alur Revisi Mahasiswa

1. Mahasiswa melihat status `revisi t2`.
2. Buka detail proposal.
3. Upload revisi dengan link Drive PDF yang telah diperbarui.
4. Klik `Kirim Revisi`.
5. Tampilan notifikasi berhasil.
6. Status berubah menjadi `review t3`.

### 4.5 Alur Seleksi Final Reviewer

1. Dosen memilih proposal dengan status `review t3`.
2. Menampilkan form penilaian sesuai skema.
3. Buka link Drive PDF proposal dan berikan skor.
4. Jika nilai memenuhi minimum, pilih `Lolos Final`.
5. Jika tidak, pilih `Tidak Lolos Final`.
6. Beri catatan untuk mahasiswa.

---

## 5. Fitur Tambahan Admin

- Admin bisa mengatur jadwal seleksi tahap 1 sampai akhir.
- Admin bisa mengelola berita dan pengumuman.
- Admin bisa menambah, mengupdate, dan menghapus pengumuman.
- Jadwal dan pengumuman tampil di halaman publik sebelum login.

---

## 6. Backend dan API yang Dibutuhkan

### 6.1 File Backend

- `api/config.php` — koneksi MySQL ke database `pkm_center`
- `api/helper.php` — helper `jsonResponse()` untuk response JSON
- `api/auth.php` — endpoint autentikasi login/register
- `login.php` — mengirim data ke `api/auth.php?action=login`
- `register.php` — mengirim data ke `api/auth.php?action=register`
- `login.html` — redirect ke `login.php`
- `register.html` — redirect ke `register.php`

### 6.2 Aksi API

- `api/auth.php?action=login`
  - Login admin, mahasiswa, dan dosen reviewer.
- `api/auth.php?action=register`
  - Registrasi mahasiswa dan dosen reviewer.

### 6.3 Prinsip Backend

- PHP native sederhana.
- Koneksi langsung ke MySQL via phpMyAdmin.
- JSON response untuk komunikasi client-side.
- UI dan style tidak diubah.

---

## 7. Struktur Database Utama

- Tabel `mahasiswa` untuk data mahasiswa.
- Tabel `dosen` untuk data dosen reviewer.
- Tabel `admin` untuk akun admin.
- Tabel `proposal` untuk pengajuan proposal.
- Tabel `detail_kelompok` untuk anggota tim proposal.
- Tabel `review_proposal` untuk hasil review.
- Tabel `pengumuman` untuk informasi dan pengumuman.

---

## 8. Prompt Implementasi

Gunakan prompt berikut untuk meminta pengembang atau AI:

> Buat backend PHP native sederhana untuk sistem PKM Center UPNYK yang terhubung ke MySQL dengan database `pkm_center`. Sistem terdiri dari tiga aktor: mahasiswa, admin PKM Center, dan dosen reviewer. Mahasiswa dan dosen reviewer harus registrasi dengan data lengkap, sedangkan admin login menggunakan akun default `email=admin` dan `password=admin`. Login semua aktor menggunakan email dan password. Buat `api/auth.php` dengan `action=login` dan `action=register`. Jangan ubah UI atau style website yang sudah ada. Pastikan `login.html` dan `register.html` diarahkan ke `login.php` dan `register.php` agar link lama tetap berfungsi.
| Server | XAMPP (Apache + PHP) — lokal |
| Database | MySQL via phpMyAdmin *(belum diimplementasikan)* |
| Backend | PHP *(belum diimplementasikan)* |

### 7.2 Design System

| Token | Nilai |
|---|---|
| Primary Color | Navy `#1B3A6B` |
| Accent Color | Gold `#F59E0B` |
| Background | Light Gray `#F1F5F9` |
| Card Background | White `#FFFFFF` |
| Border | `#E2E8F0` |
| Font | Plus Jakarta Sans |
| Border Radius | SM: 6px, MD: 10px, LG: 14px, XL: 18px |
| Sidebar Width | 240px (collapsed: 56px) |
| Topbar Height | 52px |

### 7.3 Responsivitas

| Breakpoint | Layout |
|---|---|
| Desktop (≥ 1024px) | Sidebar 240px + konten penuh |
| Tablet (768–1023px) | Sidebar compact 56px atau terlipat |
| Mobile (< 768px) | Sidebar jadi drawer off-canvas, tabel berubah jadi card |

---

## 8. Kriteria Penerimaan (Acceptance Criteria)

### 8.1 Fungsional

- [ ] Mahasiswa dapat login dan logout dengan role yang tepat
- [ ] Mahasiswa dapat mengisi form proposal 4 langkah secara lengkap
- [ ] Mahasiswa dapat mengupload file PDF maksimal 10 MB
- [ ] Mahasiswa dapat melihat daftar proposal dengan status real-time
- [ ] Mahasiswa dapat mengedit proposal berstatus Draft atau Revisi
- [ ] Mahasiswa dapat menghapus proposal berstatus Draft
- [ ] Mahasiswa dapat membaca catatan reviewer di halaman detail
- [ ] Mahasiswa dapat mengupload file revisi jika diminta
- [ ] Operator dapat melihat semua proposal yang masuk
- [ ] Operator dapat memfilter proposal berdasarkan status dan skema
- [ ] Operator dapat mengubah status proposal

### 8.2 Non-Fungsional

- [ ] Halaman memuat dalam < 3 detik pada koneksi normal
- [ ] Tampilan responsif di desktop, tablet, dan mobile
- [ ] Tidak ada horizontal scroll pada zoom browser 100%
- [ ] Semua form memiliki validasi client-side
- [ ] Toast notification muncul setelah setiap aksi penting
- [ ] Sidebar state (collapse/expand) tersimpan di localStorage
- [ ] Tampilan konsisten di Chrome, Firefox, dan Edge

---

## 9. Fitur yang Belum Diimplementasikan (Backlog)

### Priority High 🔴

| Fitur | Deskripsi | Estimasi |
|---|---|---|
| **Backend PHP + MySQL** | Koneksi database nyata untuk CRUD proposal | 2–3 minggu |
| **Sistem Autentikasi Real** | Login dengan validasi database, session management | 1 minggu |
| **Upload File Real** | Simpan file ke server, bukan hanya simulasi | 3–5 hari |

### Priority Medium 🟡

| Fitur | Deskripsi | Estimasi |
|---|---|---|
| **Notifikasi Email** | Email otomatis saat status proposal berubah | 1 minggu |
| **Export Data** | Export daftar proposal ke Excel/PDF untuk operator | 3–5 hari |
| **Assign Reviewer** | Fitur penugasan dosen reviewer per proposal | 3–5 hari |
| **Manajemen Pengumuman** | CRUD pengumuman oleh operator | 3–5 hari |
| **Profil Pengguna** | Edit data diri, ganti password, ganti foto | 3–5 hari |

### Priority Low 🟢

| Fitur | Deskripsi | Estimasi |
|---|---|---|
| **Panduan PKM** | Halaman panduan lengkap dengan dokumen unduhan | 2–3 hari |
| **Statistik Lanjutan** | Grafik visual statistik untuk operator | 3–5 hari |
| **Dark Mode** | Tema gelap untuk kenyamanan pengguna | 2–3 hari |
| **Pencarian Global** | Pencarian lintas halaman | 1 minggu |

---

## 10. Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Database belum diimplementasikan | Data saat ini hanya dummy statis | Prioritaskan integrasi PHP+MySQL di sprint berikutnya |
| File upload belum real | Mahasiswa tidak bisa benar-benar menyimpan proposal | Implementasi penyimpanan file server |
| Belum ada autentikasi real | Siapa saja bisa akses semua halaman | Implementasi session PHP + middleware auth |
| Satu CSS untuk semua role | Perubahan styling bisa berdampak ke semua halaman | Dokumentasikan design system dengan baik |

---

## 11. Glosarium

| Istilah | Definisi |
|---|---|
| **PKM** | Program Kreativitas Mahasiswa — program Kemendikbudristek untuk mendorong kreativitas mahasiswa |
| **PIMNAS** | Pekan Ilmiah Mahasiswa Nasional — kompetisi nasional PKM terbaik |
| **SIMBelmawa** | Sistem Informasi Manajemen Belmawa — platform nasional pengajuan PKM |
| **Reviewer** | Dosen yang ditugaskan menilai proposal PKM mahasiswa |
| **Operator** | Admin/staff PKM Center yang mengelola proses administrasi seleksi |
| **Skema PKM** | Kategori PKM (PKM-RE, PKM-K, PKM-PM, dll.) berdasarkan bidang kegiatan |
| **Seleksi Internal** | Proses penyaringan proposal di tingkat perguruan tinggi sebelum dikirim ke Dikti |
| **Draft** | Status proposal yang belum diajukan ke sistem |
| **Revisi** | Status proposal yang diminta diperbaiki oleh reviewer |

---

## 12. Riwayat Dokumen

| Versi | Tanggal | Perubahan | Oleh |
|---|---|---|---|
| 1.0 | 28 Mei 2026 | Dokumen pertama dibuat | Tim Pengembang |

---

*© 2026 PKM Center UPN Veteran Yogyakarta. Dokumen ini bersifat internal.*
