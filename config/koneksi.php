<?php
date_default_timezone_set('Asia/Jakarta');

$servername = 'localhost';
$username   = 'root';
$password   = '';
$db         = 'webdailyjournal';

try {
    $conn = new mysqli($servername, $username, $password, $db);
    $conn->set_charset('utf8mb4');
} catch (Throwable $e) {
    error_log('Koneksi database gagal: ' . $e->getMessage());
    http_response_code(500);
    exit('Koneksi ke database gagal. Silakan coba beberapa saat lagi.');
}
