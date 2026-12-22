<?php
// api/helper.php
// File ini berisi fungsi-fungsi pendukung yang dipakai berulang di beberapa halaman.
// Tujuan utamanya adalah membuat logika yang sering dipakai tetap mudah dibaca dan mudah dipelajari.

function jsonResponse($data, $statusCode = 200) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function getJsonInput() {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true);

    if (is_array($data)) {
        return $data;
    }

    return array();
}

function validateEmail($email) {
    $emailTervalidasi = filter_var($email, FILTER_VALIDATE_EMAIL);

    if ($emailTervalidasi !== false) {
        return true;
    }

    return false;
}

function sanitizeString($value) {
    $teksBersihDariTag = strip_tags($value);
    $teksFinal = trim($teksBersihDariTag);

    return $teksFinal;
}
