<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'dosen') {
    header('Location: ../login.php');
    exit;
}

$peranDosen = isset($_SESSION['user']['peran_dosen']) ? $_SESSION['user']['peran_dosen'] : array();
if (!in_array('pembimbing', $peranDosen)) {
    header('Location: ../reviewer/index.php');
    exit;
}

require_once '../mahasiswa/panduan.php';
