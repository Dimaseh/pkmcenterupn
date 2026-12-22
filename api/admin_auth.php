<?php
require_once __DIR__ . '/config.php';

function currentAdminRole($conn) {
    if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== 'admin') {
        return null;
    }

    $adminId = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : 0;
    if ($adminId <= 0) {
        return null;
    }

    $result = mysqli_query($conn, "SELECT role_admin FROM admin WHERE id='$adminId' LIMIT 1");
    $admin = $result ? mysqli_fetch_assoc($result) : false;
    if (!$admin || !in_array($admin['role_admin'], array('super_admin', 'admin_pkm'), true)) {
        return null;
    }

    $_SESSION['user']['admin_role'] = $admin['role_admin'];
    return $admin['role_admin'];
}

function requireAdminAccess($conn, $allowedRoles, $apiRequest = false) {
    $adminRole = currentAdminRole($conn);
    if ($adminRole !== null && in_array($adminRole, $allowedRoles, true)) {
        return $adminRole;
    }

    if ($apiRequest) {
        http_response_code($adminRole === null ? 401 : 403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('error' => true, 'message' => 'Akses tidak diizinkan'));
        exit;
    }

    header('Location: ../login.php?forbidden=1');
    exit;
}
