<?php
// api/mahasiswa.php
// File ini menangani jalur data (API) khusus untuk Mahasiswa
session_start();

// Memanggil file koneksi database dan fungsi bantuan
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helper.php';

// Pastikan error PHP dari endpoint tetap dikirim sebagai JSON, bukan halaman HTML.
set_exception_handler(function ($exception) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('error' => true, 'message' => 'Kesalahan server: ' . $exception->getMessage()));
    exit;
});

register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && ($error['type'] == E_ERROR || $error['type'] == E_PARSE || $error['type'] == E_CORE_ERROR || $error['type'] == E_COMPILE_ERROR)) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('error' => true, 'message' => 'Kesalahan PHP: ' . $error['message']));
    }
});

// Mengecek apakah user sudah login dan role-nya mahasiswa
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'mahasiswa') {
    $responError = array('error' => true, 'message' => 'Sesi habis, silakan login ulang');
    jsonResponse($responError, 401);
}

syncProposalStatusesBySchedule($conn);

// Menangkap parameter action
if (isset($_GET['action'])) {
    $aksi = $_GET['action'];
} else {
    $aksi = '';
}

// Mengarahkan ke fungsi yang sesuai menggunakan if-else
if ($aksi == 'list') {
    listProposals($conn);
} else if ($aksi == 'detail') {
    detailProposal($conn);
} else if ($aksi == 'save') {
    saveProposal($conn);
} else if ($aksi == 'delete') {
    deleteProposal($conn);
} else if ($aksi == 'revision') {
    submitRevision($conn);
} else {
    $responError = array('error' => true, 'message' => 'Action tidak valid');
    jsonResponse($responError, 400);
}

// =========================================================================
// FUNGSI-FUNGSI BANTUAN KHUSUS MAHASISWA
// =========================================================================

// Mengambil NIM mahasiswa yang sedang login.
function requireStudentId($data) {
    if (isset($_SESSION['user']['identitas'])) {
        $nimMahasiswa = trim($_SESSION['user']['identitas']);
    } else {
        $nimMahasiswa = '';
    }

    // Fallback ini hanya untuk kompatibilitas session lama.
    if ($nimMahasiswa == '' && isset($_SESSION['user']['id'])) {
        $nimMahasiswa = trim((string)$_SESSION['user']['id']);
    }

    if ($nimMahasiswa == '') {
        $responError = array('error' => true, 'message' => 'Sesi mahasiswa tidak valid');
        jsonResponse($responError, 401);
    }

    return $nimMahasiswa;
}

// Fungsi dasar query SELECT untuk proposal
function proposalSelect() {
    $query = "SELECT p.*, pe.nama_periode, pe.tahun AS periode_tahun,
                     sk.nama_skema AS skema, sp.kode_status AS status,
                     d.nama_lengkap AS reviewer, d.nuptk AS reviewer_nuptk
              FROM proposal p
              LEFT JOIN periode pe ON pe.id_periode = p.id_periode
              LEFT JOIN skema_pkm sk ON sk.id = p.id_skema
              LEFT JOIN status_proposal sp ON sp.id = p.id_status
              LEFT JOIN dosen d ON d.nuptk = p.nuptk_reviewer";
    return $query;
}

// Mengambil satu periode yang sedang aktif untuk pengajuan baru.
function getActivePeriod($conn) {
    $query = "SELECT id_periode, tahun, nama_periode FROM periode WHERE status = 'aktif' ORDER BY tahun DESC LIMIT 1";
    $hasil = mysqli_query($conn, $query);

    if (!$hasil) {
        $responError = array('error' => true, 'message' => 'Gagal membaca periode aktif: ' . mysqli_error($conn));
        jsonResponse($responError, 500);
    }

    $periodeAktif = mysqli_fetch_assoc($hasil);
    if (!$periodeAktif) {
        $responError = array('error' => true, 'message' => 'Belum ada periode seleksi yang aktif. Silakan hubungi admin.');
        jsonResponse($responError, 422);
    }

    return $periodeAktif;
}

// Fungsi untuk menormalkan data proposal sebelum dikirim ke browser
function normalizeProposal($proposal, $members, $reviews) {
    $proposal['id'] = (int)$proposal['id'];
    $proposal['mahasiswaId'] = $proposal['nim_pengusul'];

    if (isset($proposal['skema'])) { $proposal['skema'] = $proposal['skema']; } else { $proposal['skema'] = ''; }

    // Memperbaiki status agar pola nama sama di frontend
    if (isset($proposal['status'])) {
        $statusAwal = $proposal['status'];
    } else {
        $statusAwal = 'draft';
    }

    if ($statusAwal == 'revisi') {
        $proposal['status'] = 'revisi_t2';
    } else if ($statusAwal == 'direview') {
        $proposal['status'] = 'direview_t2';
    } else {
        $proposal['status'] = $statusAwal;
    }

    // Mengatur tanggal
    if (isset($proposal['tanggal_pengajuan']) && $proposal['tanggal_pengajuan'] != null) {
        $proposal['tanggal'] = $proposal['tanggal_pengajuan'];
    } else {
        $proposal['tanggal'] = $proposal['created_at'];
    }

    // Mengatur data dosen pembimbing
    if (isset($proposal['nama_dosen_pembimbing'])) { $proposal['dosen'] = $proposal['nama_dosen_pembimbing']; } else { $proposal['dosen'] = ''; }
    if (isset($proposal['nuptk_dosen_pembimbing'])) { $proposal['nuptkDosen'] = $proposal['nuptk_dosen_pembimbing']; } else { $proposal['nuptkDosen'] = ''; }

    // Mengatur nama kelompok dan link
    if (isset($proposal['nama_kelompok'])) { $proposal['namaKelompok'] = $proposal['nama_kelompok']; } else { $proposal['namaKelompok'] = ''; }
    if (isset($proposal['link_gdrive'])) { $proposal['linkGdrive'] = $proposal['link_gdrive']; } else { $proposal['linkGdrive'] = ''; }
    if (isset($proposal['link_revisi'])) { $proposal['linkRevisi'] = $proposal['link_revisi']; } else { $proposal['linkRevisi'] = ''; }

    // Memisahkan anggota kelompok dan ketua
    $daftarAnggota = array();
    $ketuaKelompok = null;

    foreach ($members as $member) {
        if ($member['peran'] == 'ketua') {
            $ketuaKelompok = $member;
        } else if ($member['peran'] == 'anggota') {
            $daftarAnggota[] = $member;
        }
    }

    $proposal['anggota'] = $daftarAnggota;
    $proposal['ketua'] = $ketuaKelompok;

    // Mengatur review dan catatan terakhir
    $proposal['reviews'] = $reviews;
    if (count($reviews) > 0) {
        $proposal['catatan'] = $reviews[0]['catatan'];
    } else {
        $proposal['catatan'] = null;
    }

    if (!isset($proposal['reviewer'])) { $proposal['reviewer'] = null; }

    return $proposal;
}

// Fungsi untuk mengambil anggota kelompok dari sebuah proposal
function getMembers($conn, $proposalId) {
    $query = "SELECT dk.id, dk.peran, dk.nama_lengkap AS nama,
                     dk.nim_anggota AS nim, dk.id_prodi, p.nama AS prodi, p.fakultas, dk.kontak
              FROM detail_kelompok dk
              LEFT JOIN prodi p ON p.id = dk.id_prodi
              WHERE dk.id_proposal = '$proposalId' ORDER BY dk.urutan, dk.id";
              
    $hasil = mysqli_query($conn, $query);
    $members = array();
    
    while ($baris = mysqli_fetch_assoc($hasil)) {
        $members[] = $baris;
    }
    
    return $members;
}

// Fungsi untuk mengambil riwayat review dari sebuah proposal
function getReviews($conn, $proposalId) {
    $query = "SELECT r.*, d.nama_lengkap AS reviewer 
              FROM review_proposal r 
              LEFT JOIN dosen d ON d.nuptk = r.nuptk_dosen 
              WHERE r.id_proposal = '$proposalId' 
              ORDER BY r.tanggal_review DESC, r.id DESC";
              
    $hasil = mysqli_query($conn, $query);
    $reviews = array();
    
    while ($baris = mysqli_fetch_assoc($hasil)) {
        $reviews[] = $baris;
    }
    
    return $reviews;
}

// Fungsi untuk mencari 1 proposal berdasarkan ID proposal dan ID mahasiswa
function findProposal($conn, $proposalId, $studentId) {
    $query = proposalSelect() . " WHERE p.id = '$proposalId' AND p.nim_pengusul = '$studentId' LIMIT 1";
    $hasil = mysqli_query($conn, $query);
    $proposal = mysqli_fetch_assoc($hasil);
    
    if ($proposal) {
        return $proposal;
    } else {
        return null;
    }
}

// =========================================================================
// FUNGSI UTAMA (AKSI)
// =========================================================================

function listProposals($conn) {
    $studentId = requireStudentId(array());

    $query = proposalSelect() . " WHERE p.nim_pengusul = '$studentId' ORDER BY p.created_at DESC, p.id DESC";
    $hasil = mysqli_query($conn, $query);

    $items = array();
    while ($proposal = mysqli_fetch_assoc($hasil)) {
        $proposalId = (int)$proposal['id'];

        $members = getMembers($conn, $proposalId);
        $reviews = getReviews($conn, $proposalId);

        $items[] = normalizeProposal($proposal, $members, $reviews);
    }

    $queryPengumuman = "SELECT judul, tanggal, isi FROM pengumuman ORDER BY tanggal DESC, id DESC LIMIT 5";
    $hasilPengumuman = mysqli_query($conn, $queryPengumuman);

    $pengumuman = array();
    while ($baris = mysqli_fetch_assoc($hasilPengumuman)) {
        $pengumuman[] = $baris;
    }

    $responSukses = array(
        'success' => true,
        'data' => $items,
        'announcements' => $pengumuman
    );
    jsonResponse($responSukses);
}

function detailProposal($conn) {
    $studentId = requireStudentId(array());

    if (isset($_GET['id'])) { $proposalId = (int)$_GET['id']; } else { $proposalId = 0; }

    $proposal = findProposal($conn, $proposalId, $studentId);

    if ($proposal == null) {
        $responError = array('error' => true, 'message' => 'Proposal tidak ditemukan');
        jsonResponse($responError, 404);
    }

    $members = getMembers($conn, $proposalId);
    $reviews = getReviews($conn, $proposalId);

    $proposalRapi = normalizeProposal($proposal, $members, $reviews);

    $responSukses = array('success' => true, 'data' => $proposalRapi);
    jsonResponse($responSukses);
}

function proposalPayload($data) {
    // Mengekstrak dan membersihkan input form
    if (isset($data['judul'])) { $title = trim($data['judul']); } else { $title = ''; }
    if (isset($data['abstrak'])) { $abstract = trim($data['abstrak']); } else { $abstract = ''; }
    if (isset($data['skema'])) { $scheme = trim($data['skema']); } else { $scheme = ''; }
    if (isset($data['dosen'])) { $supervisor = trim($data['dosen']); } else { $supervisor = ''; }
    
    if ($scheme == '') {
        $respon_error = array('error' => true, 'message' => 'Data proposal belum lengkap (Skema wajib diisi)');
        jsonResponse($respon_error, 422);
    }
    
    if (isset($data['nuptkDosen'])) { $nuptkDosen = trim($data['nuptkDosen']); } else { $nuptkDosen = ''; }
    if (isset($data['namaKelompok'])) { $namaKelompok = trim($data['namaKelompok']); } else { $namaKelompok = ''; }
    if (isset($data['linkGdrive'])) { $linkGdrive = trim($data['linkGdrive']); } else { $linkGdrive = ''; }
    
    // Cek status
    if (isset($data['status']) && $data['status'] == 'diajukan') {
        $status = 'diajukan';
    } else {
        $status = 'draft';
    }
    
    if (isset($data['members']) && is_array($data['members'])) {
        $members = $data['members'];
    } else {
        $members = array();
    }
    
    // Membuat array payload yang bersih
    $payload = array(
        'judul' => $title,
        'abstrak' => $abstract,
        'skema' => $scheme,
        'dosen' => $supervisor,
        'nuptkDosen' => $nuptkDosen,
        'namaKelompok' => $namaKelompok,
        'linkGdrive' => $linkGdrive,
        'status' => $status,
        'members' => $members
    );
    
    return $payload;
}

function saveProposal($conn) {
    $data = getJsonInput();
    $studentId = requireStudentId($data);
    $payload = proposalPayload($data);
    $periodeAktif = getActivePeriod($conn);
    $periodeId = (int)$periodeAktif['id_periode'];
    $tahunPeriode = (int)$periodeAktif['tahun'];
    
    if (isset($data['id'])) { $proposalId = (int)$data['id']; } else { $proposalId = 0; }

    // --- CEK DUPLIKASI PROPOSAL ---
    if ($proposalId == 0) {
        $q_cek_dup = "SELECT p.id, sp.kode_status FROM proposal p JOIN status_proposal sp ON sp.id = p.id_status WHERE p.nim_pengusul = '$studentId' AND p.id_periode = '$periodeId'";
        $h_cek_dup = mysqli_query($conn, $q_cek_dup);
        
        while ($row_dup = mysqli_fetch_assoc($h_cek_dup)) {
            if ($row_dup['kode_status'] != 'draft') {
                $respon_error = array('error' => true, 'message' => 'Anda sudah memiliki proposal yang sedang diproses. Tidak dapat mengajukan proposal baru.');
                jsonResponse($respon_error, 422);
            } else {
                $respon_error = array('error' => true, 'message' => 'Anda memiliki draft proposal yang belum diajukan. Silakan edit draft tersebut melalui menu Proposal Saya.');
                jsonResponse($respon_error, 422);
            }
        }
    }
    // ------------------------------

    if ($payload['namaKelompok'] == '') {
        $respon_error = array('error' => true, 'message' => 'Nama kelompok wajib diisi');
        jsonResponse($respon_error, 422);
    }

    // members array berisi ketua (index 0) + anggota, jadi minimal 4 total, maksimal 5
    $jumlah_member = count($payload['members']);
    if ($jumlah_member < 4 || $jumlah_member > 5) {
        $respon_error = array('error' => true, 'message' => 'Kelompok harus terdiri dari minimal 4 orang (ketua + 3 anggota) dan maksimal 5 orang');
        jsonResponse($respon_error, 422);
    }

    foreach ($payload['members'] as $member) {
        // Validasi nama dan NIM wajib menggunakan if-else panjang (menghindari ?? dan trim inline)
        if (isset($member['nama'])) { $nama_member = trim($member['nama']); } else { $nama_member = ''; }
        if (isset($member['nim'])) { $nim_member = trim($member['nim']); } else { $nim_member = ''; }
        
        if ($nama_member == '' || $nim_member == '') {
            $respon_error = array('error' => true, 'message' => 'Nama dan NIM setiap anggota wajib diisi');
            jsonResponse($respon_error, 422);
        }
    }

    // Validasi link google drive khusus jika ingin diajukan (bukan save draft)
    if ($payload['status'] == 'diajukan') {
        if (!preg_match('/^[0-9]{1,19}$/', $payload['nuptkDosen'])) {
            jsonResponse(array('error' => true, 'message' => 'NUPTK dosen pembimbing wajib diisi dengan angka yang valid'), 422);
        }
        $isDriveUrl = preg_match('/^https?:\/\/(drive\.google\.com|docs\.google\.com)\/.+/i', $payload['linkGdrive']);
        
        if ($isDriveUrl != 1 || filter_var($payload['linkGdrive'], FILTER_VALIDATE_URL) == false) {
            $respon_error = array('error' => true, 'message' => 'Link Google Drive wajib diisi dengan URL yang valid');
            jsonResponse($respon_error, 422);
        }
    }

    // Mengamankan string untuk SQL
    $skema_aman = mysqli_real_escape_string($conn, $payload['skema']);
    $query_skema = "SELECT id FROM skema_pkm WHERE nama_skema = '$skema_aman' LIMIT 1";
    $hasil_skema = mysqli_query($conn, $query_skema);
    if (!$hasil_skema) {
        $respon_error = array('error' => true, 'message' => 'Gagal membaca skema PKM: ' . mysqli_error($conn));
        jsonResponse($respon_error, 500);
    }
    $data_skema = mysqli_fetch_assoc($hasil_skema);
    
    if (!$data_skema) {
        $respon_error = array('error' => true, 'message' => 'Skema PKM tidak valid');
        jsonResponse($respon_error, 422);
    }
    $schemeId = (int)$data_skema['id'];

    $status_aman = mysqli_real_escape_string($conn, $payload['status']);
    $query_status = "SELECT id FROM status_proposal WHERE kode_status = '$status_aman' LIMIT 1";
    $hasil_status = mysqli_query($conn, $query_status);
    if (!$hasil_status) {
        $respon_error = array('error' => true, 'message' => 'Gagal membaca status proposal: ' . mysqli_error($conn));
        jsonResponse($respon_error, 500);
    }
    $data_status = mysqli_fetch_assoc($hasil_status);
    if (!$data_status) {
        $respon_error = array('error' => true, 'message' => 'Status proposal tidak ditemukan: ' . $payload['status']);
        jsonResponse($respon_error, 422);
    }
    $statusId = (int)$data_status['id'];

    // Memulai transaksi SQL
    mysqli_begin_transaction($conn);
    $ada_error = false;
    
    // Mencegah SQL Injection untuk data payload
    $judul_aman = mysqli_real_escape_string($conn, $payload['judul']);
    $abstrak_aman = mysqli_real_escape_string($conn, $payload['abstrak']);
    $dosen_aman = mysqli_real_escape_string($conn, $payload['dosen']);
    $nuptkDosen_aman = mysqli_real_escape_string($conn, $payload['nuptkDosen']);
    $namaKelompok_aman = mysqli_real_escape_string($conn, $payload['namaKelompok']);
    $linkGdrive_aman = mysqli_real_escape_string($conn, $payload['linkGdrive']);
    $status_code = $payload['status'];
    $pesan_error_db = '';

    if ($status_code == 'diajukan') {
        $q_supervisor = "SELECT nuptk FROM dosen WHERE nuptk = '$nuptkDosen_aman' AND peran = 'pembimbing' LIMIT 1 FOR UPDATE";
        $h_supervisor = mysqli_query($conn, $q_supervisor);
        if (!$h_supervisor || !mysqli_fetch_assoc($h_supervisor)) {
            mysqli_rollback($conn);
            jsonResponse(array('error' => true, 'message' => 'NUPTK tersebut belum terdaftar sebagai dosen pembimbing terverifikasi'), 422);
        }

        $q_capacity = "SELECT COUNT(DISTINCT p.id) AS jumlah
                       FROM proposal p
                       JOIN status_proposal sp ON sp.id = p.id_status
                       WHERE p.nuptk_dosen_pembimbing = '$nuptkDosen_aman'
                         AND p.id_periode = '$periodeId'
                         AND sp.kode_status <> 'draft'
                         AND p.id <> '$proposalId'";
        $h_capacity = mysqli_query($conn, $q_capacity);
        $r_capacity = $h_capacity ? mysqli_fetch_assoc($h_capacity) : false;
        if (!$r_capacity || (int)$r_capacity['jumlah'] >= 10) {
            mysqli_rollback($conn);
            jsonResponse(array('error' => true, 'message' => 'Dosen pembimbing sudah mencapai batas 10 kelompok pada periode ini'), 422);
        }
    }

    if ($proposalId > 0) {
        // MODE EDIT
        $existing = findProposal($conn, $proposalId, $studentId);
        
        // Cek apakah status proposal saat ini mengizinkan edit
        $bisa_edit = false;
        if ($existing != null) {
            $status_skrg = $existing['status'];
            if ($status_skrg == 'draft' || $status_skrg == 'revisi' || $status_skrg == 'revisi_t2') {
                $bisa_edit = true;
            }
        }
        
        if ($bisa_edit == false) {
            mysqli_rollback($conn); // batalkan semua
            $respon_error = array('error' => true, 'message' => 'Proposal tidak dapat diedit pada status ini');
            jsonResponse($respon_error, 422);
        }
        
        // Logika tanggal pengajuan: Jika status sekarang diajukan, beri nilai tanggal sekarang, jika tidak biarkan seperti di database
        if ($status_code == 'diajukan') {
            $tgl_sql = "COALESCE(tanggal_pengajuan, NOW())";
        } else {
            $tgl_sql = "tanggal_pengajuan";
        }
        
        $query_update = "UPDATE proposal SET 
                            id_skema = '$schemeId', 
                            id_status = '$statusId', 
                            judul = '$judul_aman', 
                            abstrak = '$abstrak_aman', 
                            nama_dosen_pembimbing = '$dosen_aman', 
                            nuptk_dosen_pembimbing = '$nuptkDosen_aman', 
                            nama_kelompok = '$namaKelompok_aman', 
                            link_gdrive = '$linkGdrive_aman', 
                            tanggal_pengajuan = $tgl_sql 
                         WHERE id = '$proposalId' AND nim_pengusul = '$studentId'";
                         
        if (!mysqli_query($conn, $query_update)) {
            $ada_error = true;
            $pesan_error_db = mysqli_error($conn);
        }
        
        $savedId = $proposalId;
        
        // Hapus detail kelompok lama untuk diganti dengan yang baru
        $query_hapus_kelompok = "DELETE FROM detail_kelompok WHERE id_proposal = '$proposalId'";
        if (!mysqli_query($conn, $query_hapus_kelompok)) {
            $ada_error = true;
            if ($pesan_error_db == '') { $pesan_error_db = mysqli_error($conn); }
        }
        
    } else {
        // MODE INSERT BARU
        if ($status_code == 'diajukan') {
            $tgl_sql = "NOW()";
        } else {
            $tgl_sql = "NULL";
        }
        
        $query_insert = "INSERT INTO proposal (nim_pengusul, id_periode, id_skema, id_status, tahun, judul, abstrak, nama_dosen_pembimbing, nuptk_dosen_pembimbing, nama_kelompok, link_gdrive, tanggal_pengajuan) 
                 VALUES ('$studentId', '$periodeId', '$schemeId', '$statusId', '$tahunPeriode', '$judul_aman', '$abstrak_aman', '$dosen_aman', '$nuptkDosen_aman', '$namaKelompok_aman', '$linkGdrive_aman', $tgl_sql)";
                         
        if (mysqli_query($conn, $query_insert)) {
            $savedId = (int)mysqli_insert_id($conn);
        } else {
            $ada_error = true;
            $savedId = 0;
            $pesan_error_db = mysqli_error($conn);
        }
    }

    // Menyimpan daftar anggota
    $members = $payload['members'];
    if (count($members) == 0) {
        $members[] = array('peran' => 'ketua', 'nama' => '', 'nim' => '', 'id_prodi' => null, 'kontak' => '');
    }
    
    // Iterasi untuk menyimpan masing-masing anggota (memecah foreach agar tidak kompleks)
    $index = 0;
    foreach ($members as $member) {
        if (isset($member['nama'])) { $nama_member = trim($member['nama']); } else { $nama_member = ''; }
        if (isset($member['nim'])) { $nim_member = trim($member['nim']); } else { $nim_member = ''; }
        if (isset($member['kontak'])) { $kontak_member = trim($member['kontak']); } else { $kontak_member = ''; }
        if (isset($member['prodi'])) { $prodiNama = trim($member['prodi']); } else { $prodiNama = ''; }
        
        $idProdi = null;
        
        // Mencari id prodi jika nama prodi ada
        if ($prodiNama != '') {
            $prodiNama_aman = mysqli_real_escape_string($conn, $prodiNama);
            $query_cari_prodi = "SELECT id FROM prodi WHERE nama = '$prodiNama_aman' LIMIT 1";
            $hasil_cari = mysqli_query($conn, $query_cari_prodi);
            
            if (mysqli_num_rows($hasil_cari) > 0) {
                $data_prodi = mysqli_fetch_assoc($hasil_cari);
                $idProdi = (int)$data_prodi['id'];
            }
        }
        
        // Jika ada id_prodi yang dikirim langsung dari JS
        if (isset($member['id_prodi']) && $member['id_prodi'] != '') {
            $idProdi = (int)$member['id_prodi'];
        }
        
        if ($index == 0) {
            $role_member = 'ketua';
            $nilai_nim = $studentId;
        } else {
            $role_member = 'anggota';
            $nilai_nim = $nim_member;
        }
        
        // Menyiapkan string SQL
        $nama_aman = mysqli_real_escape_string($conn, $nama_member);
        $nim_aman = mysqli_real_escape_string($conn, $nilai_nim);
        $kontak_aman = mysqli_real_escape_string($conn, $kontak_member);
        $urutan = $index + 1;
        
        if ($idProdi == null) { $idProdi_sql = "NULL"; } else { $idProdi_sql = "'$idProdi'"; }
        
        $query_insert_anggota = "INSERT INTO detail_kelompok (id_proposal, peran, nama_lengkap, nim_anggota, id_prodi, kontak, urutan)
                                 VALUES ('$savedId', '$role_member', '$nama_aman', '$nim_aman', $idProdi_sql, '$kontak_aman', '$urutan')";
        
        if (!mysqli_query($conn, $query_insert_anggota)) {
            $ada_error = true;
            if ($pesan_error_db == '') { $pesan_error_db = mysqli_error($conn); }
        }
        
        $index++;
    }
    
    // Menyelesaikan transaksi
    if ($ada_error == false) {
        mysqli_commit($conn);
        
        if ($payload['status'] == 'diajukan') {
            $pesan = 'Proposal berhasil diajukan';
        } else {
            $pesan = 'Draft berhasil disimpan';
        }
        
        $respon_sukses = array('success' => true, 'message' => $pesan, 'id' => $savedId);
        jsonResponse($respon_sukses);
    } else {
        mysqli_rollback($conn);
        $pesan_gagal = "Gagal menyimpan proposal ke database: " . $pesan_error_db;
        $respon_error = array('error' => true, 'message' => $pesan_gagal);
        jsonResponse($respon_error, 500);
    }
}

function deleteProposal($conn) {
    $data = getJsonInput();
    $studentId = requireStudentId($data);
    
    if (isset($data['id'])) { $proposalId = (int)$data['id']; } else { $proposalId = 0; }
    
    $proposal = findProposal($conn, $proposalId, $studentId);
    
    if ($proposal == null || $proposal['status'] != 'draft') {
        $respon_error = array('error' => true, 'message' => 'Hanya draft yang dapat dihapus');
        jsonResponse($respon_error, 422);
    }
    
    $query_hapus = "DELETE FROM proposal WHERE id = '$proposalId' AND nim_pengusul = '$studentId'";
    
    if (mysqli_query($conn, $query_hapus)) {
        $respon_sukses = array('success' => true, 'message' => 'Proposal berhasil dihapus');
        jsonResponse($respon_sukses);
    } else {
        $respon_error = array('error' => true, 'message' => 'Gagal menghapus proposal');
        jsonResponse($respon_error, 500);
    }
}

function submitRevision($conn) {
    $data = getJsonInput();
    $studentId = requireStudentId($data);
    
    if (isset($data['id'])) { $proposalId = (int)$data['id']; } else { $proposalId = 0; }
    if (isset($data['link_revisi'])) { $link = trim($data['link_revisi']); } else { $link = ''; }
    
    if ($link == '') {
        $respon_error = array('error' => true, 'message' => 'Link revisi wajib diisi');
        jsonResponse($respon_error, 422);
    }
    
    $proposal = findProposal($conn, $proposalId, $studentId);
    
    if ($proposal == null || $proposal['status'] != 'revisi_t2') {
        $respon_error = array('error' => true, 'message' => 'Proposal tidak sedang menunggu revisi');
        jsonResponse($respon_error, 422);
    }

    $query_approved = "SELECT COUNT(*) AS cnt
                       FROM catatan_bimbingan cb
                       LEFT JOIN proposal p ON p.id = cb.id_proposal
                       WHERE cb.id_proposal = '$proposalId'
                         AND p.nim_pengusul = '$studentId'
                         AND cb.status = 'selesai'
                       LIMIT 1";
    $hasil_approved = mysqli_query($conn, $query_approved);
    $data_approved = mysqli_fetch_assoc($hasil_approved);
    if (!$data_approved || (int)$data_approved['cnt'] < 1) {
        $respon_error = array('error' => true, 'message' => 'Revisi belum dapat diunggah karena menunggu persetujuan pembimbing');
        jsonResponse($respon_error, 422);
    }
    
    // Setelah revisi T2 dikirim → masuk review_t3 (naik ke penjurian final)
    $query_status = "SELECT id FROM status_proposal WHERE kode_status = 'review_t3' LIMIT 1";
    $hasil_status = mysqli_query($conn, $query_status);
    $data_status = mysqli_fetch_assoc($hasil_status);
    
    // Menggunakan IF untuk memastikan ID status didapat, jika gagal, gunakan status lama
    if ($data_status) {
        $statusId = (int)$data_status['id'];
    } else {
        $statusId = $proposal['id_status'];
    }
    
    $link_aman = mysqli_real_escape_string($conn, $link);
    
    $query_update = "UPDATE proposal SET link_revisi = '$link_aman', id_status = '$statusId' 
                     WHERE id = '$proposalId' AND nim_pengusul = '$studentId'";
                     
    if (mysqli_query($conn, $query_update)) {
        $respon_sukses = array('success' => true, 'message' => 'Revisi berhasil dikirim');
        jsonResponse($respon_sukses);
    } else {
        $respon_error = array('error' => true, 'message' => 'Gagal mengirim revisi');
        jsonResponse($respon_error, 500);
    }
}
