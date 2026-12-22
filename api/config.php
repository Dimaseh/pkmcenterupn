<?php
// api/config.php
// File ini bertanggung jawab untuk menghubungkan aplikasi ke database.
// Struktur dibuat agar alur koneksi dan pemrosesan jadwal lebih mudah dibaca dan dijelaskan.

$modeLaporanMySqli = MYSQLI_REPORT_OFF;
mysqli_report($modeLaporanMySqli);

$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$dbName = 'pkm_center';

$conn = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName);

if (!$conn) {
    http_response_code(500);
    header('Content-Type: application/json');

    $pesanError = 'Gagal terhubung ke database: ' . mysqli_connect_error();
    echo '{"error": true, "message": "' . $pesanError . '"}';
    exit;
}

function syncProposalStatusesBySchedule($conn, $proposalId = null) {
    $queryJadwalAktif = "SELECT js.label, js.tanggal_mulai, js.tanggal_selesai, js.urutan
                         FROM jadwal_seleksi js
                         JOIN periode pe ON pe.id_periode = js.id_periode
                         WHERE pe.status = 'aktif'
                         ORDER BY js.urutan ASC";
    $hasilJadwalAktif = mysqli_query($conn, $queryJadwalAktif);
    if (!$hasilJadwalAktif) {
        return false;
    }

    $batasRevisi = null;
    $mulaiReviewFinal = null;
    $tanggalPengumuman = null;

    while ($barisJadwal = mysqli_fetch_assoc($hasilJadwalAktif)) {
        $labelJadwal = isset($barisJadwal['label']) ? strtolower(trim((string)$barisJadwal['label'])) : '';
        $tanggalMulai = isset($barisJadwal['tanggal_mulai']) ? trim((string)$barisJadwal['tanggal_mulai']) : '';
        $tanggalSelesai = isset($barisJadwal['tanggal_selesai']) ? trim((string)$barisJadwal['tanggal_selesai']) : '';

        if (stripos($labelJadwal, 'revisi') !== false || stripos($labelJadwal, 'perbaikan') !== false) {
            $batasRevisi = ($tanggalSelesai != '') ? $tanggalSelesai : $tanggalMulai;
        }

        if ($tanggalMulai != '' && (stripos($labelJadwal, 'penjurian') !== false || stripos($labelJadwal, 'final') !== false)) {
            $mulaiReviewFinal = $tanggalMulai;
        }

        if ($tanggalMulai != '' && stripos($labelJadwal, 'hasil') !== false) {
            $tanggalPengumuman = $tanggalMulai;
        }
    }

    if ($mulaiReviewFinal == null || $mulaiReviewFinal == '') {
        $mulaiReviewFinal = $tanggalPengumuman;
    }

    if (($mulaiReviewFinal == null || $mulaiReviewFinal == '') && ($batasRevisi == null || $batasRevisi == '')) {
        return false;
    }

    $hariIni = date('Y-m-d');
    $waktuSudahLewat = false;
    if ($batasRevisi != null && $batasRevisi != '') {
        $hariSetelahBatasRevisi = date('Y-m-d', strtotime($batasRevisi . ' +1 day'));
        $waktuSudahLewat = ($hariIni >= $hariSetelahBatasRevisi);
    } else {
        $waktuSudahLewat = ($hariIni >= $mulaiReviewFinal);
    }

    if (!$waktuSudahLewat) {
        return false;
    }

    $queryStatusRevisi = "SELECT id FROM status_proposal WHERE kode_status = 'revisi_t2' LIMIT 1";
    $hasilStatusRevisi = mysqli_query($conn, $queryStatusRevisi);
    $dataStatusRevisi = mysqli_fetch_assoc($hasilStatusRevisi);
    if (!$dataStatusRevisi) {
        return false;
    }
    $idStatusRevisi = (int)$dataStatusRevisi['id'];

    $queryStatusFinal = "SELECT id FROM status_proposal WHERE kode_status = 'review_t3' LIMIT 1";
    $hasilStatusFinal = mysqli_query($conn, $queryStatusFinal);
    $dataStatusFinal = mysqli_fetch_assoc($hasilStatusFinal);
    if (!$dataStatusFinal) {
        return false;
    }
    $idStatusFinal = (int)$dataStatusFinal['id'];

    $klausaProposal = '';
    if ($proposalId !== null && $proposalId !== '') {
        $proposalId = (int)$proposalId;
        $klausaProposal = " AND p.id = '$proposalId'";
    }

    $queryUpdateStatus = "UPDATE proposal p
                          SET p.id_status = '$idStatusFinal'
                          WHERE p.id_status = '$idStatusRevisi'
                            AND (TRIM(COALESCE(p.link_revisi, '')) = '' OR p.link_revisi IS NULL)
                            $klausaProposal";

    return mysqli_query($conn, $queryUpdateStatus);
}
