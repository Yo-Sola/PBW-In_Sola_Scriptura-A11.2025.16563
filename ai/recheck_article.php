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

// Muat config AI dengan aman (tetap jalan walau ai_config.php belum ada / dihapus)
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
        'message' => 'ID artikel tidak valid.',
    ]);
    exit;
}

$stmt = $conn->prepare("SELECT id, gambar FROM article WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$row) {
    http_response_code(404);
    echo json_encode([
        'ok'      => false,
        'message' => 'Artikel tidak ditemukan.',
    ]);
    exit;
}

$gambarName = basename(trim((string) ($row['gambar'] ?? '')));
if ($gambarName === '') {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'message' => 'Artikel ini tidak memiliki gambar untuk diperiksa.',
    ]);
    exit;
}

$imagePath = dirname(__DIR__) . '/assets/img/' . $gambarName;
$aiResult  = ai_moderate_image($imagePath, $aiConfig);

// Catat hasil panggilan (baik sukses maupun gagal) ke ai_logs
ai_log(
    $conn,
    'article',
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
        'message'  => 'Cek ulang AI gagal (' . $aiResult['status'] . '). Kegagalan sudah dicatat di log AI; status sebelumnya dipertahankan. Kamu tetap bisa ubah status dan tag secara manual lewat tombol Edit.',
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

try {
    $conn->begin_transaction();

    $upd = $conn->prepare(
        "UPDATE article
         SET gambar_status = ?,
             gambar_ai_label = ?,
             gambar_ai_score = ?,
             gambar_ai_note = ?,
             gambar_checked_at = ?
         WHERE id = ?"
    );
    $upd->bind_param('ssdssi', $decision, $label, $score, $note, $now, $id);
    $upd->execute();
    $upd->close();

    // Perbarui tag hanya jika AI mengembalikan minimal 1 tag
    if (!empty($tags)) {
        $del = $conn->prepare("DELETE FROM article_tags WHERE article_id = ?");
        $del->bind_param('i', $id);
        $del->execute();
        $del->close();

        $insTag = $conn->prepare("INSERT IGNORE INTO tags (nama) VALUES (?)");
        $selTag = $conn->prepare("SELECT id FROM tags WHERE nama = ?");
        $insRel = $conn->prepare("INSERT IGNORE INTO article_tags (article_id, tag_id, source) VALUES (?, ?, 'ai')");

        foreach ($tags as $tagName) {
            $insTag->bind_param('s', $tagName);
            $insTag->execute();

            $selTag->bind_param('s', $tagName);
            $selTag->execute();
            $tagRes = $selTag->get_result();
            $tagRow = $tagRes ? $tagRes->fetch_assoc() : null;

            if ($tagRow) {
                $tagId = (int) $tagRow['id'];
                $insRel->bind_param('ii', $id, $tagId);
                $insRel->execute();
            }
        }

        $insTag->close();
        $selTag->close();
        $insRel->close();
    }

    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    error_log('Gagal menyimpan hasil cek ulang AI: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Gagal menyimpan hasil AI ke database.',
    ]);
    exit;
}

echo json_encode([
    'ok'      => true,
    'status'  => 'success',
    'data'    => $data,
    'message' => 'Cek ulang AI selesai: ' . $decision . ' (' . $label . ', skor ' . number_format($score, 2) . ').',
]);
