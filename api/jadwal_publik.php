<?php
// api/jadwal_publik.php — endpoint publik (tanpa login) untuk jadwal seleksi
// Dipanggil dari landing page index.html via fetch
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/config.php';

// Tidak menggunakan try-catch karena gaya perkuliahan biasanya menggunakan if-else biasa
$query = "SELECT js.* FROM jadwal_seleksi js JOIN periode pe ON pe.id_periode = js.id_periode WHERE pe.status = 'aktif' ORDER BY js.urutan ASC";
$hasil = mysqli_query($conn, $query);

if ($hasil) {
    $result = array();
    while ($baris = mysqli_fetch_assoc($hasil)) {
        // Pengecekan isi dengan if biasa
        if (isset($baris['tanggal_mulai'])) {
            $mulai = $baris['tanggal_mulai'];
        } else {
            $mulai = null;
        }

        if (isset($baris['tanggal_selesai'])) {
            $selesai = $baris['tanggal_selesai'];
        } else {
            $selesai = null;
        }

        $tanggal = '';
        if ($mulai != null && $selesai != null && $mulai != $selesai) {
            // Format tanggal mulai
            $ts_mulai = strtotime($mulai);
            $bulan = array('','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des');
            $str_mulai = date('d', $ts_mulai) . ' ' . $bulan[(int)date('n', $ts_mulai)] . ' ' . date('Y', $ts_mulai);
            
            // Format tanggal selesai
            $ts_selesai = strtotime($selesai);
            $str_selesai = date('d', $ts_selesai) . ' ' . $bulan[(int)date('n', $ts_selesai)] . ' ' . date('Y', $ts_selesai);
            
            $tanggal = $str_mulai . ' – ' . $str_selesai;
        } else if ($mulai != null) {
            // Jika hanya ada tanggal mulai (atau mulai dan selesai sama)
            $ts_mulai = strtotime($mulai);
            $bulan = array('','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des');
            $str_mulai = date('d', $ts_mulai) . ' ' . $bulan[(int)date('n', $ts_mulai)] . ' ' . date('Y', $ts_mulai);
            
            $tanggal = $str_mulai;
        }
        
        // Pengecekan untuk nilai return
        if ($mulai == null) {
            $mulai_str = '';
        } else {
            $mulai_str = $mulai;
        }
        
        if ($selesai == null) {
            $selesai_str = '';
        } else {
            $selesai_str = $selesai;
        }

        $result[] = array(
            'urutan'        => (int)$baris['urutan'],
            'label'         => $baris['label'],
            'tanggal'       => $tanggal,
            'tanggal_mulai' => $mulai_str,
            'tanggal_selesai' => $selesai_str,
        );
    }

    $respon = array('success' => true, 'data' => $result);
    echo json_encode($respon);
} else {
    // Jika query gagal
    $respon = array('success' => false, 'data' => array());
    echo json_encode($respon);
}
