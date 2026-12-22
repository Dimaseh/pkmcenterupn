<?php
// api/admin.php
// Endpoint ini menangani semua permintaan data yang berkaitan dengan operasi admin/operator.
// Alurnya sederhana: cek akses, baca aksi, lalu jalankan fungsi sesuai kebutuhan.
session_start();

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helper.php';
require_once __DIR__ . '/admin_auth.php';

if (isset($_GET['action'])) {
    $aksi = $_GET['action'];
} else {
    $aksi = '';
}

$daftarAksiInternalAdmin = array('dashboard', 'proposals', 'proposal', 'set_status', 'assign', 'reviewers');
$peranAdminDiizinkan = currentAdminRole($conn) === 'admin_pkm' && in_array($aksi, $daftarAksiInternalAdmin, true)
    ? array('super_admin', 'admin_pkm')
    : array('super_admin');
requireAdminAccess($conn, $peranAdminDiizinkan, true);

if ($aksi == 'dashboard') {
    dashboardStats($conn);
} else if ($aksi == 'proposals') {
    listProposals($conn);
} else if ($aksi == 'proposal') {
    getProposal($conn);
} else if ($aksi == 'set_status') {
    setStatus($conn);
} else if ($aksi == 'assign') {
    assignReviewer($conn);
} else if ($aksi == 'reviewers') {
    listReviewers($conn);
} else if ($aksi == 'mahasiswa') {
    listMahasiswa($conn);
} else if ($aksi == 'del_user') {
    deleteUser($conn);
} else if ($aksi == 'pengumuman') {
    listPengumuman($conn);
} else if ($aksi == 'save_pengumuman') {
    savePengumuman($conn);
} else if ($aksi == 'del_pengumuman') {
    delPengumuman($conn);
} else if ($aksi == 'jadwal') {
    listJadwal($conn);
} else if ($aksi == 'save_jadwal') {
    saveJadwal($conn);
} else {
    $responError = array('error' => true, 'message' => 'Action tidak valid');
    jsonResponse($responError, 400);
}

// ─── HELPERS ─────────────────────────────────────────────────────────────────

// Fungsi untuk mengembalikan teks query dasar proposal
function proposalSelect() {
    $query = "SELECT p.id, p.judul, p.abstrak, p.nama_dosen_pembimbing, p.nuptk_dosen_pembimbing,
                     p.nama_kelompok, p.link_gdrive, p.link_revisi, p.tanggal_pengajuan,
                     p.id_periode, pe.nama_periode, pe.tahun AS periode_tahun,
                     p.created_at, p.updated_at,
                     sk.nama_skema AS skema, sp.kode_status AS status,
                     m.nama AS mahasiswa_nama, m.nim AS mahasiswa_nim, m.email AS mahasiswa_email,
                     d.nama_lengkap AS reviewer_nama, d.nuptk AS reviewer_nuptk
              FROM proposal p
              LEFT JOIN periode pe ON pe.id_periode = p.id_periode
              LEFT JOIN skema_pkm sk ON sk.id = p.id_skema
              LEFT JOIN status_proposal sp ON sp.id = p.id_status
              LEFT JOIN mahasiswa m ON m.nim = p.nim_pengusul
              LEFT JOIN dosen d ON d.nuptk = p.nuptk_reviewer";
    return $query;
}

// ─── DASHBOARD ───────────────────────────────────────────────────────────────

function dashboardStats($conn) {
    // 1. Menghitung jumlah proposal berdasarkan status
    $queryStatus = "SELECT sp.kode_status AS status, COUNT(*) AS cnt
                    FROM proposal p JOIN status_proposal sp ON sp.id = p.id_status
                    GROUP BY sp.kode_status";
    $hasilStatus = mysqli_query($conn, $queryStatus);

    $dataPerStatus = array();
    $jumlahProposalKeseluruhan = 0;
    while ($baris = mysqli_fetch_assoc($hasilStatus)) {
        $status = $baris['status'];
        $jumlah = (int)$baris['cnt'];
        $dataPerStatus[$status] = $jumlah;
        $jumlahProposalKeseluruhan = $jumlahProposalKeseluruhan + $jumlah;
    }

    // 2. Menghitung jumlah proposal berdasarkan skema
    $querySkema = "SELECT sk.nama_skema AS skema, COUNT(*) AS cnt
                   FROM proposal p JOIN skema_pkm sk ON sk.id = p.id_skema
                   GROUP BY sk.nama_skema";
    $hasilSkema = mysqli_query($conn, $querySkema);

    $dataPerSkema = array();
    while ($baris = mysqli_fetch_assoc($hasilSkema)) {
        $dataPerSkema[] = $baris;
    }

    // 3. Mengambil 5 proposal terbaru
    $queryProposalTerbaru = proposalSelect() . " ORDER BY p.created_at DESC LIMIT 5";
    $hasilProposalTerbaru = mysqli_query($conn, $queryProposalTerbaru);

    $daftarProposalTerbaru = array();
    while ($baris = mysqli_fetch_assoc($hasilProposalTerbaru)) {
        $daftarProposalTerbaru[] = $baris;
    }

    // Gabungkan semua data lalu kirim ke frontend sebagai JSON
    $responSukses = array(
        'success' => true,
        'by_status' => $dataPerStatus,
        'by_skema' => $dataPerSkema,
        'recent' => $daftarProposalTerbaru,
        'total' => $jumlahProposalKeseluruhan
    );
    jsonResponse($responSukses);
}

// ─── PROPOSALS ───────────────────────────────────────────────────────────────

function listProposals($conn) {
    // Menangkap parameter pencarian dan filter
    if (isset($_GET['status'])) { $status = sanitizeString($_GET['status']); } else { $status = ''; }
    if (isset($_GET['skema'])) { $skema = sanitizeString($_GET['skema']); } else { $skema = ''; }
    if (isset($_GET['q'])) { $q = sanitizeString($_GET['q']); } else { $q = ''; }

    // Menyiapkan string kondisi WHERE dasar
    $where = '1=1';
    
    // Menambahkan filter status jika ada
    if ($status != '') {
        $status_aman = mysqli_real_escape_string($conn, $status);
        $where = $where . " AND sp.kode_status = '$status_aman'";
    }
    
    // Menambahkan filter skema jika ada
    if ($skema != '') {
        $skema_aman = mysqli_real_escape_string($conn, $skema);
        $where = $where . " AND sk.nama_skema = '$skema_aman'";
    }
    
    // Menambahkan filter pencarian teks jika ada
    if ($q != '') {
        $q_aman = mysqli_real_escape_string($conn, $q);
        $where = $where . " AND (p.judul LIKE '%$q_aman%' OR m.nama LIKE '%$q_aman%' OR m.nim LIKE '%$q_aman%')";
    }

    // Menggabungkan query dasar dengan kondisi filter
    $sql = proposalSelect() . " WHERE " . $where . " ORDER BY p.created_at DESC";
    $hasil_proposal = mysqli_query($conn, $sql);
    
    $rows = array();
    // Mengambil data satu per satu
    while ($baris = mysqli_fetch_assoc($hasil_proposal)) {
        $id_proposal = $baris['id'];
        
        // Menghitung jumlah anggota untuk proposal ini
        $query_anggota = "SELECT COUNT(*) as jumlah FROM detail_kelompok WHERE id_proposal = '$id_proposal'";
        $hasil_anggota = mysqli_query($conn, $query_anggota);
        $data_anggota = mysqli_fetch_assoc($hasil_anggota);
        
        // Menambahkan properti jumlah anggota ke baris proposal
        $baris['jumlah_anggota'] = (int)$data_anggota['jumlah'];
        
        // Memasukkan baris ke dalam daftar
        $rows[] = $baris;
    }

    // Mengirim balasan JSON
    $respon_sukses = array(
        'success' => true, 
        'data' => $rows, 
        'total' => count($rows)
    );
    jsonResponse($respon_sukses);
}

function getProposal($conn) {
    // Mengecek dan mengambil ID
    if (isset($_GET['id'])) {
        $id = (int)$_GET['id'];
    } else {
        $id = 0;
    }
    
    if ($id == 0) {
        $respon_error = array('error' => true, 'message' => 'ID tidak valid');
        jsonResponse($respon_error, 400);
    }

    // 1. Mengambil detail proposal utama
    $query_utama = proposalSelect() . " WHERE p.id = '$id' LIMIT 1";
    $hasil_utama = mysqli_query($conn, $query_utama);
    $proposal = mysqli_fetch_assoc($hasil_utama);
    
    if (!$proposal) {
        $respon_error = array('error' => true, 'message' => 'Proposal tidak ditemukan');
        jsonResponse($respon_error, 404);
    }

    // 2. Mengambil data anggota kelompok
    $query_anggota = "SELECT dk.id, dk.id_proposal, dk.nim_anggota AS nim, dk.peran, dk.nama_lengkap, dk.id_prodi, dk.kontak, dk.urutan, pr.nama AS prodi, pr.fakultas
                      FROM detail_kelompok dk
                      LEFT JOIN prodi pr ON pr.id = dk.id_prodi
                      WHERE dk.id_proposal = '$id' ORDER BY dk.urutan, dk.id";
    $hasil_anggota = mysqli_query($conn, $query_anggota);
    
    $daftar_anggota = array();
    while ($baris = mysqli_fetch_assoc($hasil_anggota)) {
        $daftar_anggota[] = $baris;
    }
    $proposal['anggota'] = $daftar_anggota;

    // 3. Mengambil riwayat review (jika ada)
    $query_review = "SELECT r.*, d.nama_lengkap AS reviewer_nama FROM review_proposal r
                     LEFT JOIN dosen d ON d.nuptk = r.nuptk_dosen
                     WHERE r.id_proposal = '$id' ORDER BY r.tanggal_review DESC, r.id DESC";
    $hasil_review = mysqli_query($conn, $query_review);
    
    $daftar_review = array();
    while ($baris = mysqli_fetch_assoc($hasil_review)) {
        $daftar_review[] = $baris;
    }
    $proposal['reviews'] = $daftar_review;

    // Mengirim data proposal lengkap
    $respon_sukses = array('success' => true, 'data' => $proposal);
    jsonResponse($respon_sukses);
}

// ─── SET STATUS ──────────────────────────────────────────────────────────────

function setStatus($conn) {
    // Mengambil data input
    $data = getJsonInput();
    
    if (isset($data['id'])) { $proposalId = (int)$data['id']; } else { $proposalId = 0; }
    if (isset($data['status'])) { $newStatus = sanitizeString($data['status']); } else { $newStatus = ''; }

    // Daftar status yang diperbolehkan
    $adminPkm = currentAdminRole($conn) === 'admin_pkm';
    $allowed = $adminPkm ? array('lolos_t1', 'tolak') : array('diajukan','lolos_t1','tolak','direview_t2','revisi_t2','review_t3','lolos');
    
    // Mengecek menggunakan if-else biasa, menggunakan fungsi in_array untuk mengecek isi array
    $status_valid = in_array($newStatus, $allowed);
    
    if ($proposalId == 0 || $status_valid == false) {
        $respon_error = array('error' => true, 'message' => 'Parameter tidak valid');
        jsonResponse($respon_error, 422);
    }

    // Mengamankan string status
    $newStatus_aman = mysqli_real_escape_string($conn, $newStatus);

    // Mencari ID dari kode_status di tabel status_proposal
    $query_status = "SELECT id FROM status_proposal WHERE kode_status = '$newStatus_aman' LIMIT 1";
    $hasil_status = mysqli_query($conn, $query_status);
    $data_status = mysqli_fetch_assoc($hasil_status);
    
    if (!$data_status) {
        $respon_error = array('error' => true, 'message' => 'Status tidak ditemukan');
        jsonResponse($respon_error, 422);
    }
    
    $statusId = (int)$data_status['id'];

    if ($adminPkm) {
        $query_current = "SELECT sp.kode_status FROM proposal p JOIN status_proposal sp ON sp.id=p.id_status WHERE p.id='$proposalId' LIMIT 1";
        $hasil_current = mysqli_query($conn, $query_current);
        $data_current = $hasil_current ? mysqli_fetch_assoc($hasil_current) : false;
        if (!$data_current || $data_current['kode_status'] !== 'diajukan') {
            jsonResponse(array('error' => true, 'message' => 'Admin PKM hanya dapat memutuskan proposal Tahap 1'), 403);
        }
    }

    // Melakukan update ke tabel proposal
    $query_update = "UPDATE proposal SET id_status = '$statusId' WHERE id = '$proposalId'";
    $sukses = mysqli_query($conn, $query_update);

    if ($sukses) {
        $respon_sukses = array('success' => true, 'message' => 'Status proposal diperbarui');
        jsonResponse($respon_sukses);
    } else {
        $respon_error = array('error' => true, 'message' => 'Gagal memperbarui status');
        jsonResponse($respon_error, 500);
    }
}

// ─── ASSIGN REVIEWER ─────────────────────────────────────────────────────────

function assignReviewer($conn) {
    $data = getJsonInput();
    
    if (isset($data['proposal_id'])) { $proposalId = (int)$data['proposal_id']; } else { $proposalId = 0; }
    if (isset($data['dosen_id'])) { $dosenId = trim((string)$data['dosen_id']); } else { $dosenId = ''; }
    if (isset($_SESSION['user']['id'])) { $adminId = $_SESSION['user']['id']; } else { $adminId = 0; }

    if ($proposalId == 0 || $dosenId == '') {
        $respon_error = array('error' => true, 'message' => 'ID proposal dan dosen wajib diisi');
        jsonResponse($respon_error, 422);
    }

    // Cek status proposal, memastikan hanya bisa assign jika statusnya 'lolos_t1'
    $query_cek = "SELECT sp.kode_status, p.nuptk_dosen_pembimbing, p.nuptk_reviewer FROM proposal p
                  JOIN status_proposal sp ON sp.id = p.id_status 
                  WHERE p.id = '$proposalId' LIMIT 1";
    $hasil_cek = mysqli_query($conn, $query_cek);
    $data_cek = mysqli_fetch_assoc($hasil_cek);
    
    if (!$data_cek || $data_cek['kode_status'] != 'lolos_t1' || $data_cek['nuptk_reviewer'] !== null) {
        $respon_error = array('error' => true, 'message' => 'Proposal harus berstatus lolos_t1 dan belum memiliki reviewer');
        jsonResponse($respon_error, 422);
    }

    $dosenId_aman = mysqli_real_escape_string($conn, $dosenId);
    $query_reviewer = "SELECT peran FROM dosen WHERE nuptk = '$dosenId_aman' LIMIT 1";
    $hasil_reviewer = mysqli_query($conn, $query_reviewer);
    $data_reviewer = $hasil_reviewer ? mysqli_fetch_assoc($hasil_reviewer) : false;
    if (!$data_reviewer || $data_reviewer['peran'] != 'reviewer') {
        $respon_error = array('error' => true, 'message' => 'Akun yang dipilih bukan dosen reviewer yang valid');
        jsonResponse($respon_error, 422);
    }
    if ($data_cek['nuptk_dosen_pembimbing'] !== null && (string)$data_cek['nuptk_dosen_pembimbing'] === $dosenId) {
        $respon_error = array('error' => true, 'message' => 'Reviewer tidak boleh menjadi dosen pembimbing proposal tersebut');
        jsonResponse($respon_error, 422);
    }

    // Ambil ID dari status 'direview_t2'
    $query_s2 = "SELECT id FROM status_proposal WHERE kode_status = 'direview_t2' LIMIT 1";
    $hasil_s2 = mysqli_query($conn, $query_s2);
    $data_s2 = mysqli_fetch_assoc($hasil_s2);
    $newStatusId = (int)$data_s2['id'];

    // Memulai Transaksi SQL agar jika salah satu gagal, semuanya dibatalkan
    mysqli_begin_transaction($conn);
    
    // Variabel penanda error
    $ada_error = false;

    // 1. Update proposal: menetapkan reviewer dan mengubah status
    $query_upd = "UPDATE proposal SET nuptk_reviewer = '$dosenId_aman', id_status = '$newStatusId', id_admin_assign = '$adminId' WHERE id = '$proposalId' AND nuptk_reviewer IS NULL";
    if (!mysqli_query($conn, $query_upd)) {
        $ada_error = true;
    }

    // 2. Insert tabel review_proposal untuk pencatatan riwayat (tahap 2)
    $query_ins = "INSERT INTO review_proposal (id_proposal, nuptk_dosen, id_admin, tahap) VALUES ('$proposalId', '$dosenId_aman', '$adminId', 2)";
    if (!mysqli_query($conn, $query_ins)) {
        $ada_error = true;
    }

    // Mengecek apakah seluruh rangkaian proses sukses
    if ($ada_error == false) {
        // Jika tidak ada error, simpan perubahan permanen
        mysqli_commit($conn);
        $respon_sukses = array('success' => true, 'message' => 'Reviewer berhasil ditugaskan');
        jsonResponse($respon_sukses);
    } else {
        // Jika terjadi error, batalkan semua perubahan
        mysqli_rollback($conn);
        $respon_error = array('error' => true, 'message' => 'Terjadi kesalahan sistem database');
        jsonResponse($respon_error, 500);
    }
}

// ─── REVIEWERS ───────────────────────────────────────────────────────────────

function listReviewers($conn) {
    // Query untuk mengambil daftar dosen beserta jumlah proposal yang sedang mereka review
    $query = "SELECT d.nuptk AS id, d.nama_lengkap, d.nuptk, d.email, d.hp,
                     p.nama AS prodi, p.fakultas, COUNT(prop.id) AS jumlah_ditugaskan
              FROM dosen d 
              LEFT JOIN prodi p ON p.id = d.id_prodi
              LEFT JOIN proposal prop ON prop.nuptk_reviewer = d.nuptk
                  AND prop.id_status IN (SELECT id FROM status_proposal WHERE kode_status IN ('direview_t2','revisi_t2','review_t3'))
              GROUP BY d.nuptk ORDER BY d.nama_lengkap";
              
    $hasil = mysqli_query($conn, $query);
    
    $rows = array();
    while ($baris = mysqli_fetch_assoc($hasil)) {
        $rows[] = $baris;
    }
    
    $respon_sukses = array('success' => true, 'data' => $rows);
    jsonResponse($respon_sukses);
}

// ─── MAHASISWA ───────────────────────────────────────────────────────────────

function listMahasiswa($conn) {
    if (isset($_GET['q'])) { $q = sanitizeString($_GET['q']); } else { $q = ''; }
    
    // Menyusun query dasar
    $sql = "SELECT m.*, m.nim AS id, COUNT(p.id) AS jumlah_proposal
            FROM mahasiswa m LEFT JOIN proposal p ON p.nim_pengusul = m.nim";
            
    // Menambahkan pencarian jika ada teks pencarian
    if ($q != '') {
        $q_aman = mysqli_real_escape_string($conn, $q);
        $sql = $sql . " WHERE m.nama LIKE '%$q_aman%' OR m.nim LIKE '%$q_aman%' OR m.email LIKE '%$q_aman%'";
    }
    
    $sql = $sql . " GROUP BY m.nim ORDER BY m.created_at DESC";
    
    $hasil = mysqli_query($conn, $sql);
    
    $rows = array();
    while ($baris = mysqli_fetch_assoc($hasil)) {
        // Jangan kirimkan field password ke tampilan (untuk keamanan)
        unset($baris['password']);
        $rows[] = $baris;
    }
    
    $respon_sukses = array(
        'success' => true, 
        'data' => $rows, 
        'total' => count($rows)
    );
    jsonResponse($respon_sukses);
}

function deleteUser($conn) {
    $data = getJsonInput();
    
    if (isset($data['id'])) { $id = trim((string)$data['id']); } else { $id = ''; }
    if (isset($data['tipe'])) { $tipe = sanitizeString($data['tipe']); } else { $tipe = ''; }
    
    // Mengecek apakah tipe user adalah mahasiswa atau dosen
    $tipe_valid = false;
    if ($tipe == 'mahasiswa' || $tipe == 'dosen') {
        $tipe_valid = true;
    }
    
    if ($id == '' || $tipe_valid == false) {
        $respon_error = array('error' => true, 'message' => 'Parameter tidak valid');
        jsonResponse($respon_error, 422);
    }
    
    // Menghapus data secara permanen
    if ($tipe == 'mahasiswa') {
        $kolom_id = 'nim';
    } else {
        $kolom_id = 'nuptk';
    }
    $id_aman = mysqli_real_escape_string($conn, $id);
    $query_hapus = "DELETE FROM `$tipe` WHERE `$kolom_id` = '$id_aman'";
    mysqli_query($conn, $query_hapus);
    
    // Mengubah huruf pertama menjadi kapital (misal: 'mahasiswa' -> 'Mahasiswa')
    $pesan_tipe = ucfirst($tipe);
    
    $respon_sukses = array('success' => true, 'message' => $pesan_tipe . ' berhasil dihapus');
    jsonResponse($respon_sukses);
}

// ─── PENGUMUMAN ──────────────────────────────────────────────────────────────

function listPengumuman($conn) {
    $query = "SELECT * FROM pengumuman ORDER BY tanggal DESC, id DESC";
    $hasil = mysqli_query($conn, $query);
    
    $rows = array();
    while ($baris = mysqli_fetch_assoc($hasil)) {
        $rows[] = $baris;
    }
    
    $respon_sukses = array('success' => true, 'data' => $rows);
    jsonResponse($respon_sukses);
}

function savePengumuman($conn) {
    $data = getJsonInput();
    
    if (isset($data['id'])) { $id = (int)$data['id']; } else { $id = 0; }
    if (isset($data['judul'])) { $judul = sanitizeString($data['judul']); } else { $judul = ''; }
    if (isset($data['isi'])) { $isi = trim($data['isi']); } else { $isi = ''; }
    
    // Mengambil tanggal (jika kosong, gunakan tanggal hari ini)
    if (isset($data['tanggal']) && $data['tanggal'] != '') {
        $tanggal = sanitizeString($data['tanggal']);
    } else {
        $tanggal = date('Y-m-d');
    }
    
    if (isset($_SESSION['user']['id'])) { $adminId = $_SESSION['user']['id']; } else { $adminId = 1; }

    if ($judul == '') {
        $respon_error = array('error' => true, 'message' => 'Judul wajib diisi');
        jsonResponse($respon_error, 422);
    }

    // Mencegah SQL Injection
    $judul_aman = mysqli_real_escape_string($conn, $judul);
    $isi_aman = mysqli_real_escape_string($conn, $isi);
    $tanggal_aman = mysqli_real_escape_string($conn, $tanggal);

    if ($id > 0) {
        // Jika ada ID, berarti mode UPDATE (Ubah)
        $query_save = "UPDATE pengumuman SET judul='$judul_aman', isi='$isi_aman', tanggal='$tanggal_aman' WHERE id='$id'";
        mysqli_query($conn, $query_save);
    } else {
        // Jika tidak ada ID, berarti mode INSERT (Tambah Baru)
        $query_save = "INSERT INTO pengumuman (id_admin, judul, isi, tanggal) VALUES ('$adminId', '$judul_aman', '$isi_aman', '$tanggal_aman')";
        mysqli_query($conn, $query_save);
        
        // Mendapatkan ID yang baru saja ditambahkan
        $id = (int)mysqli_insert_id($conn);
    }
    
    $respon_sukses = array('success' => true, 'message' => 'Pengumuman disimpan', 'id' => $id);
    jsonResponse($respon_sukses);
}

function delPengumuman($conn) {
    $data = getJsonInput();
    
    if (isset($data['id'])) { $id = (int)$data['id']; } else { $id = 0; }
    
    if ($id == 0) {
        $respon_error = array('error' => true, 'message' => 'ID tidak valid');
        jsonResponse($respon_error, 422);
    }
    
    $query_hapus = "DELETE FROM pengumuman WHERE id = '$id'";
    mysqli_query($conn, $query_hapus);
    
    $respon_sukses = array('success' => true, 'message' => 'Pengumuman dihapus');
    jsonResponse($respon_sukses);
}

// ─── JADWAL ──────────────────────────────────────────────────────────────────

function listJadwal($conn) {
    $query = "SELECT js.* FROM jadwal_seleksi js JOIN periode pe ON pe.id_periode = js.id_periode WHERE pe.status = 'aktif' ORDER BY js.urutan ASC";
    $hasil = mysqli_query($conn, $query);
    
    $rows = array();
    while ($baris = mysqli_fetch_assoc($hasil)) {
        $rows[] = $baris;
    }
    
    $respon_sukses = array('success' => true, 'data' => $rows);
    jsonResponse($respon_sukses);
}

function saveJadwal($conn) {
    $data = getJsonInput();
    
    if (isset($data['jadwal'])) { $items = $data['jadwal']; } else { $items = array(); }
    if (isset($_SESSION['user']['id'])) { $adminId = $_SESSION['user']['id']; } else { $adminId = 1; }
    
    // Mengecek apakah formatnya array (banyak data)
    if (!is_array($items)) {
        $respon_error = array('error' => true, 'message' => 'Data jadwal tidak valid');
        jsonResponse($respon_error, 422);
    }

    $hasil_periode = mysqli_query($conn, "SELECT id_periode FROM periode WHERE status = 'aktif' ORDER BY tahun DESC LIMIT 1");
    $periode_aktif = mysqli_fetch_assoc($hasil_periode);
    if (!$periode_aktif) {
        $respon_error = array('error' => true, 'message' => 'Belum ada periode aktif');
        jsonResponse($respon_error, 422);
    }
    $periodeId = (int)$periode_aktif['id_periode'];

    // Mengganti jadwal hanya untuk periode yang sedang aktif.
    $query_kosongkan = "DELETE FROM jadwal_seleksi WHERE id_periode = '$periodeId'";
    mysqli_query($conn, $query_kosongkan);
    
    // Memasukkan jadwal satu per satu menggunakan perulangan foreach
    foreach ($items as $item) {
        if (isset($item['label'])) { $label = sanitizeString($item['label']); } else { $label = ''; }
        if (isset($item['mulai']) && $item['mulai'] != '') { $mulai = sanitizeString($item['mulai']); } else { $mulai = null; }
        if (isset($item['selesai']) && $item['selesai'] != '') { $selesai = sanitizeString($item['selesai']); } else { $selesai = null; }
        
        // Mencegah XSS / SQL Injection
        $label_aman = mysqli_real_escape_string($conn, $label);
        
        // Menangani null di query
        if ($mulai == null) { $mulai_sql = "NULL"; } else { $mulai_aman = mysqli_real_escape_string($conn, $mulai); $mulai_sql = "'$mulai_aman'"; }
        if ($selesai == null) { $selesai_sql = "NULL"; } else { $selesai_aman = mysqli_real_escape_string($conn, $selesai); $selesai_sql = "'$selesai_aman'"; }
        
        $query_insert = "INSERT INTO jadwal_seleksi (id_periode, id_admin, label, tanggal_mulai, tanggal_selesai) 
                 VALUES ('$periodeId', '$adminId', '$label_aman', $mulai_sql, $selesai_sql)";
        mysqli_query($conn, $query_insert);
    }
    
    $respon_sukses = array('success' => true, 'message' => 'Jadwal berhasil disimpan');
    jsonResponse($respon_sukses);
}
