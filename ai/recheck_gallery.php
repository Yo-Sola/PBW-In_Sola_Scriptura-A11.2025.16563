<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['username'])) {
    http_response_code(401);
    echo json_encode([
        'ok'      => false,
        'message' => 'Sesi login berakhir. Silakan login kembali.',
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'ok'      => false,
        'message' => 'Metode request harus POST.',
    ]);
    exit;
}

// require_once dirname(__DIR__) . '/koneksi.php';
require_once dirname(__DIR__) . '/config/koneksi.php';
require_once __DIR__ . '/ai_helper.php';

$configPath = dirname(__DIR__) . '/config/ai_config.php';
$aiConfig   = file_exists($configPath) ? require $configPath : [];
if (!is_array($aiConfig)) {
    $aiConfig = [];
}
$aiConfig = array_merge([
    'enabled'  => false,
    'provider' => 'gemini',
    'api_key'  => '',
    'model'    => '',
    'timeout'  => 20,
], $aiConfig);

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'message' => 'ID foto galeri tidak valid.',
    ]);
    exit;
}

$stmt = $conn->prepare('SELECT id, gambar FROM gallery WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$row) {
    http_response_code(404);
    echo json_encode([
        'ok'      => false,
        'message' => 'Data foto galeri tidak ditemukan.',
    ]);
    exit;
}

$gambarName = basename(trim((string) ($row['gambar'] ?? '')));
if ($gambarName === '') {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'message' => 'Nama file gambar kosong.',
    ]);
    exit;
}

$imagePath = dirname(__DIR__) . '/assets/img/' . $gambarName;
$aiResult  = ai_moderate_image($imagePath, $aiConfig);

ai_log(
    $conn,
    'gallery',
    $id,
    'image_mod',
    (string) $aiConfig['provider'],
    $aiResult['status'],
    $aiResult['http_code'],
    $aiResult['error']
);

if (!$aiResult['ok']) {
    echo json_encode([
        'ok'       => false,
        'fallback' => true,
        'status'   => $aiResult['status'],
        'message'  => 'Cek ulang AI gagal (' . $aiResult['status'] . '). Kegagalan sudah dicatat di Log AI; status sebelumnya dipertahankan. Kamu tetap bisa ubah status dan tag secara manual lewat tombol Edit.',
    ]);
    exit;
}

$data     = $aiResult['data'];
$decision = $data['decision'];
$label    = $data['label'];
$score    = $data['score'];
$note     = $data['note'];
$tags     = $data['tags'];
$now      = date('Y-m-d H:i:s');

if (!empty($tags)) {
    $aiTagsCsv = implode(', ', $tags);
    $upd = $conn->prepare(
        'UPDATE gallery
         SET status = ?,
             ai_label = ?,
             ai_score = ?,
             ai_note = ?,
             ai_tags = ?,
             ai_checked_at = ?
         WHERE id = ?'
    );
    $upd->bind_param('ssdsssi', $decision, $label, $score, $note, $aiTagsCsv, $now, $id);
} else {
    $upd = $conn->prepare(
        'UPDATE gallery
         SET status = ?,
             ai_label = ?,
             ai_score = ?,
             ai_note = ?,
             ai_checked_at = ?
         WHERE id = ?'
    );
    $upd->bind_param('ssdssi', $decision, $label, $score, $note, $now, $id);
}

$ok = $upd->execute();
$upd->close();

if (!$ok) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Gagal menyimpan hasil AI ke tabel gallery.',
    ]);
    exit;
}

echo json_encode([
    'ok'      => true,
    'status'  => 'success',
    'data'    => $data,
    'message' => 'Cek ulang AI selesai: ' . $decision . ' (' . $label . ', skor ' . number_format($score, 2) . ').',
]);
