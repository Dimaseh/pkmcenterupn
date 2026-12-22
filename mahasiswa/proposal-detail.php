<?php
function requireMahasiswaSession(): array
{
    session_start();

    if (!isset($_SESSION['user'])) {
        header('Location: ../login.php');
        exit;
    }

    $user = $_SESSION['user'];
    if (($user['role'] ?? '') !== 'mahasiswa') {
        header('Location: ../login.php');
        exit;
    }

    return $user;
}

function getSessionValue(array $user, string $key, $default = '')
{
    return $user[$key] ?? $default;
}

$user = requireMahasiswaSession();
$mahasiswaId = getSessionValue($user, 'identitas');
$mahasiswaNama = getSessionValue($user, 'nama');
$mahasiswaNim = getSessionValue($user, 'identitas');

if (isset($_GET['id'])) {
    $proposalId = (int) $_GET['id'];
} else {
    $proposalId = 0;
}

if ($proposalId <= 0) {
    header('Location: indexmhs.php');
    exit;
}

$proposal_id = $proposalId;
$mhs_id = $mahasiswaId;
$mhs_nama = $mahasiswaNama;
$mhs_nim = $mahasiswaNim;

// =========================================================================
// MENGAMBIL DATA UTAMA PROPOSAL DARI DATABASE
// =========================================================================
require_once '../api/config.php';
syncProposalStatusesBySchedule($conn, $proposalId);

// Ambil data proposal berdasarkan ID dan NIM pengguna agar mahasiswa hanya dapat melihat proposal miliknya sendiri.
$q_prop = "SELECT p.*, sk.nama_skema AS skema_nama, sp.kode_status AS status_kode
     FROM proposal p
     LEFT JOIN skema_pkm sk ON sk.id = p.id_skema
     LEFT JOIN status_proposal sp ON sp.id = p.id_status
     WHERE p.id = '$proposal_id' AND p.nim_pengusul = '$mhs_id'
     LIMIT 1"; // Membatasi hasil agar hanya ada satu data proposal yang ditampilkan.

// Jalankan query untuk mengambil data proposal.
$h_prop = mysqli_query($conn, $q_prop);
// Ambil hasil query dalam bentuk array asosiatif.
$proposal = mysqli_fetch_assoc($h_prop);

// Jika proposal tidak ditemukan, kemungkinan data sudah dihapus atau bukan milik mahasiswa yang login.
if (!$proposal) {
    header('Location: indexmhs.php');
    exit;
}

// =========================================================================
// MENGAMBIL DATA ANGGOTA KELOMPOK PROPOSAL
// =========================================================================
// Ambil daftar anggota tim yang terhubung dengan proposal ini.
$q_mem = "SELECT dk.id, dk.id_proposal, dk.nim_anggota AS nim, dk.peran, dk.nama_lengkap, dk.id_prodi, dk.kontak, dk.urutan, pr.nama AS prodi, pr.fakultas
     FROM detail_kelompok dk
     LEFT JOIN prodi pr ON pr.id = dk.id_prodi
     WHERE dk.id_proposal = '$proposal_id' ORDER BY dk.urutan, dk.id";
$h_mem = mysqli_query($conn, $q_mem);

$members = array(); // Menampung data anggota tim.
if ($h_mem) {
    while ($b = mysqli_fetch_assoc($h_mem)) {
        $members[] = $b;
    }
}

// =========================================================================
// MENGAMBIL DATA RIWAYAT REVIEW DAN PENILAIAN DARI DOSEN
// =========================================================================
// Ambil komentar dan hasil review dari dosen yang terkait dengan proposal ini.
$q_rev = "SELECT r.*, d.nama_lengkap AS reviewer_nama FROM review_proposal r
     LEFT JOIN dosen d ON d.nuptk = r.nuptk_dosen
     WHERE r.id_proposal = '$proposal_id' ORDER BY r.tanggal_review DESC, r.id DESC";
$h_rev = mysqli_query($conn, $q_rev);

$reviews = array(); // Menampung riwayat review.
if ($h_rev) {
    while ($b = mysqli_fetch_assoc($h_rev)) {
        $reviews[] = $b;
    }
}

$catatanList = array();
$h_catatan = mysqli_query($conn, "SELECT cb.*, 
    COALESCE(d.nama_lengkap, p.nama_dosen_pembimbing, 'Dosen Pembimbing') AS pembimbing_nama,
    COALESCE(cb.status, 'ditindaklanjuti') AS status
  FROM catatan_bimbingan cb
  LEFT JOIN dosen d ON d.nuptk = cb.nuptk_pembimbing
  LEFT JOIN proposal p ON p.id = cb.id_proposal
  WHERE cb.id_proposal = '$proposal_id'
  ORDER BY cb.tanggal_catatan DESC, cb.id DESC");
if ($h_catatan) {
  while ($b = mysqli_fetch_assoc($h_catatan)) {
    $b['status'] = isset($b['status']) && in_array($b['status'], array('ditindaklanjuti', 'selesai'), true) ? $b['status'] : 'ditindaklanjuti';
    $catatanList[] = $b;
  }
}

function labelStatusBimbinganMahasiswa($status) {
  $label = array(
    'ditindaklanjuti' => 'Ditindaklanjuti',
    'selesai' => 'Selesai'
  );
  return isset($label[$status]) ? $label[$status] : ucfirst((string)$status);
}

function hasPembimbingApproval($conn, $proposalId) {
  $query = "SELECT COUNT(*) AS cnt FROM catatan_bimbingan WHERE id_proposal = '$proposalId' AND status = 'selesai' LIMIT 1";
  $hasil = mysqli_query($conn, $query);
  if (!$hasil) return false;
  $row = mysqli_fetch_assoc($hasil);
  return $row && (int)$row['cnt'] > 0;
}

$reviewsT2 = array();
$reviewsT3 = array();
foreach ($reviews as $review) {
  if (isset($review['tahap']) && (int)$review['tahap'] == 2) {
    $reviewsT2[] = $review;
  } else if (isset($review['tahap']) && (int)$review['tahap'] == 3) {
    $reviewsT3[] = $review;
  }
}

// =========================================================================
// MENGAMBIL DATA PENILAIAN TAHAP 1 (CEKLIS ADMIN)
// =========================================================================
$q_t1 = "SELECT * FROM penilaian_t1 WHERE id_proposal='$proposal_id' LIMIT 1";
$h_t1 = mysqli_query($conn, $q_t1);
$penilaian_t1 = mysqli_fetch_assoc($h_t1);
$saved_checklist = array();
if ($penilaian_t1 && $penilaian_t1['checklist_json']) {
    $saved_checklist = json_decode($penilaian_t1['checklist_json'], true);
    if (!is_array($saved_checklist)) $saved_checklist = array();
}

$ketentuanUmum = array(
    'Proposal diawali dari DAFTAR ISI (tidak boleh ada Halaman Sampul dan Halaman Pengesahan)',
    'Nomor halaman sebelum Bab 1 Pendahuluan menggunakan huruf (i,ii,...) di sudut KANAN BAWAH',
    'Nomor halaman inti (Bab 1 - Lampiran) menggunakan angka (1,2,3,...) di sudut KANAN ATAS. Bab 1 - Daftar pustaka maksimal 10 halaman.',
    'Nama lengkap/NIM/Angkatan Keanggotaan tim disarankan minimal dari dua angkatan yang berbeda (tidak wajib)',
    'Font Times New Roman, 12',
    'Judul maksimal 20 kata',
    'Tim terdiri atas 3-5 mahasiswa (termasuk ketua tim)',
    'Ukuran kertas A-4 dengan margin kiri 4 cm, kanan 3 cm, atas 3 cm, dan bawah 3 cm',
    'Penulisan subbab sebelah kiri dalam 1 baris',
    'Link apapun TIDAK BOLEH berwarna biru dan ada underline'
);

$daftarPustaka = 'DAFTAR PUSTAKA (Ditulis menggunakan Harvard Style. Pustaka yang dikutip pada bagian inti harus tercantum pada DAFTAR PUSTAKA, demikian pula sebaliknya. Spasi 1. Dibuat dengan mendeley)';
$lampiranDasar = array(
    'Lampiran 1. Biodata Ketua, Anggota, dan dosen (Format sesuai Pedoman PKM tahun 2026, ditandatangani basah dan lengkap)',
    'Lampiran 2. Justifikasi anggaran kegiatan sesuai template dan total biaya sama dengan RAB pada Bab 4',
    'Lampiran 3. Susunan tim pengusul dan pembagian tugas sesuai template',
    'Lampiran 4. Surat Pernyataan Ketua Tim Pengusul sesuai template, tanda tangan basah, bermeterai 10 ribu'
);

$CHECKLISTS = array(
    'PKM-PM' => array(
        'ketentuanUmum' => $ketentuanUmum,
        'sistematikaIsi' => array(
            '1. PENDAHULUAN : Latar belakang, Tujuan, Manfaat, Luaran',
            '2. GAMBARAN UMUM MASYARAKAT MITRA : Profil masyarakat mitra, ketepatan solusi bagi masyarakat',
            '3. METODE PELAKSANAAN : Perencanaan, pelaksanaan, monitoring dan evaluasi, keberlanjutan program',
            '4. BIAYA DAN JADWAL KEGIATAN : Anggaran biaya, jadwal kegiatan',
            $daftarPustaka,
            'Lampiran 5. Surat pernyataan kesediaan bekerjasama dari mitra sesuai template dan tanda tangan basah'
        )
    ),
    'PKM-VGK' => array(
        'ketentuanUmum' => $ketentuanUmum,
        'sistematikaIsi' => array(
            '1. PENDAHULUAN : Latar belakang, Tujuan, Manfaat, Luaran',
            '2. GAGASAN',
            '3. SKENARIO KONTEN : Sinopsis, rancangan treatment, rancangan naskah skenario',
            '4. METODE PELAKSANAAN : Waktu dan lokasi pelaksanaan, perangkat keras dan lunak, tahapan produksi dan pasca produksi',
            '5. BIAYA DAN JADWAL KEGIATAN : Anggaran biaya, jadwal kegiatan',
            $daftarPustaka
        ),
        'lampiran' => $lampiranDasar
    ),
    'PKM-KC' => array(
        'ketentuanUmum' => $ketentuanUmum,
        'sistematikaIsi' => array(
            '1. PENDAHULUAN : Latar belakang, gagasan karsa cipta, kemutakhiran IPTEK yang diadopsi, potensi program, luaran PKM',
            '2. TINJAUAN PUSTAKA : Subbab sesuai topik proposal',
            '3. TAHAPAN PELAKSANAAN : Alat dan bahan, tahap pelaksanaan',
            '4. BIAYA DAN JADWAL KEGIATAN : Anggaran biaya dan jadwal kegiatan',
            $daftarPustaka
        ),
        'lampiran' => array_merge($lampiranDasar, array('Lampiran 5. Gambaran teknologi yang akan dikembangkan'))
    ),
    'PKM-PI' => array(
        'ketentuanUmum' => $ketentuanUmum,
        'sistematikaIsi' => array(
            '1. PENDAHULUAN : Latar belakang, rumusan masalah, tujuan dan manfaat, solusi yang ditawarkan, luaran PKM-PI',
            '2. TINJAUAN PUSTAKA : Subbab sesuai topik proposal',
            '3. TAHAP PELAKSANAAN : Perencanaan, rancangan IPTEK',
            '4. BIAYA DAN JADWAL KEGIATAN : Anggaran biaya dan jadwal kegiatan',
            $daftarPustaka
        ),
        'lampiran' => array_merge($lampiranDasar, array(
            'Lampiran 5. Surat Pernyataan Kesediaan Bekerjasama dari Mitra (tanda tangan basah)',
            'Lampiran 6. Gambaran IPTEK yang akan diterapkan',
            'Lampiran 7. Denah detail lokasi mitra program'
        ))
    ),
    'PKM-K' => array(
        'ketentuanUmum' => $ketentuanUmum,
        'sistematikaIsi' => array(
            '1. PENDAHULUAN : Latar belakang, spesifikasi dan keunggulan produk, luaran PKM-K',
            '2. GAMBARAN UMUM RENCANA USAHA : Potensi sumber daya, peluang pasar, analisis ekonomi, potensi keberlanjutan usaha',
            '3. METODE PELAKSANAAN : Alat dan bahan, persiapan, produksi, pengemasan, pemasaran',
            '4. BIAYA DAN JADWAL KEGIATAN : Anggaran biaya dan jadwal kegiatan',
            $daftarPustaka
        ),
        'lampiran' => $lampiranDasar
    ),
    'PKM-RSH' => array(
        'ketentuanUmum' => $ketentuanUmum,
        'sistematikaIsi' => array(
            '1. PENDAHULUAN : Latar belakang, rumusan masalah, tujuan riset, manfaat dan kontribusi penelitian, temuan yang ditargetkan, luaran PKM-RSH',
            '2. TINJAUAN PUSTAKA : Subbab sesuai topik riset',
            '3. METODE RISET : Lokasi riset, desain riset, tahapan riset, objek atau variabel dan indikator, sumber dan teknik pengumpulan data, teknik analisis data, dan penyimpulan hasil riset',
            '4. BIAYA DAN JADWAL KEGIATAN : Anggaran biaya dan jadwal kegiatan',
            $daftarPustaka,
            'Bagi yang menggunakan metode survei wajib melampirkan kuesioner lengkap di lampiran'
        ),
        'lampiran' => $lampiranDasar
    ),
    'PKM-GFT' => array(
        'ketentuanUmum' => array_merge($ketentuanUmum, array('Bab 1 - Daftar pustaka sebanyak 8-15 halaman')),
        'sistematikaIsi' => array(
            '1. PENDAHULUAN : Latar belakang, Tujuan, Manfaat',
            '2. GAGASAN : Pemicu gagasan, tawaran solusi, pihak yang dipertimbangkan untuk terlibat, langkah strategis realisasi gagasan',
            '3. KESIMPULAN',
            $daftarPustaka
        ),
        'lampiran' => array_slice($lampiranDasar, 0, 1)
    ),
    'PKM-KI' => array(
        'ketentuanUmum' => $ketentuanUmum,
        'sistematikaIsi' => array(
            '1. PENDAHULUAN : Latar belakang, tujuan, manfaat program, luaran PKM-KI',
            '2. TINJAUAN PUSTAKA : Subbab sesuai topik karya inovatif',
            '3. TAHAP PELAKSANAAN : Waktu pelaksanaan, rancangan IPTEK, proses fabrikasi, keunggulan dan kemanfaatan karya inovatif',
            '4. BIAYA DAN JADWAL KEGIATAN : Anggaran biaya dan jadwal kegiatan',
            $daftarPustaka
        ),
        'lampiran' => array_merge($lampiranDasar, array('Lampiran 5. Gambaran konsep karya inovatif yang akan dihasilkan'))
    ),
    'PKM-RE' => array(
        'ketentuanUmum' => $ketentuanUmum,
        'sistematikaIsi' => array(
            '1. PENDAHULUAN : Latar belakang, rumusan masalah, tujuan riset, urgensi riset, manfaat dan kontribusi riset terhadap ilmu pengetahuan, luaran PKM-RE',
            '2. TINJAUAN PUSTAKA : Subbab sesuai topik riset',
            '3. TAHAP PELAKSANAAN : Waktu dan tempat riset, alat dan bahan, variabel dan desain riset, tahapan dan prosedur riset, cara analisis data',
            '4. BIAYA DAN JADWAL KEGIATAN : Anggaran biaya dan jadwal kegiatan',
            $daftarPustaka
        ),
        'lampiran' => $lampiranDasar
    ),
    'PKM-AI' => array(
        'ketentuanUmum' => array(
            'Proposal tanpa DAFTAR ISI, Halaman Sampul, dan Halaman Pengesahan; langsung pada judul, penulis, dan abstrak',
            'Nomor halaman menggunakan angka (1,2,3,...) di sudut KANAN ATAS. Pendahuluan - Daftar pustaka maksimal 15 halaman',
            'Nama lengkap/NIM/Angkatan Keanggotaan tim disarankan minimal dari dua angkatan yang berbeda (tidak wajib)',
            'Font Times New Roman, 12',
            'Judul maksimal 20 kata, huruf kapital, menonjolkan kata kunci kegiatan ilmiah dan hasil utama, serta menghindari singkatan',
            'Tim terdiri atas 3-5 mahasiswa (termasuk ketua tim)',
            'Ukuran kertas A-4 dengan margin kiri 4 cm, kanan 3 cm, atas 3 cm, dan bawah 3 cm',
            'Penulisan subbab sebelah kiri dalam 1 baris',
            'Link apapun TIDAK BOLEH berwarna biru dan ada underline'
        ),
        'sistematikaIsi' => array(
            'ABSTRAK',
            'PENDAHULUAN',
            'METODE',
            'HASIL DAN PEMBAHASAN',
            'KESIMPULAN',
            'UCAPAN TERIMA KASIH DAN KONTRIBUSI PENULIS',
            $daftarPustaka
        ),
        'lampiran' => array(
            'Lampiran 1. Biodata Ketua, Anggota, dan dosen sesuai Pedoman PKM tahun 2026, ditandatangani basah dan lengkap',
            'Lampiran 2. Kontribusi Ketua, Anggota, dan Dosen Pendamping',
            'Lampiran 3. Surat Pernyataan Ketua Tim Pengusul sesuai template, tanda tangan basah, bermeterai 10 ribu',
            'Lampiran 4. Surat Pernyataan Sumber Tulisan',
            'Lampiran 5. Hasil pengecekan plagiasi dengan indeks similaritas maksimal 25%'
        )
    )
);

$CHECKLISTS['default'] = $CHECKLISTS['PKM-RE'];
$proposalSkema = isset($proposal['skema_nama']) ? $proposal['skema_nama'] : (isset($proposal['skema']) ? $proposal['skema'] : '');
$checklistKey = array_key_exists($proposalSkema, $CHECKLISTS) ? $proposalSkema : 'default';
$checklistSet = $CHECKLISTS[$checklistKey];
$allChecklistItems = array_merge(
    $checklistSet['ketentuanUmum'],
    $checklistSet['sistematikaIsi'],
    isset($checklistSet['lampiran']) ? $checklistSet['lampiran'] : array()
);

// Rubrik yang digunakan pada form penjurian Tahap 3.
$rubrikT3 = array(
  'PKM-K' => array(
    array('label'=>'Kreativitas: Gagasan Usaha (analisis peluang pasar dan sumber data)','bobot'=>15), array('label'=>'Kreativitas: Keunggulan Produk (berbasis IPTEK, unik, bermanfaat)','bobot'=>20), array('label'=>'Rancangan Usaha','bobot'=>20), array('label'=>'Potensi Pelaksanaan dan Perolehan Keuntungan','bobot'=>20), array('label'=>'Potensi Keberlanjutan Usaha','bobot'=>15), array('label'=>'Penjadwalan Kegiatan dan Personalia','bobot'=>5), array('label'=>'Penyusunan Anggaran Biaya','bobot'=>5)
  ),
  'PKM-KC' => array(
    array('label'=>'Kreativitas: Gagasan dan manfaat masa depan','bobot'=>20), array('label'=>'Kreativitas: Kemutakhiran IPTEK yang diadopsi','bobot'=>20), array('label'=>'Kesesuaian Tahap Pelaksanaan','bobot'=>15), array('label'=>'Potensi kontribusi produk luaran terhadap solusi dan IPTEK','bobot'=>25), array('label'=>'Potensi Publikasi Artikel Ilmiah/Kekayaan Intelektual','bobot'=>10), array('label'=>'Penjadwalan Kegiatan dan Personalia','bobot'=>5), array('label'=>'Penyusunan Anggaran Biaya','bobot'=>5)
  ),
  'PKM-KI' => array(
    array('label'=>'Kreativitas: Urgensi Permasalahan dan Cakupan Pengguna','bobot'=>15), array('label'=>'Kreativitas Gagasan Solusi','bobot'=>25), array('label'=>'Kesesuaian Tahap Pelaksanaan','bobot'=>15), array('label'=>'Potensi Produk terhadap dampak ekonomi nasional','bobot'=>10), array('label'=>'Ketepatan IPTEK, Standar, Regulasi dan Metode','bobot'=>25), array('label'=>'Penjadwalan Kegiatan dan Personalia','bobot'=>5), array('label'=>'Penyusunan Anggaran Biaya','bobot'=>5)
  ),
  'PKM-PI' => array(
    array('label'=>'Kreativitas: Identifikasi Permasalahan atau Kebutuhan Mitra','bobot'=>15), array('label'=>'Kreativitas: Ketepatan Solusi yang Ditawarkan','bobot'=>20), array('label'=>'Ketepatan Mitra Program','bobot'=>15), array('label'=>'Potensi Nilai Tambah untuk Mitra Program','bobot'=>20), array('label'=>'Potensi Keberlanjutan Program','bobot'=>20), array('label'=>'Penjadwalan Kegiatan dan Personalia','bobot'=>5), array('label'=>'Penyusunan Anggaran Biaya','bobot'=>5)
  ),
  'PKM-PM' => array(
    array('label'=>'Kreativitas: Perumusan Masalah','bobot'=>10), array('label'=>'Kreativitas: Ketepatan Solusi','bobot'=>25), array('label'=>'Ketepatan Masyarakat Sasaran','bobot'=>15), array('label'=>'Potensi Program: Manfaat untuk Masyarakat','bobot'=>25), array('label'=>'Potensi Program: Evaluasi Pelaksanaan Program','bobot'=>15), array('label'=>'Penjadwalan Kegiatan dan Personalia','bobot'=>5), array('label'=>'Penyusunan Anggaran Biaya','bobot'=>5)
  ),
  'PKM-RE' => array(
    array('label'=>'Kreativitas: Gagasan','bobot'=>15), array('label'=>'Kreativitas: Penyajian Rumusan Masalah','bobot'=>15), array('label'=>'Kreativitas: Perbandingan dengan Riset Terdahulu','bobot'=>10), array('label'=>'Kesesuaian dan Kemutakhiran Metode Riset','bobot'=>15), array('label'=>'Kontribusi Perkembangan Ilmu dan Teknologi','bobot'=>10), array('label'=>'Sintesis Telaah Literatur dan Prediksi Hasil Riset','bobot'=>15), array('label'=>'Kemanfaatan','bobot'=>10), array('label'=>'Penjadwalan Kegiatan dan Personalia','bobot'=>5), array('label'=>'Penyusunan Anggaran Biaya','bobot'=>5)
  ),
  'PKM-RSH' => array(
    array('label'=>'Kreativitas: Gagasan','bobot'=>15), array('label'=>'Kreativitas: Penyajian Rumusan Masalah','bobot'=>15), array('label'=>'Kreativitas: Perbandingan dengan Riset Terdahulu','bobot'=>10), array('label'=>'Kesesuaian dan Kemutakhiran Metode Riset','bobot'=>15), array('label'=>'Kontribusi Perkembangan Ilmu dan Teknologi','bobot'=>10), array('label'=>'Sintesis Telaah Literatur dan Prediksi Hasil Riset','bobot'=>15), array('label'=>'Kemanfaatan','bobot'=>10), array('label'=>'Penjadwalan Kegiatan dan Personalia','bobot'=>5), array('label'=>'Penyusunan Anggaran Biaya','bobot'=>5)
  ),
  'PKM-VGK' => array(
    array('label' => 'Kreativitas: Kreativitas Gagasan (ketepatan solusi, komprehensif, unik, originalitas, dan konstruktif)', 'bobot' => 20),
    array('label' => 'Kreativitas: Kreativitas Komunikasi pada Skenario Konten Video (informatif, kejelasan alur, unik, objektif, dan originalitas)', 'bobot' => 20),
    array('label' => 'Kesesuaian Tahap Pelaksanaan', 'bobot' => 15),
    array('label' => 'Potensi Program: Kontribusi Gagasan terhadap Isu Keprihatinan Bangsa', 'bobot' => 15),
    array('label' => 'Potensi Program: Potensi Efektivitas Informasi pada Skenario Video', 'bobot' => 15),
    array('label' => 'Sumber Informasi', 'bobot' => 5),
    array('label' => 'Penjadwalan Kegiatan dan Personalia', 'bobot' => 5),
    array('label' => 'Penyusunan Anggaran Biaya', 'bobot' => 5)
  ),
  'PKM-AI' => array(
    array('label'=>'JUDUL: Kesesuaian isi dan judul artikel','bobot'=>5), array('label'=>'ABSTRAK: Latar belakang, tujuan, metode, hasil, kesimpulan, kata kunci','bobot'=>10), array('label'=>'PENDAHULUAN: Persoalan dan dasar keilmuan','bobot'=>15), array('label'=>'METODE: Kesesuaian dan pengembangan metode','bobot'=>25), array('label'=>'HASIL DAN PEMBAHASAN: Data, analisis, sintesis, dan perbandingan hasil','bobot'=>30), array('label'=>'KESIMPULAN: Ketercapaian hasil dengan tujuan','bobot'=>10), array('label'=>'DAFTAR PUSTAKA: Sistem Harvard dan kemutakhiran','bobot'=>5)
  ),
  'PKM-GFT' => array(
    array('label'=>'Format Makalah','bobot'=>10), array('label'=>'Gagasan: Kreativitas, kelayakan, dan ruang lingkup','bobot'=>35), array('label'=>'Tahapan solusi dan prediksi keberhasilan','bobot'=>30), array('label'=>'Sumber informasi','bobot'=>15), array('label'=>'Kesimpulan: Prediksi dampak gagasan','bobot'=>10)
  )
);
$rubrikDefault = array(
  array('label' => 'Orisinalitas dan Inovasi', 'bobot' => 25),
  array('label' => 'Metodologi / Pendekatan', 'bobot' => 25),
  array('label' => 'Potensi Kelayakan dan Implementasi', 'bobot' => 25),
  array('label' => 'Dampak dan Luaran', 'bobot' => 25)
);
$rubrikProposal = isset($rubrikT3[$proposal['skema_nama']]) ? $rubrikT3[$proposal['skema_nama']] : $rubrikDefault;

// =========================================================================
// MENYIAPKAN VARIABEL UNTUK DITAMPILKAN KE HALAMAN HTML (MENCEGAH ERROR UNDEFINED)
// =========================================================================

// Mengecek status proposal
if (isset($proposal['status_kode']) && $proposal['status_kode'] != '') { 
    $status = $proposal['status_kode']; 
} else { 
    $status = 'draft'; 
}

// Mengambil variabel lainnya sambil menggunakan fungsi htmlspecialchars untuk mencegah serangan XSS (tampilan script jahat)
if (isset($proposal['judul'])) { $judul = htmlspecialchars($proposal['judul']); } else { $judul = ''; }
if (isset($proposal['skema_nama'])) { $skema = htmlspecialchars($proposal['skema_nama']); } else { $skema = ''; }
if (isset($proposal['nama_dosen_pembimbing'])) { $dosen = htmlspecialchars($proposal['nama_dosen_pembimbing']); } else { $dosen = ''; }
if (isset($proposal['nuptk_dosen_pembimbing'])) { $nuptk = htmlspecialchars($proposal['nuptk_dosen_pembimbing']); } else { $nuptk = ''; }
if (isset($proposal['abstrak'])) { $abstrak = htmlspecialchars($proposal['abstrak']); } else { $abstrak = ''; }
if (isset($proposal['nama_kelompok'])) { $namaKelompok = htmlspecialchars($proposal['nama_kelompok']); } else { $namaKelompok = ''; }
if (isset($proposal['link_gdrive'])) { $linkGdrive = htmlspecialchars($proposal['link_gdrive']); } else { $linkGdrive = ''; }
if (isset($proposal['link_revisi'])) { $linkRevisi = htmlspecialchars($proposal['link_revisi']); } else { $linkRevisi = ''; }

// Mengubah format tanggal pengajuan dari YYYY-MM-DD ke DD MMM YYYY
if (isset($proposal['tanggal_pengajuan']) && $proposal['tanggal_pengajuan'] != '') {
    $tgl = date('d M Y', strtotime($proposal['tanggal_pengajuan']));
} else {
    $tgl = '-';
}

// Mengambil review yang paling baru (indeks 0 dari array $reviews yang sudah diurutkan menurun/DESC)
if (isset($reviews[0])) { 
    $latestReview = $reviews[0]; 
} else { 
    $latestReview = null; 
}

// Jika ada review terbaru, ambil catatan komentarnya
if ($latestReview && isset($latestReview['catatan'])) {
    $catatan = htmlspecialchars($latestReview['catatan']);
} else {
    $catatan = '';
}

// Catatan historis bisa masih disimpan dengan status 'tolak' di database, tetapi
// aturan finalnya adalah otomatis lolos tahap 1 dengan catatan. Status ini dinormalisasi
// agar tampilan checklist admin dan mahasiswa tetap konsisten.
$effectiveStatus = $status;
if ($penilaian_t1 && in_array($effectiveStatus, array('diajukan', 'tolak'), true)) {
    $effectiveStatus = 'lolos_t1';
}

$canUploadRevision = ($effectiveStatus === 'revisi_t2' && hasPembimbingApproval($conn, $proposal_id));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Detail Proposal — PKM Center UPNYK</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.1" rel="stylesheet">
  <style>
    .detail-row { display:flex; padding:14px 0; border-bottom:1px solid var(--clr-gray-100); gap:20px; }
    .detail-row:last-child { border-bottom:none; }
    .detail-label { font-size:12.5px; color:var(--clr-gray-400); font-weight:600; min-width:160px; flex-shrink:0; text-transform:uppercase; letter-spacing:.04em; }
    .detail-value { font-size:14px; color:var(--clr-gray-800); font-weight:500; }
    .member-row { display:flex; align-items:center; gap:12px; padding:10px 0; border-bottom:1px solid var(--clr-gray-100); }
    .member-row:last-child { border-bottom:none; }
    .member-avatar { width:36px; height:36px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:13px; color:#fff; flex-shrink:0; }
    .member-info { flex:1; }
    .member-name { font-size:13.5px; font-weight:600; color:var(--clr-gray-800); }
    .member-nim { font-size:12px; color:var(--clr-gray-400); }
    .review-item { padding:14px 0; border-bottom:1px solid var(--clr-gray-100); }
    .review-item:last-child { border-bottom:none; }
    .review-date { font-size:11px; color:var(--clr-gray-400); margin-bottom:6px; }
    .review-reviewer { font-size:12.5px; font-weight:700; color:var(--clr-primary); margin-bottom:6px; }
    .review-note { font-size:13.5px; color:var(--clr-gray-700); line-height:1.6; font-style:italic; background:var(--clr-gray-50); padding:12px; border-radius:var(--radius-md); border-left:3px solid var(--clr-warning); }
    .status-hero { display:flex; align-items:center; gap:16px; background:var(--clr-gray-50); border-radius:var(--radius-lg); padding:20px; margin-bottom:10px; }
    .status-hero-icon { width:56px; height:56px; border-radius:var(--radius-lg); display:flex; align-items:center; justify-content:center; flex-shrink:0; font-size:28px; }
    .note-box { background: #fff; border: 1px solid var(--clr-gray-200); border-left: 4px solid var(--clr-primary); border-radius: 12px; padding: 16px; }
    .note-head { display:flex; justify-content:space-between; gap:10px; align-items:center; margin-bottom: 8px; }
    .note-status { display:inline-flex; align-items:center; padding:4px 10px; border-radius:999px; font-size:11px; font-weight:800; letter-spacing:.04em; }
    .note-status-ditindaklanjuti { background: rgba(59,130,246,.10); color: #1D4ED8; }
    .note-status-selesai { background: rgba(16,185,129,.12); color: #047857; }
    .note-meta { font-size:12px; color: var(--clr-gray-500); margin-bottom: 8px; }
    .selection-tabs { display:flex; gap:8px; overflow-x:auto; padding:4px; background:var(--clr-gray-50); border-radius:var(--radius-md); }
    .selection-tab { border:1px solid transparent; background:transparent; color:var(--clr-gray-500); border-radius:var(--radius-md); padding:10px 14px; font:inherit; font-size:12.5px; font-weight:700; cursor:pointer; white-space:nowrap; }
    .selection-tab.active { background:#fff; color:var(--clr-primary); border-color:var(--clr-gray-200); box-shadow:0 2px 8px rgba(15,23,42,.06); }
    .selection-panel { display:none; padding-top:18px; }
    .selection-panel.active { display:block; }
    .selection-locked { color:var(--clr-gray-400); background:var(--clr-gray-50); border-radius:var(--radius-md); padding:20px; text-align:center; font-size:13px; }
    .score-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(130px,1fr)); gap:10px; margin-bottom:16px; }
    .score-box { background:var(--clr-gray-50); border:1px solid var(--clr-gray-100); border-radius:var(--radius-md); padding:12px; }
    .score-box-label { font-size:11px; color:var(--clr-gray-400); margin-bottom:4px; }
    .score-box-value { font-size:20px; font-weight:800; color:var(--clr-gray-800); }
    .reviewer-box { display:flex; align-items:center; gap:14px; padding:12px 14px; border:1px solid var(--clr-gray-200); border-radius:14px; background:linear-gradient(180deg, #ffffff 0%, #f8fbff 100%); }
    .reviewer-avatar-wrap { width:52px; height:52px; border-radius:50%; overflow:hidden; border:2px solid rgba(5,86,175,.15); flex-shrink:0; }
    .reviewer-avatar-wrap img { width:100%; height:100%; object-fit:cover; display:block; }
    .reviewer-meta { flex:1; min-width:0; }
    .reviewer-name { font-size:15px; font-weight:800; color:var(--clr-gray-800); margin-bottom:3px; }
    .reviewer-role { font-size:12px; color:var(--clr-gray-500); }
    .reviewer-badge { display:inline-flex; margin-top:8px; padding:4px 8px; border-radius:999px; background:rgba(5,86,175,.08); color:var(--clr-primary); font-size:11px; font-weight:700; }
    .page-content > .proposal-detail-card { margin-bottom:10px; }
    .proposal-detail-grid { gap:10px; }
    .proposal-detail-grid .card { margin-bottom:0; }
    @media (max-width: 640px) {
      .detail-row { display:block; }
      .detail-label { min-width:0; margin-bottom:5px; }
    }
  </style>
</head>
<body class="dashboard-body">
  <div class="sidebar-overlay" id="overlay" onclick="closeMobile()"></div>
  <div class="app-shell">
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-inner">
        <div class="sidebar-header">
          <img src="../assets/images/logo.png" class="sidebar-logo" alt="Logo" onerror="this.src='';this.style.background='rgba(255,255,255,0.2)'">
          <div class="sidebar-brand"><div class="sidebar-brand-name">PKM Center</div><div class="sidebar-brand-sub">UPNYK 2026</div></div>
        </div>
        <nav class="sidebar-nav">
          <a href="indexmhs.php" class="sidebar-link"><svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg><span class="link-text">Dashboard</span></a>
          <a href="proposal-tambah.php" class="sidebar-link"><svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg><span class="link-text">Tambah Proposal</span></a>
          <a href="indexmhs.php#daftar" class="sidebar-link active"><svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg><span class="link-text">Proposal Saya</span></a>
          <a href="panduan.php" class="sidebar-link"><svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477-4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg><span class="link-text">Panduan PKM</span></a>
          <a href="indexmhs.php#pengumuman" class="sidebar-link"><svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg><span class="link-text">Pengumuman</span></a>
          <div class="sidebar-sep"></div>
          <a href="ubah-sandi.php" class="sidebar-link"><svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.5 10.5V7a4.5 4.5 0 00-9 0v3.5m-1.5 0h12a1.5 1.5 0 011.5 1.5v8A1.5 1.5 0 0118 21.5H6A1.5 1.5 0 014.5 20v-8A1.5 1.5 0 016 10.5zm6 4v3"/></svg><span class="link-text">Ubah kata sandi</span></a>
          <a href="../login.php?logout=1" class="sidebar-link" style="color:rgba(255,160,160,0.85)"><svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg><span class="link-text">Keluar</span></a>
        </nav>
        <div class="sidebar-footer">
          <div class="sidebar-user">
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($mhs_nama); ?>&background=1B3A6B&color=fff&size=64" class="sidebar-avatar" alt="Avatar">
            <div class="sidebar-user-info">
              <div class="sidebar-user-name"><?php echo htmlspecialchars($mhs_nama); ?></div>
              <div class="sidebar-user-role"><?php echo htmlspecialchars($mhs_nim); ?> · Mahasiswa</div>
            </div>
          </div>
        </div>
      </div>
    </aside>

    <!-- MAIN -->
    <div class="main-content" id="main">
      <header class="topbar">
        <div class="topbar-left">
          <button class="btn-hamburger" id="hamburger" onclick="openMobile()"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
          <button class="btn-sidebar-toggle" id="desktopToggle" onclick="toggleSidebar()"><svg width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
          <nav class="breadcrumb">
            <a href="indexmhs.php">Dashboard</a>
            <span class="breadcrumb-sep">›</span>
            <a href="indexmhs.php#daftar">Proposal Saya</a>
            <span class="breadcrumb-sep">›</span>
            <span class="breadcrumb-current"><?php 
            $judul_pendek = mb_substr($judul, 0, 35);
            if (mb_strlen($judul) > 35) { $judul_pendek = $judul_pendek . '...'; }
            echo $judul_pendek; 
            ?></span>
          </nav>
        </div>
        <div class="topbar-right">
          <div class="topbar-user">
            <div class="topbar-user-info">
              <span class="topbar-user-name"><?php echo htmlspecialchars($mhs_nama); ?></span>
              <span class="topbar-user-role">Mahasiswa</span>
            </div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($mhs_nama); ?>&background=1B3A6B&color=fff&size=64" class="topbar-avatar" alt="Avatar">
          </div>
        </div>
      </header>

      <main class="page-content">
        <?php
        // Status config
        $statusCfg = array(
          'draft'        => array('label' => 'Draft',                       'desc' => 'Proposal belum diajukan. Lengkapi data dan ajukan sebelum batas waktu.',            'icon' => '📝', 'bg' => '#F1F5F9'),
          'diajukan'     => array('label' => 'Telah Diajukan',               'desc' => 'Proposal sudah dikirim. Admin PKM Center sedang memeriksa kelengkapan.',           'icon' => '📤', 'bg' => '#EFF6FF'),
          'lolos_t1'     => array('label' => 'Lolos Tahap 1 ✅',             'desc' => 'Proposal lolos seleksi administrasi. Menunggu reviewer.',                           'icon' => '✅', 'bg' => '#D1FAE5'),
          'tolak'        => array('label' => 'Tidak Lolos ❌',               'desc' => 'Proposal tidak lolos seleksi. Konsultasikan dengan PKM Center.',                    'icon' => '❌', 'bg' => '#FEE2E2'),
          'direview_t2'  => array('label' => 'Sedang Direview (Tahap 2)',    'desc' => 'Dosen sedang memeriksa isi proposal Anda. Harap bersabar.',                        'icon' => '🔍', 'bg' => '#FEF3C7'),
          'revisi_t2'    => array('label' => 'Perlu Revisi 🔄',              'desc' => 'Perbaiki proposal sesuai catatan reviewer, lalu unggah kembali dokumen terbaru.',     'icon' => '🔄', 'bg' => '#EDE9FE'),
          'review_t3'    => array('label' => 'Penjurian Final ⚖️',           'desc' => 'Proposal sedang dalam proses penjurian final.',                                    'icon' => '⚖️', 'bg' => '#FEF3C7'),
          'lolos'        => array('label' => 'Lolos Seleksi Internal 🎉',    'desc' => 'Selamat! Proposal Anda lolos dan akan diajukan ke tingkat nasional.',               'icon' => '🏆', 'bg' => '#D1FAE5')
        );
        if (isset($statusCfg[$status])) {
            $sc = $statusCfg[$status];
        } else {
            $sc = $statusCfg['draft'];
        }
        ?>

        <!-- Status Hero -->
        <div class="status-hero">
          <div class="status-hero-icon" style="background:<?php echo $sc['bg']; ?>"><?php echo $sc['icon']; ?></div>
          <div style="flex:1">
            <div style="font-size:12px;font-weight:700;color:var(--clr-gray-400);text-transform:uppercase;letter-spacing:.06em;margin-bottom:4px">Status Proposal</div>
            <div style="font-size:20px;font-weight:800;color:var(--clr-gray-900);margin-bottom:4px"><?php echo $sc['label']; ?></div>
            <div style="font-size:13px;color:var(--clr-gray-500)"><?php echo $sc['desc']; ?></div>
          </div>
          <div>
            <?php if ($status === 'draft'): ?>
              <a href="proposal-tambah.php?edit=<?php echo $proposal_id; ?>" class="btn btn-primary">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                Lengkapi &amp; Ajukan
              </a>
            <?php elseif ($status === 'revisi_t2' && $canUploadRevision): ?>
              <button class="btn btn-success" id="btnShowRevisi" onclick="showRevisiUpload()">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                Unggah Revisi
              </button>
            <?php elseif ($status === 'revisi_t2'): ?>
              <span class="badge badge-warning" style="padding:8px 12px;">Menunggu persetujuan pembimbing</span>
            <?php endif; ?>
          </div>
        </div>

        <?php if (!empty($catatanList)): ?>
        <div class="card proposal-detail-card">
          <div class="card-header">
            <div class="card-title">📌 Catatan Pembimbing</div>
            <span class="badge badge-lolos"><?php echo count($catatanList); ?> Catatan</span>
          </div>
          <div class="card-body">
            <div style="display:flex;flex-direction:column;gap:14px;">
              <?php foreach ($catatanList as $note): ?>
                <?php $noteStatus = isset($note['status']) && in_array($note['status'], array('ditindaklanjuti','selesai'), true) ? $note['status'] : 'ditindaklanjuti'; ?>
                <div class="note-box">
                  <div class="note-head">
                    <div style="font-size:13px;font-weight:700;color:var(--clr-gray-800)">
                      <?php echo htmlspecialchars($note['pembimbing_nama'] ?: 'Dosen Pembimbing'); ?>
                    </div>
                    <span class="note-status note-status-<?php echo htmlspecialchars($noteStatus); ?>"><?php echo htmlspecialchars(labelStatusBimbinganMahasiswa($noteStatus)); ?></span>
                  </div>
                  <div class="note-meta">
                    <?php echo !empty($note['tanggal_catatan']) ? date('d M Y, H:i', strtotime($note['tanggal_catatan'])) : 'Tanggal tidak tersedia'; ?>
                  </div>
                  <div style="font-size:14px;color:var(--clr-gray-700);line-height:1.7">
                    <?php echo nl2br(htmlspecialchars($note['catatan'])); ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <?php else: ?>
        <div class="card proposal-detail-card">
          <div class="card-header">
            <div class="card-title">📌 Catatan Pembimbing</div>
          </div>
          <div class="card-body">
            <div style="font-size:14px;color:var(--clr-gray-500);padding:8px 0;">Belum ada catatan pembimbing untuk proposal ini.</div>
          </div>
        </div>
        <?php endif; ?>

        <!-- Riwayat Seleksi -->
        <div class="card proposal-detail-card" id="riwayatSeleksi">
          <div class="card-header"><div class="card-title">📊 Riwayat Seleksi</div><div style="font-size:12px;color:var(--clr-gray-400)">Hasil tiap tahap seleksi proposal</div></div>
          <div class="card-body">
            <div class="selection-tabs" role="tablist">
              <button type="button" class="selection-tab active" data-tab="tahap1">Tahap 1 · Administrasi</button>
              <button type="button" class="selection-tab" data-tab="tahap2">Tahap 2 · Review Dosen</button>
              <button type="button" class="selection-tab" data-tab="tahap3">Tahap 3 · Penjurian Final</button>
            </div>

            <div class="selection-panel active" id="panel-tahap1">
              <?php if ($penilaian_t1): ?>
                <div class="score-grid">
                  <div class="score-box"><div class="score-box-label">Skor Administrasi</div><div class="score-box-value"><?php echo (int)$penilaian_t1['skor']; ?>%</div></div>
                  <div class="score-box"><div class="score-box-label">Keputusan</div><div class="score-box-value" style="font-size:15px;color:#047857"><?php echo ($effectiveStatus === 'lolos_t1') ? 'Lolos T1' : 'Lolos T1 (dengan catatan)'; ?></div></div>
                </div>
                <?php if ($penilaian_t1['catatan']): ?><div class="review-note" style="margin-bottom:14px">“<?php echo htmlspecialchars($penilaian_t1['catatan']); ?>”</div><?php endif; ?>
                <div style="font-size:12px;font-weight:700;color:var(--clr-gray-500);margin-bottom:8px">Poin checklist administrasi</div>
                <?php if ($allChecklistItems): ?>
                  <?php foreach ($allChecklistItems as $item): ?>
                    <?php $isChecked = in_array($item, $saved_checklist, true); ?>
                    <div style="display:flex;gap:8px;padding:7px 0;border-bottom:1px solid var(--clr-gray-100);font-size:13px;color:var(--clr-gray-700)">
                      <span style="color:<?php echo $isChecked ? '#10B981' : '#DC2626'; ?>;font-weight:800"><?php echo $isChecked ? '✓' : '✕'; ?></span>
                      <span><?php echo htmlspecialchars($item); ?></span>
                    </div>
                  <?php endforeach; ?>
                <?php else: ?><div style="font-size:13px;color:var(--clr-gray-400)">Tidak ada poin checklist yang tercatat.</div><?php endif; ?>
              <?php else: ?><div class="selection-locked">Hasil seleksi Tahap 1 belum tersedia.</div><?php endif; ?>
            </div>

            <div class="selection-panel" id="panel-tahap2">
              <?php if ($reviewsT2): ?>
                <?php foreach ($reviewsT2 as $review): ?>
                  <div class="review-item">
                    <div class="review-date"><?php echo $review['tanggal_review'] ? date('d M Y H:i', strtotime($review['tanggal_review'])) : 'Belum diselesaikan'; ?></div>
                    <div class="review-reviewer">👨‍🏫 <?php echo $review['reviewer_nama'] ? htmlspecialchars($review['reviewer_nama']) : 'Dosen Reviewer'; ?></div>
                    <?php if ($review['keputusan']): ?><div style="font-size:12px;font-weight:700;color:var(--clr-primary);margin-bottom:8px">Keputusan: <?php echo htmlspecialchars(strtoupper($review['keputusan'])); ?></div><?php endif; ?>
                    <?php if ($review['catatan']): ?><div class="review-note">“<?php echo htmlspecialchars($review['catatan']); ?>”</div><?php else: ?><div style="font-size:13px;color:var(--clr-gray-400)">Belum ada catatan tertulis.</div><?php endif; ?>
                  </div>
                <?php endforeach; ?>
                <div style="font-size:12px;color:var(--clr-gray-400);margin-top:12px">Komentar pada Google Drive tetap dapat dilihat melalui tautan dokumen proposal.</div>
              <?php else: ?><div class="selection-locked">Hasil penilaian Tahap 2 belum tersedia.</div><?php endif; ?>
            </div>

            <div class="selection-panel" id="panel-tahap3">
              <?php if ($reviewsT3): ?>
                <?php foreach ($reviewsT3 as $review): ?>
                  <div class="review-item">
                    <div class="review-date"><?php echo $review['tanggal_review'] ? date('d M Y H:i', strtotime($review['tanggal_review'])) : 'Belum diselesaikan'; ?></div>
                    <div class="review-reviewer">⚖️ <?php echo $review['reviewer_nama'] ? htmlspecialchars($review['reviewer_nama']) : 'Dosen Juri'; ?></div>
                    <?php if ($review['skor'] !== null): ?>
                      <?php $nilaiRubrik = array(); if (isset($review['kriteria_nilai']) && $review['kriteria_nilai'] != '') { $nilaiRubrik = json_decode($review['kriteria_nilai'], true); if (!is_array($nilaiRubrik)) { $nilaiRubrik = array(); } } ?>
                      <div class="score-box" style="margin:10px 0"><div class="score-box-label">Total Skor Penjurian</div><div class="score-box-value"><?php echo (int)$review['skor']; ?></div><div style="font-size:11px;color:var(--clr-gray-400);margin-top:3px">dari maksimal <?php echo array_sum(array_column($rubrikProposal, 'bobot')) * 7; ?></div></div>
                      <?php if ($nilaiRubrik): ?>
                        <div style="overflow-x:auto;margin:14px 0">
                          <table style="width:100%;border-collapse:collapse;font-size:12.5px">
                            <thead><tr style="background:var(--clr-gray-50);color:var(--clr-gray-600)"><th style="padding:9px;text-align:left">Kriteria</th><th style="padding:9px;text-align:center">Bobot</th><th style="padding:9px;text-align:center">Skor (1-7)</th><th style="padding:9px;text-align:right">Nilai</th></tr></thead>
                            <tbody>
                            <?php foreach ($rubrikProposal as $index => $kriteria): $skorKriteria = isset($nilaiRubrik[$index]) ? (int)$nilaiRubrik[$index] : 0; ?>
                              <tr style="border-bottom:1px solid var(--clr-gray-100)"><td style="padding:9px;line-height:1.45"><?php echo htmlspecialchars($kriteria['label']); ?></td><td style="padding:9px;text-align:center;font-weight:700"><?php echo $kriteria['bobot']; ?></td><td style="padding:9px;text-align:center;font-weight:700;color:var(--clr-primary)"><?php echo $skorKriteria; ?></td><td style="padding:9px;text-align:right;font-weight:700"><?php echo $kriteria['bobot'] * $skorKriteria; ?></td></tr>
                            <?php endforeach; ?>
                            </tbody>
                          </table>
                        </div>
                      <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($review['catatan']): ?><div class="review-note">“<?php echo htmlspecialchars($review['catatan']); ?>”</div><?php else: ?><div style="font-size:13px;color:var(--clr-gray-400)">Belum ada catatan juri.</div><?php endif; ?>
                  </div>
                <?php endforeach; ?>
              <?php else: ?><div class="selection-locked">Hasil penjurian Tahap 3 belum tersedia.</div><?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Grid Layout -->
        <div class="proposal-detail-grid" id="detailLayout">
          <!-- LEFT -->
          <div style="display:flex;flex-direction:column;gap:10px">

            <!-- Info Proposal -->
            <div class="card proposal-detail-card">
              <div class="card-header">
                <div class="card-title">📋 Informasi Proposal</div>
                <?php if ($status === 'draft'): ?>
                  <a href="proposal-tambah.php?edit=<?php echo $proposal_id; ?>" class="btn btn-warning btn-sm">
                    <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    Edit
                  </a>
                <?php endif; ?>
              </div>
              <div class="card-body">
                <div class="detail-row"><div class="detail-label">Judul</div><div class="detail-value"><?php echo $judul; ?></div></div>
                <div class="detail-row"><div class="detail-label">Skema PKM</div><div class="detail-value"><span style="background:var(--clr-primary-light);color:var(--clr-primary);font-weight:700;padding:3px 12px;border-radius:99px"><?php echo $skema; ?></span></div></div>
                <div class="detail-row"><div class="detail-label">Dosen Pembimbing</div><div class="detail-value"><?php echo $dosen; ?><?php if ($nuptk != ''): ?><br><span style="font-size:12px;color:var(--clr-gray-500)">NUPTK: <?php echo $nuptk; ?></span><?php endif; ?></div></div>
                <div class="detail-row"><div class="detail-label">Tanggal Pengajuan</div><div class="detail-value"><?php echo $tgl; ?></div></div>
                <div class="detail-row"><div class="detail-label">Abstrak</div><div class="detail-value" style="color:var(--clr-gray-600);font-style:italic;line-height:1.7"><?php 
                if ($abstrak != '') {
                    echo $abstrak;
                } else {
                    echo '<em>Belum diisi.</em>';
                }
                ?></div></div>
              </div>
            </div>

            <!-- Anggota Tim -->
            <div class="card proposal-detail-card">
              <div class="card-header">
                <div class="card-title">👥 Anggota Tim</div>
                <?php if ($namaKelompok != ''): ?>
                  <span style="font-size:12px;font-weight:600;color:var(--clr-primary);background:rgba(5,86,175,.1);padding:3px 10px;border-radius:99px">Tim <?php echo $namaKelompok; ?></span>
                <?php endif; ?>
              </div>
              <div class="card-body">
                <?php
                $colors = array('#0556AF', '#10B981', '#F59E0B', '#8B5CF6', '#EF4444');
                foreach ($members as $i => $m):
                    if (isset($m['nama_lengkap']) && $m['nama_lengkap'] != '') { $nama = htmlspecialchars($m['nama_lengkap']); } else { $nama = '—'; }
                    $nimValue = isset($m['nim']) && $m['nim'] !== null && $m['nim'] !== '' ? $m['nim'] : '';
                    if ($nimValue !== '') { $nim = htmlspecialchars($nimValue); } else { $nim = '—'; }
                    if (isset($m['prodi']) && $m['prodi'] != '') { $prodi = htmlspecialchars($m['prodi']); } else { $prodi = '—'; }
                    $peran = $m['peran'];
                    
                    $pecah = explode(' ', $nama);
                    $huruf = '';
                    if (isset($pecah[0])) { $huruf = $huruf . substr($pecah[0], 0, 1); }
                    if (isset($pecah[1])) { $huruf = $huruf . substr($pecah[1], 0, 1); }
                    $initials = strtoupper($huruf);
                    
                    $color = $colors[$i % count($colors)];
                ?>
                <div class="member-row">
                  <div class="member-avatar" style="background:<?php echo $color; ?>"><?php echo $initials; ?></div>
                  <div class="member-info">
                    <div class="member-name">
                      <?php echo $nama; ?>
                      <?php if ($peran === 'ketua'): ?><span style="background:#EFF6FF;color:#3B82F6;font-size:10px;font-weight:700;padding:1px 7px;border-radius:99px;margin-left:6px">KETUA</span><?php endif; ?>
                    </div>
                    <div class="member-nim"><?php echo $nim; ?> · <?php echo $prodi; ?></div>
                  </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($members)): ?>
                  <p style="font-size:13px;color:var(--clr-gray-400)">Data anggota belum tersedia.</p>
                <?php endif; ?>
              </div>
            </div>

            <!-- Berkas Proposal -->
            <div class="card proposal-detail-card">
              <div class="card-header"><div class="card-title">📎 Berkas Proposal</div></div>
              <div class="card-body">
                <div style="display:flex;align-items:center;gap:14px;padding:14px;background:rgba(5,86,175,.06);border-radius:var(--radius-md)">
                  <svg width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="var(--clr-primary)"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                  <div style="flex:1;min-width:0">
                    <div style="font-size:13.5px;font-weight:700;color:var(--clr-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?php 
                    if ($linkGdrive != '') {
                        echo $linkGdrive;
                    } else {
                        echo 'Belum ada tautan';
                    }
                    ?></div>
                    <div style="font-size:12px;color:var(--clr-gray-500)">Dokumen Proposal PKM</div>
                  </div>
                  <?php if ($linkGdrive != ''): ?>
                    <a href="<?php echo $linkGdrive; ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">
                      <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                      Buka Link
                    </a>
                  <?php endif; ?>
                </div>

                <?php if ($linkRevisi != ''): ?>
                  <div style="margin-top:12px;padding:12px 14px;background:#F0FDF4;border:1px solid #A7F3D0;border-radius:8px;font-size:13px;color:#065F46">
                    <strong>Link Revisi:</strong> <a href="<?php echo $linkRevisi; ?>" target="_blank" rel="noopener" style="color:var(--clr-primary)"><?php echo $linkRevisi; ?></a>
                  </div>
                <?php endif; ?>

                <!-- Revisi Upload (hanya saat status revisi_t2) -->
                <?php if ($status === 'revisi_t2' && $canUploadRevision): ?>
                <div id="revisiUploadSection" style="display:none;margin-top:16px">
                  <div class="info-box warning" style="margin-bottom:16px">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div><strong>Instruksi Revisi:</strong> Masukkan link Google Drive terbaru dari file PDF proposal yang sudah direvisi.</div>
                  </div>
                  <div style="margin-bottom:16px">
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:6px;color:var(--clr-gray-700)">Link Google Drive Baru <span style="color:red">*</span></label>
                    <input type="url" id="newDriveLink" class="form-control" placeholder="https://drive.google.com/..." required>
                  </div>
                  <button class="btn btn-success" style="width:100%" onclick="submitRevisi()">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Kirim Revisi
                  </button>
                </div>
                <?php elseif ($status === 'revisi_t2'): ?>
                <div class="info-box warning" style="margin-top:16px">
                  <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                  <div>Revisi belum bisa diunggah karena menunggu persetujuan pembimbing.</div>
                </div>
                <?php endif; ?>
              </div>
            </div>

          </div><!-- /left -->

          <!-- RIGHT -->
          <div style="display:flex;flex-direction:column;gap:10px">

            <!-- Reviewer Info -->
            <div class="card proposal-detail-card">
              <div class="card-header"><div class="card-title">👨‍🏫 Reviewer Ditugaskan</div></div>
              <div class="card-body">
                <?php if ($latestReview && isset($latestReview['reviewer_nama']) && $latestReview['reviewer_nama'] != ''): ?>
                  <div class="reviewer-box">
                    <div class="reviewer-avatar-wrap">
                      <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($latestReview['reviewer_nama']); ?>&background=0556AF&color=fff&size=64" alt="Reviewer">
                    </div>
                    <div class="reviewer-meta">
                      <div class="reviewer-name"><?php echo htmlspecialchars($latestReview['reviewer_nama']); ?></div>
                      <div class="reviewer-role">Dosen Reviewer</div>
                      <span class="reviewer-badge">Aktif</span>
                    </div>
                  </div>
                <?php else: ?>
                  <div style="font-size:13px;color:var(--clr-gray-400);text-align:center;padding:20px">Belum ada reviewer yang ditugaskan admin.</div>
                <?php endif; ?>
              </div>
            </div>

          </div><!-- /right -->
        </div><!-- /grid -->
      </main>

      <footer style="text-align:center;padding:16px 24px;font-size:12px;color:var(--clr-gray-400);border-top:1px solid var(--clr-gray-100);background:#fff">
        © <?php echo date('Y'); ?> PKM Center UPN Veteran Yogyakarta
      </footer>
    </div>
  </div>

  <div id="toastContainer" style="position:fixed;bottom:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:8px"></div>

  <script>
    const PROPOSAL_ID = <?php echo $proposal_id; ?>;
    const MHS_ID = <?php echo json_encode($mhs_id); ?>;

    // Sidebar
    const LS_KEY = 'pkm_sidebar';
    const sidebarEl = document.getElementById('sidebar');
    const mainEl    = document.getElementById('main');
    const overlayEl = document.getElementById('overlay');
    function setCollapsed(c) { sidebarEl.classList.toggle('collapsed',c); mainEl.classList.toggle('sidebar-collapsed',c); try{localStorage.setItem(LS_KEY,c?'1':'0');}catch(e){} }
    function toggleSidebar() { setCollapsed(!sidebarEl.classList.contains('collapsed')); }
    try{if(localStorage.getItem(LS_KEY)==='1')setCollapsed(true);}catch(e){}
    function openMobile() { sidebarEl.classList.add('mobile-open'); overlayEl.classList.add('show'); document.body.style.overflow='hidden'; }
    function closeMobile() { sidebarEl.classList.remove('mobile-open'); overlayEl.classList.remove('show'); document.body.style.overflow=''; }

    // Responsive layout
    const layout = document.getElementById('detailLayout');
    function checkLayout() { if(layout) layout.style.gridTemplateColumns = '1fr'; }
    checkLayout(); window.addEventListener('resize', checkLayout);

    // Navigasi hasil seleksi tanpa membuat halaman terpisah.
    document.querySelectorAll('.selection-tab').forEach(function(tab) {
      tab.addEventListener('click', function() {
        const target = this.getAttribute('data-tab');
        document.querySelectorAll('.selection-tab').forEach(function(item) { item.classList.remove('active'); });
        document.querySelectorAll('.selection-panel').forEach(function(panel) { panel.classList.remove('active'); });
        this.classList.add('active');
        const panel = document.getElementById('panel-' + target);
        if (panel) panel.classList.add('active');
      });
    });

    function showRevisiUpload() {
      const section = document.getElementById('revisiUploadSection');
      const button = document.getElementById('btnShowRevisi');
      if (!section) return;

      section.style.display = 'block';
      if (button) button.style.display = 'none';

      setTimeout(function() {
        section.scrollIntoView({ behavior: 'smooth', block: 'start' });
        const input = document.getElementById('newDriveLink');
        if (input) input.focus();
      }, 80);
    }

    // Submit Revisi
    function submitRevisi() {
      let link = '';
      const inputLink = document.getElementById('newDriveLink');
      if (inputLink) {
          link = inputLink.value.trim();
      }
      if (link == '' || !link.startsWith('http')) { 
          showToast('warning','Link Kosong','Masukkan link Google Drive yang valid.'); 
          return; 
      }
      
      fetch('../api/mahasiswa.php?action=revision', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ id: PROPOSAL_ID, mahasiswa_id: MHS_ID, link_revisi: link })
      })
      .then(function(res) {
          return res.json();
      })
      .then(function(data) {
          if (data.error) {
              showToast('danger', 'Gagal', data.message || 'Gagal mengirim revisi');
          } else {
              showToast('success', 'Revisi Terkirim', 'Proposal kembali dalam proses review.');
              setTimeout(function() {
                  location.reload();
              }, 1800);
          }
      })
      .catch(function(e) {
          showToast('danger', 'Gagal', 'Terjadi kesalahan pada sistem.');
      });
    }

    function showToast(type, title, message) {
      const colors = { success:'#10B981', danger:'#EF4444', warning:'#F59E0B' };
      const id = 'toast-' + Date.now();
      const el = document.createElement('div');
      el.id = id;
      el.style.cssText = 'display:flex;align-items:flex-start;gap:10px;background:#fff;border-radius:10px;padding:12px 14px;box-shadow:0 4px 20px rgba(0,0,0,.12);min-width:260px;max-width:340px;';
      
      let c = colors.success;
      if (colors[type]) {
          c = colors[type];
      }
      
      el.innerHTML = '<div style="flex-shrink:0;color:' + c + ';margin-top:2px"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div><div style="flex:1"><div style="font-weight:700;font-size:13px">' + title + '</div><div style="font-size:12px;color:#64748B;margin-top:2px">' + message + '</div></div><button onclick="document.getElementById(\'' + id + '\').remove()" style="background:none;border:none;cursor:pointer;color:#94A3B8;font-size:16px;padding:0">×</button>';
      document.getElementById('toastContainer').appendChild(el);
      setTimeout(function() {
          const t = document.getElementById(id);
          if (t) {
              t.remove();
          }
      }, 4500);
    }
  </script>
</body>
</html>
