<?php
// api/auth.php
// File ini menangani proses login dan registrasi user.
// Alur umum yang dipakai adalah:
// 1. ambil input dari request
// 2. validasi data
// 3. cek data pengguna di database
// 4. simpan session jika berhasil
// 5. kirim respons JSON ke frontend

session_start();

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helper.php';

if (isset($_GET['action'])) {
    $aksi = $_GET['action'];
} else {
    $aksi = null;
}

if ($aksi == null) {
    $respon = array(
        'error' => true,
        'message' => 'Action tidak ditemukan'
    );
    jsonResponse($respon, 400);
}

if ($aksi == 'login') {
    handleLogin($conn);
} else if ($aksi == 'register') {
    handleRegister($conn);
} else {
    $respon = array(
        'error' => true,
        'message' => 'Action tidak valid'
    );
    jsonResponse($respon, 400);
}

function handleLogin($conn) {
    $dataRequest = getJsonInput();

    $emailPengguna = isset($dataRequest['email']) ? sanitizeString($dataRequest['email']) : '';
    $kataSandi = isset($dataRequest['password']) ? $dataRequest['password'] : '';
    $peranPengguna = isset($dataRequest['role']) ? sanitizeString($dataRequest['role']) : '';

    if ($emailPengguna == '' || $kataSandi == '' || $peranPengguna == '') {
        $respon = array(
            'error' => true,
            'message' => 'Email, password, dan role harus diisi'
        );
        jsonResponse($respon, 400);
    }

    $emailAman = mysqli_real_escape_string($conn, $emailPengguna);

    // Proses login admin
    if ($peranPengguna == 'admin') {
        $queryAdmin = "SELECT * FROM admin WHERE email = '$emailAman' LIMIT 1";
        $hasilAdmin = mysqli_query($conn, $queryAdmin);
        $admin = mysqli_fetch_assoc($hasilAdmin);

        if (!$admin) {
            $respon = array(
                'error' => true,
                'message' => 'Email atau password admin salah'
            );
            jsonResponse($respon, 401);
        }

        $passwordValid = false;

        if (password_verify($kataSandi, $admin['password'])) {
            $passwordValid = true;
        } else if ($kataSandi == trim($admin['password'])) {
            $passwordValid = true;
        }

        if ($passwordValid == false) {
            $respon = array(
                'error' => true,
                'message' => 'Email atau password admin salah'
            );
            jsonResponse($respon, 401);
        }

        $sessionUser = array(
            'id' => $admin['id'],
            'role' => 'admin',
            'admin_role' => $admin['role_admin'],
            'nama' => $admin['nama'],
            'identitas' => $admin['email'],
            'email' => $admin['email'],
            'hp' => '',
            'id_prodi' => null,
            'prodi' => '',
            'fakultas' => ''
        );

        $_SESSION['user'] = $sessionUser;

        $respon = array(
            'success' => true,
            'role' => 'admin',
            'admin_role' => $admin['role_admin'],
            'user' => $sessionUser
        );
        jsonResponse($respon);
    }

    // Proses login mahasiswa dan dosen
    if ($peranPengguna != 'mahasiswa' && $peranPengguna != 'dosen') {
        $respon = array(
            'error' => true,
            'message' => 'Role tidak valid'
        );
        jsonResponse($respon, 400);
    }

    if ($peranPengguna == 'mahasiswa') {
        $namaTabel = 'mahasiswa';
        $kolomIdentitas = 'nim';
    } else {
        $namaTabel = 'dosen';
        $kolomIdentitas = 'nuptk';
    }

    $queryUser = "SELECT u.*, p.nama AS prodi_nama, p.fakultas AS prodi_fakultas
                  FROM `$namaTabel` u
                  LEFT JOIN prodi p ON p.id = u.id_prodi
                  WHERE u.email = '$emailAman' OR u.$kolomIdentitas = '$emailAman' LIMIT 1";

    $hasilUser = mysqli_query($conn, $queryUser);
    $userLogin = mysqli_fetch_assoc($hasilUser);

    if (!$userLogin) {
        if ($peranPengguna == 'dosen') {
            $queryPending = "SELECT password FROM pendaftaran_dosen
                             WHERE (email = '$emailAman' OR nuptk = '$emailAman')
                             AND status = 'menunggu' LIMIT 1";
            $hasilPending = mysqli_query($conn, $queryPending);
            $dataPending = $hasilPending ? mysqli_fetch_assoc($hasilPending) : false;

            if ($dataPending && password_verify($kataSandi, $dataPending['password'])) {
                jsonResponse(array(
                    'error' => true,
                    'message' => 'Pendaftaran dosen Anda masih menunggu verifikasi admin'
                ), 403);
            }
        }

        $respon = array(
            'error' => true,
            'message' => 'Email/NIM/NUPTK atau password salah'
        );
        jsonResponse($respon, 401);
    }

    $passwordValid = false;

    if (password_verify($kataSandi, $userLogin['password'])) {
        $passwordValid = true;
    } else if ($kataSandi == $userLogin['password']) {
        $passwordValid = true;

        $passwordBaru = password_hash($kataSandi, PASSWORD_DEFAULT);
        $identitasUser = mysqli_real_escape_string($conn, $userLogin[$kolomIdentitas]);

        $queryUpdate = "UPDATE `$namaTabel` SET password = '$passwordBaru' WHERE `$kolomIdentitas` = '$identitasUser'";
        mysqli_query($conn, $queryUpdate);
        $userLogin['password'] = $passwordBaru;
    }

    if ($passwordValid == false) {
        $respon = array(
            'error' => true,
            'message' => 'Email/NIM/NUPTK atau password salah'
        );
        jsonResponse($respon, 401);
    }

    $namaUser = isset($userLogin['nama']) ? $userLogin['nama'] : (isset($userLogin['nama_lengkap']) ? $userLogin['nama_lengkap'] : '');
    $identitasUser = isset($userLogin[$kolomIdentitas]) ? $userLogin[$kolomIdentitas] : '';
    $hpUser = isset($userLogin['hp']) ? $userLogin['hp'] : '';
    $idProdiUser = isset($userLogin['id_prodi']) ? $userLogin['id_prodi'] : null;
    $prodiUser = isset($userLogin['prodi_nama']) ? $userLogin['prodi_nama'] : '';
    $fakultasUser = isset($userLogin['prodi_fakultas']) ? $userLogin['prodi_fakultas'] : '';

    $peranDosen = array();
    if ($peranPengguna == 'dosen' && isset($userLogin['peran']) && in_array($userLogin['peran'], array('pembimbing', 'reviewer'), true)) {
        $peranDosen[] = $userLogin['peran'];
    }

    $sessionUser = array(
        'id' => $identitasUser,
        'role' => $peranPengguna,
        'nama' => $namaUser,
        'identitas' => $identitasUser,
        'email' => $userLogin['email'],
        'hp' => $hpUser,
        'id_prodi' => $idProdiUser,
        'prodi' => $prodiUser,
        'fakultas' => $fakultasUser,
        'peran_dosen' => $peranDosen
    );

    $_SESSION['user'] = $sessionUser;

    $respon = array(
        'success' => true,
        'role' => $peranPengguna,
        'user' => $sessionUser
    );
    jsonResponse($respon);
}

function handleRegister($conn) {
    $data = getJsonInput();

    $role = isset($data['role']) ? sanitizeString($data['role']) : '';
    $nama = isset($data['nama']) ? sanitizeString($data['nama']) : '';
    $identitas = isset($data['identitas']) ? sanitizeString($data['identitas']) : '';
    $hp = isset($data['hp']) ? sanitizeString($data['hp']) : '';
    $email = isset($data['email']) ? sanitizeString($data['email']) : '';
    $password = isset($data['password']) ? $data['password'] : '';
    $prodi = isset($data['prodi']) ? sanitizeString($data['prodi']) : '';
    $peran = isset($data['peran']) ? sanitizeString($data['peran']) : '';
    $idProdi = (isset($data['id_prodi']) && $data['id_prodi'] != '') ? (int) $data['id_prodi'] : null;

    if ($role != 'mahasiswa' && $role != 'dosen') {
        $response = array('error' => true, 'message' => 'Role tidak valid');
        jsonResponse($response, 400);
    }

    if ($role == 'dosen' && !in_array($peran, array('pembimbing', 'reviewer'), true)) {
        $response = array('error' => true, 'message' => 'Pilih peran dosen yang valid');
        jsonResponse($response, 400);
    }

    if ($nama == '' || $identitas == '' || $hp == '' || $email == '' || $password == '') {
        $response = array('error' => true, 'message' => 'Semua field harus diisi');
        jsonResponse($response, 400);
    }

    if (validateEmail($email) == false) {
        $response = array('error' => true, 'message' => 'Email tidak valid');
        jsonResponse($response, 400);
    }

    $identitas = preg_replace('/\D+/', '', $identitas);
    $hp = preg_replace('/\D+/', '', $hp);

    if (!preg_match('/^[0-9]{1,50}$/', $identitas)) {
        $response = array('error' => true, 'message' => 'Identitas harus berupa angka dan maksimal 50 digit');
        jsonResponse($response, 400);
    }

    if (!preg_match('/^[0-9]{1,20}$/', $hp)) {
        $response = array('error' => true, 'message' => 'Nomor HP harus berupa angka dan maksimal 20 digit');
        jsonResponse($response, 400);
    }

    if ($prodi == '' && $idProdi == null) {
        $response = array('error' => true, 'message' => 'Program studi wajib diisi');
        jsonResponse($response, 400);
    }

    $emailAman = mysqli_real_escape_string($conn, $email);
    $identitasAman = mysqli_real_escape_string($conn, $identitas);
    $namaAman = mysqli_real_escape_string($conn, $nama);
    $hpAman = mysqli_real_escape_string($conn, $hp);

    if ($idProdi == null && $prodi != '') {
        $prodiAman = mysqli_real_escape_string($conn, $prodi);
        $queryCariProdi = "SELECT id FROM prodi WHERE nama = '$prodiAman' LIMIT 1";
        $hasilProdi = mysqli_query($conn, $queryCariProdi);

        if (mysqli_num_rows($hasilProdi) > 0) {
            $dataProdi = mysqli_fetch_assoc($hasilProdi);
            $idProdi = $dataProdi['id'];
        }
    }

    if ($idProdi == null) {
        $idProdiSql = 'NULL';
    } else {
        $idProdiSql = "'$idProdi'";
    }

    if ($role == 'mahasiswa') {
        $namaTabel = 'mahasiswa';
        $kolomIdentitas = 'nim';
    } else {
        $namaTabel = 'dosen';
        $kolomIdentitas = 'nuptk';
    }

    $queryCekAkunAktif = "SELECT COUNT(*) as jumlah FROM `$namaTabel` WHERE email = '$emailAman' OR $kolomIdentitas = '$identitasAman'";
    $hasilCekAkunAktif = mysqli_query($conn, $queryCekAkunAktif);
    $dataCekAkunAktif = mysqli_fetch_assoc($hasilCekAkunAktif);

    if ($dataCekAkunAktif['jumlah'] > 0) {
        $response = array('error' => true, 'message' => 'Email atau identitas sudah terdaftar');
        jsonResponse($response, 409);
    }

    if ($role == 'dosen') {
        $queryCekPending = "SELECT COUNT(*) AS jumlah FROM pendaftaran_dosen
                            WHERE status = 'menunggu'
                            AND (email = '$emailAman' OR nuptk = '$identitasAman')";
        $hasilCekPending = mysqli_query($conn, $queryCekPending);
        $dataCekPending = mysqli_fetch_assoc($hasilCekPending);

        if ($dataCekPending && (int) $dataCekPending['jumlah'] > 0) {
            jsonResponse(array(
                'error' => true,
                'message' => 'Pendaftaran dengan email atau NUPTK tersebut sedang menunggu verifikasi'
            ), 409);
        }
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    if ($role == 'dosen') {
        $peranAman = mysqli_real_escape_string($conn, $peran);
        $queryInsert = "INSERT INTO pendaftaran_dosen (nuptk, peran, nama_lengkap, id_prodi, hp, email, password, status)
                        VALUES ('$identitasAman', '$peranAman', '$namaAman', $idProdiSql, '$hpAman', '$emailAman', '$passwordHash', 'menunggu')";

        $sukses = mysqli_query($conn, $queryInsert);
        if ($sukses) {
            jsonResponse(array(
                'success' => true,
                'message' => 'Pendaftaran dosen berhasil dikirim dan menunggu verifikasi admin'
            ));
        }

        jsonResponse(array(
            'error' => true,
            'message' => 'Gagal mengirim pendaftaran dosen: ' . mysqli_error($conn)
        ), 500);
    }

    if ($role == 'mahasiswa') {
        $queryInsert = "INSERT INTO mahasiswa (nim, nama, id_prodi, hp, email, password)
                        VALUES ('$identitasAman', '$namaAman', $idProdiSql, '$hpAman', '$emailAman', '$passwordHash')";
    } else {
        $queryInsert = "INSERT INTO dosen (nuptk, nama_lengkap, id_prodi, hp, email, password)
                        VALUES ('$identitasAman', '$namaAman', $idProdiSql, '$hpAman', '$emailAman', '$passwordHash')";
    }

    $sukses = mysqli_query($conn, $queryInsert);

    if ($sukses) {
        $response = array('success' => true, 'message' => 'Registrasi berhasil');
        jsonResponse($response);
    }

    $response = array(
        'error' => true,
        'message' => 'Gagal menyimpan data: ' . mysqli_error($conn)
    );
    jsonResponse($response, 500);
}

