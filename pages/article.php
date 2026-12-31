<?php
// include_once "upload_foto.php";
include_once dirname(__DIR__) . '/helpers/upload_foto.php';
// require_once __DIR__ . '/ai/ai_helper.php';
require_once dirname(__DIR__) . '/ai/ai_helper.php';

// Muat config AI secara aman
// $configPath = __DIR__ . '/config/ai_config.php';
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

/**
 * Bersihkan input tag (string dipisah koma atau array) jadi array unik huruf kecil.
 */
function article_normalize_tags($raw): array
{
    $items = is_array($raw) ? $raw : explode(',', (string) $raw);
    $clean = [];
    foreach ($items as $item) {
        if (!is_string($item)) {
            continue;
        }
        $tag = ai_cut_text(strtolower(trim($item)), 40);
        if ($tag !== '') {
            $clean[] = $tag;
        }
    }
    return array_slice(array_values(array_unique($clean)), 0, 5);
}

/**
 * Ambil daftar nama tag yang sudah tersimpan untuk satu artikel (urut alfabet).
 */
function article_get_tag_names(mysqli $conn, int $articleId): array
{
    $names = [];
    $stmt  = $conn->prepare(
        "SELECT t.nama
         FROM article_tags atg
         INNER JOIN tags t ON t.id = atg.tag_id
         WHERE atg.article_id = ?
         ORDER BY t.nama ASC"
    );
    $stmt->bind_param('i', $articleId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        $names[] = $r['nama'];
    }
    $stmt->close();
    return $names;
}

/**
 * Ganti relasi tag sebuah artikel dengan daftar tag baru.
 */
function article_save_tags(mysqli $conn, int $articleId, array $tags, string $source = 'manual'): void
{
    $source = ($source === 'ai') ? 'ai' : 'manual';

    $del = $conn->prepare("DELETE FROM article_tags WHERE article_id = ?");
    $del->bind_param('i', $articleId);
    $del->execute();
    $del->close();

    if (empty($tags)) {
        return;
    }

    $insTag = $conn->prepare("INSERT IGNORE INTO tags (nama) VALUES (?)");
    $selTag = $conn->prepare("SELECT id FROM tags WHERE nama = ?");
    $insRel = $conn->prepare("INSERT IGNORE INTO article_tags (article_id, tag_id, source) VALUES (?, ?, ?)");

    foreach ($tags as $tagName) {
        $insTag->bind_param('s', $tagName);
        $insTag->execute();

        $selTag->bind_param('s', $tagName);
        $selTag->execute();
        $res    = $selTag->get_result();
        $tagRow = $res ? $res->fetch_assoc() : null;

        if ($tagRow) {
            $tagId = (int) $tagRow['id'];
            $insRel->bind_param('iis', $articleId, $tagId, $source);
            $insRel->execute();
        }
    }

    $insTag->close();
    $selTag->close();
    $insRel->close();
}

function article_redirect_alert(string $message): void
{
    $safeMsg = json_encode($message, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT);
    echo "<script>alert({$safeMsg}); document.location='admin.php?page=article';</script>";
    exit;
}

// ==========================================
// PROSES SIMPAN (TAMBAH / EDIT)
// ==========================================
if (isset($_POST['simpan'])) {
    $judul    = trim((string) ($_POST['judul'] ?? ''));
    $isi      = trim((string) ($_POST['isi'] ?? ''));
    $tanggal  = date("Y-m-d H:i:s");
    $username = (string) $_SESSION['username'];

    if ($judul === '' || $isi === '') {
        article_redirect_alert('Judul dan isi artikel wajib diisi.');
    }

    $hasNewImage = isset($_FILES['gambar'])
        && ($_FILES['gambar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        && trim((string) ($_FILES['gambar']['name'] ?? '')) !== '';

    $newGambarName = '';
    if ($hasNewImage) {
        if (($_FILES['gambar']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            article_redirect_alert('Upload gagal (kode error PHP: ' . (int) $_FILES['gambar']['error'] . ').');
        }
        $cek_upload = upload_foto($_FILES['gambar']);
        if (!$cek_upload['status']) {
            article_redirect_alert((string) $cek_upload['message']);
        }
        $newGambarName = basename((string) $cek_upload['message']);
    }

    $manualTags = article_normalize_tags($_POST['tags_manual'] ?? '');
    $editId     = isset($_POST['id']) ? (int) $_POST['id'] : 0;

    if ($editId > 0) {
        // --- MODE EDIT ---
        $selOld = $conn->prepare(
            "SELECT gambar, gambar_status, gambar_ai_label, gambar_ai_score, gambar_ai_note, gambar_checked_at
             FROM article WHERE id = ?"
        );
        $selOld->bind_param('i', $editId);
        $selOld->execute();
        $oldRes = $selOld->get_result();
        $oldRow = $oldRes ? $oldRes->fetch_assoc() : null;
        $selOld->close();

        if (!$oldRow) {
            if ($newGambarName !== '' && file_exists(dirname(__DIR__) . '/assets/img/' . $newGambarName)) {
                unlink(dirname(__DIR__) . '/assets/img/' . $newGambarName);
            }
            article_redirect_alert('Artikel tidak ditemukan.');
        }

        $oldGambar = basename(trim((string) ($oldRow['gambar'] ?? '')));
        $aiResult  = null;

        if ($hasNewImage) {
            // Hapus gambar lama bila ada
            if ($oldGambar !== '' && file_exists(dirname(__DIR__) . '/assets/img/' . $oldGambar)) {
                unlink(dirname(__DIR__) . '/assets/img/' . $oldGambar);
            }
            $gambar   = $newGambarName;
            $aiResult = ai_moderate_image(dirname(__DIR__) . '/assets/img/' . $gambar, $aiConfig);

            if ($aiResult['ok']) {
                $gambarStatus = $aiResult['data']['decision'];
                $aiLabel      = $aiResult['data']['label'];
                $aiScore      = $aiResult['data']['score'];
                $aiNote       = $aiResult['data']['note'];
                $checkedAt    = $tanggal;
            } else {
                // Fallback: upload tetap jalan, masuk antrean review manual
                $gambarStatus = 'review_manual';
                $aiLabel      = null;
                $aiScore      = null;
                $aiNote       = 'Menunggu review manual (AI: ' . $aiResult['status'] . ').';
                $checkedAt    = null;
            }
        } else {
            // Tidak ganti gambar -> tidak panggil API AI (hemat kuota)
            $gambar    = $oldGambar;
            $aiLabel   = $oldRow['gambar_ai_label'];
            $aiScore   = $oldRow['gambar_ai_score'] !== null ? (float) $oldRow['gambar_ai_score'] : null;
            $checkedAt = $oldRow['gambar_checked_at'];

            if ($gambar === '') {
                $gambarStatus = 'tanpa_gambar';
                $aiNote       = null;
            } else {
                $allowedManual = ['terbit', 'review_manual', 'tolak'];
                $postedStatus  = strtolower(trim((string) ($_POST['gambar_status'] ?? '')));
                $gambarStatus  = in_array($postedStatus, $allowedManual, true)
                    ? $postedStatus
                    : (string) $oldRow['gambar_status'];
                $aiNote = ai_cut_text(trim((string) ($_POST['gambar_ai_note'] ?? '')), 500);
            }
        }

        $stmt = $conn->prepare(
            "UPDATE article
             SET judul = ?,
                 isi = ?,
                 gambar = ?,
                 gambar_status = ?,
                 gambar_ai_label = ?,
                 gambar_ai_score = ?,
                 gambar_ai_note = ?,
                 gambar_checked_at = ?,
                 tanggal = ?,
                 username = ?
             WHERE id = ?"
        );
        $stmt->bind_param(
            'sssssdssssi',
            $judul,
            $isi,
            $gambar,
            $gambarStatus,
            $aiLabel,
            $aiScore,
            $aiNote,
            $checkedAt,
            $tanggal,
            $username,
            $editId
        );
        $simpan = $stmt->execute();
        $stmt->close();

        if (!$simpan) {
            article_redirect_alert('Simpan perubahan gagal.');
        }

        if ($aiResult !== null) {
            ai_log(
                $conn,
                'article',
                $editId,
                'image_mod',
                (string) $aiConfig['provider'],
                $aiResult['status'],
                $aiResult['http_code'],
                $aiResult['error']
            );
            if ($aiResult['ok'] && !empty($aiResult['data']['tags'])) {
                article_save_tags($conn, $editId, $aiResult['data']['tags'], 'ai');
            }
            $msg = $aiResult['ok']
                ? "Simpan data sukses. Hasil cek AI: {$gambarStatus} ({$aiLabel}, skor " . number_format($aiScore, 2) . ")."
                : "Simpan data sukses, namun cek AI gagal ({$aiResult['status']}). Gambar masuk antrean review_manual.";
            article_redirect_alert($msg);
        }

        // Edit tanpa ganti gambar: simpan tag manual hanya jika daftarnya berubah
        $existingTags = article_get_tag_names($conn, $editId);
        $sortedManual = $manualTags;
        sort($sortedManual);
        if ($sortedManual !== $existingTags) {
            article_save_tags($conn, $editId, $manualTags, 'manual');
        }

        article_redirect_alert('Simpan perubahan sukses.');
    } else {
        // --- MODE TAMBAH ---
        $gambar       = $newGambarName;
        $aiResult     = null;
        $gambarStatus = 'tanpa_gambar';
        $aiLabel      = null;
        $aiScore      = null;
        $aiNote       = null;
        $checkedAt    = null;

        if ($gambar !== '') {
            $aiResult = ai_moderate_image(dirname(__DIR__) . '/assets/img/' . $gambar, $aiConfig);
            if ($aiResult['ok']) {
                $gambarStatus = $aiResult['data']['decision'];
                $aiLabel      = $aiResult['data']['label'];
                $aiScore      = $aiResult['data']['score'];
                $aiNote       = $aiResult['data']['note'];
                $checkedAt    = $tanggal;
            } else {
                // Fallback: upload tetap tersimpan, masuk antrean review manual
                $gambarStatus = 'review_manual';
                $aiNote       = 'Menunggu review manual (AI: ' . $aiResult['status'] . ').';
            }
        }

        $stmt = $conn->prepare(
            "INSERT INTO article (judul, isi, gambar, gambar_status, gambar_ai_label, gambar_ai_score, gambar_ai_note, gambar_checked_at, tanggal, username)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            'sssssdssss',
            $judul,
            $isi,
            $gambar,
            $gambarStatus,
            $aiLabel,
            $aiScore,
            $aiNote,
            $checkedAt,
            $tanggal,
            $username
        );
        $simpan = $stmt->execute();
        $newId  = (int) $conn->insert_id;
        $stmt->close();

        if (!$simpan) {
            article_redirect_alert('Simpan data gagal.');
        }

        if ($aiResult !== null) {
            ai_log(
                $conn,
                'article',
                $newId,
                'image_mod',
                (string) $aiConfig['provider'],
                $aiResult['status'],
                $aiResult['http_code'],
                $aiResult['error']
            );
        }

        // Prioritas tag: manual jika admin mengisi, atau hasil AI jika dikosongkan
        if (!empty($manualTags)) {
            article_save_tags($conn, $newId, $manualTags, 'manual');
        } elseif ($aiResult !== null && $aiResult['ok'] && !empty($aiResult['data']['tags'])) {
            article_save_tags($conn, $newId, $aiResult['data']['tags'], 'ai');
        }

        if ($aiResult === null) {
            article_redirect_alert('Simpan data sukses.');
        } elseif ($aiResult['ok']) {
            article_redirect_alert(
                "Simpan data sukses. Hasil cek AI: {$gambarStatus} ({$aiLabel}, skor " . number_format($aiScore, 2) . ")."
            );
        } else {
            article_redirect_alert(
                "Simpan data sukses, namun cek AI gagal ({$aiResult['status']}). Gambar masuk antrean review_manual."
            );
        }
    }
}

// ==========================================
// PROSES HAPUS
// ==========================================
if (isset($_POST['hapus'])) {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) {
        article_redirect_alert('ID artikel tidak valid.');
    }

    $sel = $conn->prepare("SELECT gambar FROM article WHERE id = ?");
    $sel->bind_param('i', $id);
    $sel->execute();
    $res = $sel->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $sel->close();

    if ($row) {
        $gambarLama = basename(trim((string) ($row['gambar'] ?? '')));
        if ($gambarLama !== '' && file_exists(dirname(__DIR__) . '/assets/img/' . $gambarLama)) {
            unlink(dirname(__DIR__) . '/assets/img/' . $gambarLama);
        }
    }

    $stmt = $conn->prepare("DELETE FROM article WHERE id = ?");
    $stmt->bind_param('i', $id);
    $hapus = $stmt->execute();
    $stmt->close();

    article_redirect_alert($hapus ? 'Hapus data sukses.' : 'Hapus data gagal.');
}
?>

<div class="container px-0">
    <div id="aiAlert"></div>

    <div class="row mb-2">
        <div class="col-md-6">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <button type="button" class="btn btn-primary rounded-4 px-3 py-2 shadow-sm fw-semibold"
                    data-bs-toggle="modal" data-bs-target="#modalTambah">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Article
                </button>
            </div>
        </div>
        <div class="col-md-6">
            <div class="input-group">
                <input type="text" id="search" class="form-control" placeholder="Cari judul, isi, status, atau tag...">
                <span class="input-group-text">
                    <i class="bi bi-search"></i>
                </span>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card border-0 bg-body-tertiary rounded-4 shadow-sm overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-primary">
                            <tr>
                                <th class="ps-4" style="width: 55px;">No</th>
                                <th style="width: 24%;">Judul &amp; Tag</th>
                                <th style="width: 29%;">Isi</th>
                                <th style="width: 24%;">Gambar &amp; Status AI</th>
                                <th class="text-center pe-4" style="width: 140px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="result">

                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Awal Modal Tambah -->
    <div class="modal fade" id="modalTambah" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="modalTambahLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-bottom">
                    <h1 class="modal-title fs-5 fw-bold text-primary" id="modalTambahLabel">Tambah Article</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="" enctype="multipart/form-data">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label for="tambahJudul" class="form-label fw-semibold">Judul</label>
                            <input type="text" id="tambahJudul" class="form-control rounded-3" name="judul"
                                placeholder="Tuliskan Judul Artikel" required>
                        </div>
                        <div class="mb-3">
                            <label for="tambahIsi" class="form-label fw-semibold">Isi</label>
                            <textarea id="tambahIsi" class="form-control rounded-3" placeholder="Tuliskan Isi Artikel"
                                name="isi" rows="4" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="tambahGambar" class="form-label fw-semibold">Gambar</label>
                            <input type="file" id="tambahGambar" class="form-control rounded-3" name="gambar"
                                accept=".jpg,.jpeg,.png,.gif">
                            <div class="form-text">
                                Maks. 2 MB (JPG/JPEG/PNG/GIF). Saat diunggah, gambar otomatis diperiksa AI; jika AI bermasalah/mati, gambar masuk antrean review manual.
                            </div>
                        </div>
                        <div class="mb-2">
                            <label for="tambahTags" class="form-label fw-semibold">Tag Manual (opsional)</label>
                            <input type="text" id="tambahTags" class="form-control rounded-3" name="tags_manual"
                                placeholder="contoh: kampus, gunung, alam">
                            <div class="form-text">
                                Pisahkan dengan koma. Kosongkan agar diisi otomatis oleh AI saat gambar berhasil diperiksa.
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Close</button>
                        <input type="submit" value="simpan" name="simpan" class="btn btn-primary rounded-3">
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Akhir Modal Tambah -->
</div>

<script>
    $(document).ready(function() {
        function escapeHtml(text) {
            return $('<div>').text(text).html();
        }

        function showAlert(type, message) {
            const safeMsg = escapeHtml(message);
            $("#aiAlert").html(
                `<div class="alert alert-${type} alert-dismissible fade show rounded-4 shadow-sm" role="alert">
                    ${safeMsg}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>`
            );
        }

        function loadData(keyword = '') {
            $.ajax({
                url: "pages/article_search.php",
                type: "POST",
                data: {
                    keyword: keyword
                },
                success: function(data) {
                    $("#result").html(data);
                },
                error: function() {
                    $("#result").html('<tr><td colspan="5" class="text-center text-danger py-4">Gagal memuat data artikel.</td></tr>');
                }
            });
        }

        loadData();

        $("#search").on("input", function() {
            loadData($(this).val());
        });

        // Tombol Cek Ulang AI per artikel (delegated karena baris tabel dimuat via AJAX)
        $(document).on("click", ".btn-cek-ai", function() {
            if (!confirm("Cek ulang AI dapat memperbarui status, catatan, dan tag saat ini. Lanjutkan?")) {
                return;
            }
            const btn = $(this);
            const id = btn.data("id");
            const originalHtml = btn.html();

            btn.prop("disabled", true)
                .html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>');

            $.ajax({
                url: "ai/recheck_article.php",
                type: "POST",
                dataType: "json",
                data: {
                    id: id
                },
                success: function(res) {
                    if (res.ok) {
                        showAlert("success", res.message);
                    } else {
                        showAlert("warning", res.message || "Cek ulang AI gagal.");
                    }
                    loadData($("#search").val());
                },
                error: function(xhr) {
                    let msg = "Terjadi kendala saat menghubungi endpoint Cek AI.";
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    showAlert("danger", msg);
                    btn.prop("disabled", false).html(originalHtml);
                }
            });
        });
    });
</script>