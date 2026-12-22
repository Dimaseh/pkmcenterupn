<?php
// api/reviewer.php
// Endpoint ini menangani kebutuhan data saat dosen reviewer menilai proposal.
// Urutan prosesnya tetap sederhana: cek sesi, cek role, tentukan aksi, lalu jalankan fungsi yang sesuai.
session_start();

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helper.php';

if (!isset($_SESSION['user'])) {
    $responError = array('error' => true, 'message' => 'Tidak terautentikasi');
    jsonResponse($responError, 401);
}

if ($_SESSION['user']['role'] != 'dosen') {
    $responError = array('error' => true, 'message' => 'Tidak terautentikasi');
    jsonResponse($responError, 401);
}

if (isset($_SESSION['user']['identitas'])) {
    $idDosenSaatIni = trim($_SESSION['user']['identitas']);
} else {
    $idDosenSaatIni = trim((string)$_SESSION['user']['id']);
}

if (isset($_GET['action'])) {
    $aksi = $_GET['action'];
} else {
    $aksi = '';
}

if ($aksi == 'dashboard') {
    reviewerDashboard($conn, $idDosenSaatIni);
} else if ($aksi == 'penugasan') {
    listPenugasan($conn, $idDosenSaatIni);
} else if ($aksi == 'riwayat') {
    listRiwayat($conn, $idDosenSaatIni);
} else if ($aksi == 'detail') {
    getDetail($conn, $idDosenSaatIni);
} else if ($aksi == 'submit') {
    submitReview($conn, $idDosenSaatIni);
} else {
    $responError = array('error' => true, 'message' => 'Action tidak valid');
    jsonResponse($responError, 400);
}

// ─── DASHBOARD ───────────────────────────────────────────────────────────────

function reviewerDashboard($conn, $idDosenSaatIni) {
    // 1. Hitung jumlah proposal berdasarkan status yang ditugaskan pada dosen ini
    $queryStatus = "SELECT sp.kode_status AS status, COUNT(*) AS cnt
                    FROM proposal p JOIN status_proposal sp ON sp.id = p.id_status
                    WHERE p.nuptk_reviewer = '$idDosenSaatIni'
                    GROUP BY sp.kode_status";
    $hasilStatus = mysqli_query($conn, $queryStatus);

    $dataPerStatus = array();
    $jumlahProposalTotal = 0;
    while ($baris = mysqli_fetch_assoc($hasilStatus)) {
        $status = $baris['status'];
        $jumlah = (int)$baris['cnt'];
        $dataPerStatus[$status] = $jumlah;
        $jumlahProposalTotal = $jumlahProposalTotal + $jumlah;
    }

    // 2. Hitung proposal yang belum dinilai pada tahap 2 atau 3
    $queryBelumDinilai = "SELECT COUNT(DISTINCT p.id) AS belum
                          FROM proposal p
                          JOIN status_proposal sp ON sp.id = p.id_status
                          WHERE p.nuptk_reviewer = '$idDosenSaatIni'
                            AND (sp.kode_status = 'direview_t2' OR sp.kode_status = 'review_t3')";
    $hasilBelumDinilai = mysqli_query($conn, $queryBelumDinilai);
    $dataBelumDinilai = mysqli_fetch_assoc($hasilBelumDinilai);
    $jumlahBelumDinilai = (int)$dataBelumDinilai['belum'];

    $responSukses = array(
        'success' => true,
        'by_status' => $dataPerStatus,
        'belum_dinilai' => $jumlahBelumDinilai,
        'total' => $jumlahProposalTotal
    );
    jsonResponse($responSukses);
}

// ─── PENUGASAN (Review yang sedang aktif) ────────────────────────────────────

function listPenugasan($conn, $idDosenSaatIni) {
    // Menampilkan proposal yang sedang menunggu review oleh dosen ini
    $query = "SELECT p.id, p.judul, p.link_gdrive, p.tanggal_pengajuan,
                     sk.nama_skema AS skema, sp.kode_status AS status,
                     m.nama AS mahasiswa_nama, m.nim AS mahasiswa_nim,
                     rp.id AS review_id, rp.catatan, rp.keputusan, rp.skor, rp.tahap
              FROM proposal p
              JOIN status_proposal sp ON sp.id = p.id_status
              JOIN skema_pkm sk ON sk.id = p.id_skema
              JOIN mahasiswa m ON m.nim = p.nim_pengusul
              LEFT JOIN review_proposal rp ON rp.id_proposal = p.id AND rp.nuptk_dosen = '$idDosenSaatIni'
              WHERE p.nuptk_reviewer = '$idDosenSaatIni'
                AND (sp.kode_status = 'direview_t2' OR sp.kode_status = 'revisi_t2' OR sp.kode_status = 'review_t3')
              ORDER BY p.created_at DESC";

    $hasil = mysqli_query($conn, $query);

    $rows = array();
    while ($baris = mysqli_fetch_assoc($hasil)) {
        $rows[] = $baris;
    }

    $responSukses = array('success' => true, 'data' => $rows);
    jsonResponse($responSukses);
}

// ─── RIWAYAT (Review yang sudah selesai) ─────────────────────────────────────

function listRiwayat($conn, $idDosenSaatIni) {
    // Menampilkan proposal yang sudah selesai (lolos/tolak) dan telah ada keputusan reviewer
    $query = "SELECT p.id, p.judul, sk.nama_skema AS skema, sp.kode_status AS status,
                     m.nama AS mahasiswa_nama, m.nim AS mahasiswa_nim,
                     rp.catatan, rp.keputusan, rp.skor, rp.tanggal_review
              FROM proposal p
              JOIN status_proposal sp ON sp.id = p.id_status
              JOIN skema_pkm sk ON sk.id = p.id_skema
              JOIN mahasiswa m ON m.nim = p.nim_pengusul
              LEFT JOIN review_proposal rp ON rp.id_proposal = p.id AND rp.nuptk_dosen = '$idDosenSaatIni'
              WHERE p.nuptk_reviewer = '$idDosenSaatIni'
                AND (sp.kode_status = 'lolos' OR sp.kode_status = 'tolak')
                AND rp.keputusan IS NOT NULL
              ORDER BY rp.tanggal_review DESC";

    $hasil = mysqli_query($conn, $query);

    $rows = array();
    while ($baris = mysqli_fetch_assoc($hasil)) {
        $rows[] = $baris;
    }

    $responSukses = array('success' => true, 'data' => $rows);
    jsonResponse($responSukses);
}

// ─── DETAIL PROPOSAL ─────────────────────────────────────────────────────────

function getDetail($conn, $idDosenSaatIni) {
    if (isset($_GET['id'])) { $idProposal = (int)$_GET['id']; } else { $idProposal = 0; }

    if ($idProposal == 0) {
        $responError = array('error' => true, 'message' => 'ID tidak valid');
        jsonResponse($responError, 400);
    }

    // 1. Ambil detail proposal utama
    $queryUtama = "SELECT p.*, sk.nama_skema AS skema, sp.kode_status AS status,
                          m.nama AS mahasiswa_nama, m.nim AS mahasiswa_nim, m.email AS mahasiswa_email
                   FROM proposal p
                   JOIN status_proposal sp ON sp.id = p.id_status
                   JOIN skema_pkm sk ON sk.id = p.id_skema
                   JOIN mahasiswa m ON m.nim = p.nim_pengusul
                   WHERE p.id = '$idProposal' AND p.nuptk_reviewer = '$idDosenSaatIni' LIMIT 1";

    $hasilUtama = mysqli_query($conn, $queryUtama);
    $proposal = mysqli_fetch_assoc($hasilUtama);

    if (!$proposal) {
        $responError = array('error' => true, 'message' => 'Proposal tidak ditemukan atau bukan milik Anda');
        jsonResponse($responError, 404);
    }

    // 2. Ambil data anggota kelompok
    $queryAnggota = "SELECT dk.id, dk.id_proposal, dk.nim_anggota AS nim, dk.peran, dk.nama_lengkap, dk.id_prodi, dk.kontak, dk.urutan, pr.nama AS prodi, pr.fakultas
                     FROM detail_kelompok dk
                     LEFT JOIN prodi pr ON pr.id = dk.id_prodi
                     WHERE dk.id_proposal = '$idProposal' ORDER BY dk.urutan, dk.id";
    $hasilAnggota = mysqli_query($conn, $queryAnggota);

    $daftarAnggota = array();
    while ($baris = mysqli_fetch_assoc($hasilAnggota)) {
        $daftarAnggota[] = $baris;
    }
    $proposal['anggota'] = $daftarAnggota;

    // 3. Ambil entri review terakhir milik dosen ini
    $queryReviewTerakhir = "SELECT * FROM review_proposal
                            WHERE id_proposal = '$idProposal' AND nuptk_dosen = '$idDosenSaatIni'
                            ORDER BY id DESC LIMIT 1";
    $hasilReviewTerakhir = mysqli_query($conn, $queryReviewTerakhir);
    $dataReviewTerakhir = mysqli_fetch_assoc($hasilReviewTerakhir);

    if ($dataReviewTerakhir) {
        $proposal['review'] = $dataReviewTerakhir;
    } else {
        $proposal['review'] = null;
    }

    $responSukses = array('success' => true, 'data' => $proposal);
    jsonResponse($responSukses);
}

// ─── SUBMIT REVIEW (Menyimpan Penilaian) ─────────────────────────────────────

function submitReview($conn, $idDosenSaatIni) {
    $data = getJsonInput();

    if (isset($data['proposal_id'])) { $proposalId = (int)$data['proposal_id']; } else { $proposalId = 0; }
    if (isset($data['catatan'])) { $catatan = trim($data['catatan']); } else { $catatan = ''; }
    if (isset($data['keputusan'])) { $keputusan = sanitizeString($data['keputusan']); } else { $keputusan = ''; } // lolos | revisi | tolak

    if (isset($data['skor']) && $data['skor'] != '') {
        $skor = (int)$data['skor'];
        $skorQuery = "'$skor'";
    } else {
        $skor = null;
        $skorQuery = "NULL";
    }

    if ($proposalId == 0) {
        $responError = array('error' => true, 'message' => 'Parameter tidak valid');
        jsonResponse($responError, 422);
    }

    // Cek apakah proposal memang milik dosen login dan masih ada di fase review yang valid
    $queryCekProposal = "SELECT p.id, sp.kode_status AS status, rp.id AS review_id, rp.tahap
                         FROM proposal p
                         JOIN status_proposal sp ON sp.id = p.id_status
                         LEFT JOIN review_proposal rp ON rp.id_proposal = p.id AND rp.nuptk_dosen = '$idDosenSaatIni'
                            AND rp.keputusan IS NULL
                         WHERE p.id = '$proposalId' AND p.nuptk_reviewer = '$idDosenSaatIni'
                           AND (sp.kode_status = 'direview_t2' OR sp.kode_status = 'review_t3') LIMIT 1";

    $hasilCekProposal = mysqli_query($conn, $queryCekProposal);
    $barisProposal = mysqli_fetch_assoc($hasilCekProposal);

    if (!$barisProposal) {
        $responError = array('error' => true, 'message' => 'Proposal tidak dapat direview saat ini');
        jsonResponse($responError, 422);
    }

    if ($barisProposal['status'] == 'review_t3') {
        $tahapReview = 3;
        $keputusanDiizinkan = array('lolos', 'tolak');
    } else {
        $tahapReview = 2;
        $keputusanDiizinkan = array('lolos', 'revisi');
    }

    if (!in_array($keputusan, $keputusanDiizinkan, true)) {
        $responError = array('error' => true, 'message' => 'Keputusan tidak valid untuk tahap review ini');
        jsonResponse($responError, 422);
    }

    if ($tahapReview == 2 && $keputusan == 'lolos') {
        $statusBaru = 'review_t3';
    } else if ($tahapReview == 2 && $keputusan == 'revisi') {
        $statusBaru = 'revisi_t2';
    } else if ($tahapReview == 3 && $keputusan == 'lolos') {
        $statusBaru = 'lolos';
    } else if ($tahapReview == 3 && $keputusan == 'tolak') {
        $statusBaru = 'tolak';
    } else {
        $statusBaru = 'revisi_t2';
    }

    // Mengambil ID dari status baru
    $query_s2 = "SELECT id FROM status_proposal WHERE kode_status = '$newStatus' LIMIT 1";
    $hasil_s2 = mysqli_query($conn, $query_s2);
    $data_s2 = mysqli_fetch_assoc($hasil_s2);
    $newStatusId = (int)$data_s2['id'];

    // Memulai transaksi SQL
    mysqli_begin_transaction($conn);
    $ada_error = false;
    
    $catatan_aman = mysqli_real_escape_string($conn, $catatan);
    $keputusan_aman = mysqli_real_escape_string($conn, $keputusan);

    // 1. Update atau Insert data review
    if ($row['review_id']) {
        // Jika sudah ada record review yang 'kosong', kita update isinya
        $reviewId = (int)$row['review_id'];
        $query_upd = "UPDATE review_proposal SET catatan='$catatan_aman', keputusan='$keputusan_aman', skor=$skor_sql, tanggal_review=NOW() WHERE id='$reviewId'";
        if (!mysqli_query($conn, $query_upd)) { $ada_error = true; }
    } else {
        // Jika belum ada, buat baru
        $query_ins = "INSERT INTO review_proposal (id_proposal, nuptk_dosen, tahap, catatan, keputusan, skor, tanggal_review) 
                      VALUES ('$proposalId', '$dosenId', '$tahap', '$catatan_aman', '$keputusan_aman', $skor_sql, NOW())";
        if (!mysqli_query($conn, $query_ins)) { $ada_error = true; }
    }
    
    // 2. Jika lolos Tahap 2, sistem otomatis membuat jadwal/slot review kosong untuk Tahap 3
    if ($tahap == 2 && $keputusan == 'lolos') {
        $query_ins3 = "INSERT INTO review_proposal (id_proposal, nuptk_dosen, tahap) VALUES ('$proposalId', '$dosenId', 3)";
        if (!mysqli_query($conn, $query_ins3)) { $ada_error = true; }
    }
    
    // 3. Update status proposal secara keseluruhan
    $query_upd_prop = "UPDATE proposal SET id_status='$newStatusId' WHERE id='$proposalId'";
    if (!mysqli_query($conn, $query_upd_prop)) { $ada_error = true; }
    
    // Menyelesaikan transaksi
    if ($ada_error == false) {
        mysqli_commit($conn);
        $respon_sukses = array('success' => true, 'message' => 'Review berhasil disimpan', 'new_status' => $newStatus);
        jsonResponse($respon_sukses);
    } else {
        mysqli_rollback($conn);
        $respon_error = array('error' => true, 'message' => 'Terjadi kesalahan sistem database');
        jsonResponse($respon_error, 500);
    }
}
