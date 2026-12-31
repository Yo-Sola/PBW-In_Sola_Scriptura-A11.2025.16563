<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['username'])) {
    header('Location: ../login.php');
    exit;
}
if (!isset($conn)) {
    // require_once __DIR__ . 'config/koneksi.php';
    require_once dirname(__DIR__) . '/config/koneksi.php';
}

include_once dirname(__DIR__) . '/helpers/upload_foto.php';
require_once dirname(__DIR__) . '/ai/ai_helper.php';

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
 * Normalisasi input tag dipisah koma menjadi string CSV bersih (atau null bila kosong).
 */
function gallery_normalize_tags_csv($raw): ?string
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
    $clean = array_slice(array_values(array_unique($clean)), 0, 5);
    return !empty($clean) ? implode(', ', $clean) : null;
}

function gallery_redirect_alert(string $message): void
{
    $safeMsg = json_encode($message, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT);
    echo "<script>alert({$safeMsg}); document.location='admin.php?page=gallery';</script>";
    exit;
}

// ==========================================
// PROSES SIMPAN (TAMBAH / EDIT)
// ==========================================
if (isset($_POST['simpan'])) {
    $judulRaw = ai_cut_text(trim((string) ($_POST['judul'] ?? '')), 150);
    $judulDb  = ($judulRaw !== '') ? $judulRaw : null;
    $tanggal  = date('Y-m-d H:i:s');
    $username = (string) $_SESSION['username'];
    $manualTagsCsv = gallery_normalize_tags_csv($_POST['ai_tags'] ?? '');

    $hasNewImage = isset($_FILES['gambar'])
        && ($_FILES['gambar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        && trim((string) ($_FILES['gambar']['name'] ?? '')) !== '';

    $editId = isset($_POST['id']) ? (int) $_POST['id'] : 0;

    if ($editId <= 0 && !$hasNewImage) {
        gallery_redirect_alert('Gambar wajib dipilih untuk menambahkan foto ke galeri.');
    }

    $newGambarName = '';
    if ($hasNewImage) {
        if (($_FILES['gambar']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            gallery_redirect_alert('Upload gagal (kode error PHP: ' . (int) $_FILES['gambar']['error'] . ').');
        }
        $cekUpload = upload_foto($_FILES['gambar']);
        if (!$cekUpload['status']) {
            gallery_redirect_alert((string) $cekUpload['message']);
        }
        $newGambarName = basename((string) $cekUpload['message']);
    }

    if ($editId > 0) {
        // --- MODE EDIT ---
        $selOld = $conn->prepare(
            'SELECT gambar, status, ai_label, ai_score, ai_note, ai_tags, ai_checked_at
             FROM gallery WHERE id = ?'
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
            gallery_redirect_alert('Foto galeri tidak ditemukan.');
        }

        $oldGambar = basename(trim((string) ($oldRow['gambar'] ?? '')));
        $aiResult  = null;

        if ($hasNewImage) {
            $gambar   = $newGambarName;
            $aiResult = ai_moderate_image(dirname(__DIR__) . '/assets/img/' . $gambar, $aiConfig);

            if ($aiResult['ok']) {
                $status    = $aiResult['data']['decision'];
                $aiLabel   = $aiResult['data']['label'];
                $aiScore   = $aiResult['data']['score'];
                $aiNote    = $aiResult['data']['note'];
                $aiTagsDb  = !empty($aiResult['data']['tags']) ? implode(', ', $aiResult['data']['tags']) : null;
                $checkedAt = $tanggal;
            } else {
                // Fallback: gambar tetap tersimpan, masuk antrean review manual
                $status    = 'review_manual';
                $aiLabel   = null;
                $aiScore   = null;
                $aiNote    = 'Menunggu review manual (AI: ' . $aiResult['status'] . ').';
                $aiTagsDb  = $manualTagsCsv;
                $checkedAt = null;
            }
        } else {
            // Tidak ganti gambar -> hemat kuota AI, pakai nilai edit manual
            $gambar    = $oldGambar;
            $aiLabel   = $oldRow['ai_label'];
            $aiScore   = $oldRow['ai_score'] !== null ? (float) $oldRow['ai_score'] : null;
            $checkedAt = $oldRow['ai_checked_at'];

            $allowedManual = ['terbit', 'review_manual', 'tolak'];
            $postedStatus  = strtolower(trim((string) ($_POST['status'] ?? '')));
            $status        = in_array($postedStatus, $allowedManual, true)
                ? $postedStatus
                : (string) $oldRow['status'];

            $aiNoteRaw = ai_cut_text(trim((string) ($_POST['ai_note'] ?? '')), 500);
            $aiNote    = ($aiNoteRaw !== '') ? $aiNoteRaw : null;
            $aiTagsDb  = $manualTagsCsv;
        }

        $stmt = $conn->prepare(
            'UPDATE gallery
             SET judul = ?,
                 gambar = ?,
                 status = ?,
                 ai_label = ?,
                 ai_score = ?,
                 ai_note = ?,
                 ai_tags = ?,
                 ai_checked_at = ?,
                 tanggal = ?,
                 username = ?
             WHERE id = ?'
        );
        $stmt->bind_param(
            'ssssdsssssi',
            $judulDb,
            $gambar,
            $status,
            $aiLabel,
            $aiScore,
            $aiNote,
            $aiTagsDb,
            $checkedAt,
            $tanggal,
            $username,
            $editId
        );
        $simpan = $stmt->execute();
        $stmt->close();

        if (!$simpan) {
            if ($newGambarName !== '' && file_exists(dirname(__DIR__) . '/assets/img/' . $newGambarName)) {
                unlink(dirname(__DIR__) . '/assets/img/' . $newGambarName);
            }
            gallery_redirect_alert('Simpan perubahan galeri gagal.');
        }

        // Hapus file lama hanya setelah UPDATE database berhasil
        if ($hasNewImage && $oldGambar !== '' && $oldGambar !== $newGambarName && file_exists(dirname(__DIR__) . '/assets/img/' . $oldGambar)) {
            unlink(dirname(__DIR__) . '/assets/img/' . $oldGambar);
        }

        if ($aiResult !== null) {
            ai_log(
                $conn,
                'gallery',
                $editId,
                'image_mod',
                (string) $aiConfig['provider'],
                $aiResult['status'],
                $aiResult['http_code'],
                $aiResult['error']
            );
            $msg = $aiResult['ok']
                ? "Simpan perubahan sukses. Hasil cek AI: {$status} ({$aiLabel}, skor " . number_format((float) $aiScore, 2) . ').'
                : "Simpan perubahan sukses, namun cek AI gagal ({$aiResult['status']}). Foto masuk antrean review_manual.";
            gallery_redirect_alert($msg);
        }

        gallery_redirect_alert('Simpan perubahan galeri sukses.');
    } else {
        // --- MODE TAMBAH ---
        $gambar   = $newGambarName;
        $aiResult = ai_moderate_image(dirname(__DIR__) . '/assets/img/' . $gambar, $aiConfig);

        if ($aiResult['ok']) {
            $status    = $aiResult['data']['decision'];
            $aiLabel   = $aiResult['data']['label'];
            $aiScore   = $aiResult['data']['score'];
            $aiNote    = $aiResult['data']['note'];
            $aiTagsDb  = ($manualTagsCsv !== null)
                ? $manualTagsCsv
                : (!empty($aiResult['data']['tags']) ? implode(', ', $aiResult['data']['tags']) : null);
            $checkedAt = $tanggal;
        } else {
            // Fallback: upload tetap tersimpan, masuk antrean review manual
            $status    = 'review_manual';
            $aiLabel   = null;
            $aiScore   = null;
            $aiNote    = 'Menunggu review manual (AI: ' . $aiResult['status'] . ').';
            $aiTagsDb  = $manualTagsCsv;
            $checkedAt = null;
        }

        $stmt = $conn->prepare(
            'INSERT INTO gallery (judul, gambar, tanggal, username, status, ai_label, ai_score, ai_note, ai_tags, ai_checked_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param(
            'ssssssdsss',
            $judulDb,
            $gambar,
            $tanggal,
            $username,
            $status,
            $aiLabel,
            $aiScore,
            $aiNote,
            $aiTagsDb,
            $checkedAt
        );
        $simpan = $stmt->execute();
        $newId  = (int) $conn->insert_id;
        $stmt->close();

        if (!$simpan) {
            if (file_exists(dirname(__DIR__) . '/assets/img/' . $gambar)) {
                unlink(dirname(__DIR__) . '/assets/img/' . $gambar);
            }
            gallery_redirect_alert('Simpan foto galeri gagal.');
        }

        ai_log(
            $conn,
            'gallery',
            $newId,
            'image_mod',
            (string) $aiConfig['provider'],
            $aiResult['status'],
            $aiResult['http_code'],
            $aiResult['error']
        );

        $msg = $aiResult['ok']
            ? "Simpan foto sukses. Hasil cek AI: {$status} ({$aiLabel}, skor " . number_format((float) $aiScore, 2) . ').'
            : "Simpan foto sukses, namun cek AI gagal ({$aiResult['status']}). Foto masuk antrean review_manual.";
        gallery_redirect_alert($msg);
    }
}

// ==========================================
// PROSES HAPUS
// ==========================================
if (isset($_POST['hapus'])) {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) {
        gallery_redirect_alert('ID foto galeri tidak valid.');
    }

    $sel = $conn->prepare('SELECT gambar FROM gallery WHERE id = ?');
    $sel->bind_param('i', $id);
    $sel->execute();
    $res = $sel->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $sel->close();

    $stmt = $conn->prepare('DELETE FROM gallery WHERE id = ?');
    $stmt->bind_param('i', $id);
    $hapus = $stmt->execute();
    $stmt->close();

    if ($hapus && $row) {
        $gambarLama = basename(trim((string) ($row['gambar'] ?? '')));
        if ($gambarLama !== '' && file_exists(dirname(__DIR__) . '/assets/img/' . $gambarLama)) {
            unlink(dirname(__DIR__) . '/assets/img/' . $gambarLama);
        }
    }

    gallery_redirect_alert($hapus ? 'Hapus foto galeri sukses.' : 'Hapus foto galeri gagal.');
}
?>

<div class="container px-0">
    <div id="galleryAlert"></div>

    <div class="row g-2 align-items-center mb-3">
        <div class="col-md-5">
            <button type="button" class="btn btn-primary rounded-4 px-3 py-2 shadow-sm fw-semibold"
                data-bs-toggle="modal" data-bs-target="#modalTambahGallery">
                <i class="bi bi-plus-lg me-1"></i> Tambah Foto
            </button>
        </div>
        <div class="col-md-7">
            <div class="input-group">
                <input type="text" id="gallerySearch" class="form-control"
                    placeholder="Cari judul, label AI, status, atau tag...">
                <span class="input-group-text">
                    <i class="bi bi-search"></i>
                </span>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill active btn-filter-status" data-status="">
            Semua
        </button>
        <button type="button" class="btn btn-sm btn-outline-success rounded-pill btn-filter-status" data-status="terbit">
            Terbit
        </button>
        <button type="button" class="btn btn-sm btn-outline-warning rounded-pill btn-filter-status" data-status="review_manual">
            Review Manual
        </button>
        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill btn-filter-status" data-status="tolak">
            Tolak
        </button>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card border-0 bg-body-tertiary rounded-4 shadow-sm overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-primary">
                            <tr>
                                <th class="ps-4" style="width: 55px;">No</th>
                                <th style="width: 170px;">Foto</th>
                                <th style="width: 28%;">Judul &amp; Tag</th>
                                <th>Status &amp; Hasil AI</th>
                                <th class="text-center pe-4" style="width: 140px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="galleryResult">

                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Awal Modal Tambah Gallery -->
    <div class="modal fade" id="modalTambahGallery" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="modalTambahGalleryLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-bottom">
                    <h1 class="modal-title fs-5 fw-bold text-primary" id="modalTambahGalleryLabel">Tambah Foto Galeri</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="" enctype="multipart/form-data">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label for="galleryJudul" class="form-label fw-semibold">Judul Foto</label>
                            <input type="text" id="galleryJudul" class="form-control rounded-3" name="judul"
                                maxlength="150" placeholder="Contoh: Pemandangan Gunung">
                        </div>
                        <div class="mb-3">
                            <label for="galleryGambar" class="form-label fw-semibold">File Gambar</label>
                            <input type="file" id="galleryGambar" class="form-control rounded-3" name="gambar"
                                accept=".jpg,.jpeg,.png,.gif" required>
                            <div class="form-text">
                                Maks. 2 MB (JPG/JPEG/PNG/GIF). Saat diunggah, foto otomatis diperiksa AI; jika AI gagal/mati, foto masuk antrean review manual.
                            </div>
                        </div>
                        <div class="mb-2">
                            <label for="galleryTags" class="form-label fw-semibold">Tag Manual (opsional)</label>
                            <input type="text" id="galleryTags" class="form-control rounded-3" name="ai_tags"
                                placeholder="contoh: alam, kampus, musik">
                            <div class="form-text">
                                Pisahkan dengan koma. Kosongkan agar diisi otomatis oleh AI saat pemeriksaan berhasil.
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
    <!-- Akhir Modal Tambah Gallery -->
</div>

<script>
    $(document).ready(function() {
        let currentStatus = '';

        function escapeHtml(text) {
            return $('<div>').text(text).html();
        }

        function showAlert(type, message) {
            const safeMsg = escapeHtml(message);
            $("#galleryAlert").html(
                `<div class="alert alert-${type} alert-dismissible fade show rounded-4 shadow-sm" role="alert">
                    ${safeMsg}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>`
            );
        }

        function loadData(keyword = '', status = '') {
            $.ajax({
                url: "pages/gallery_search.php",
                type: "POST",
                data: {
                    keyword: keyword,
                    status: status
                },
                success: function(data) {
                    $("#galleryResult").html(data);
                },
                error: function() {
                    $("#galleryResult").html('<tr><td colspan="5" class="text-center text-danger py-4">Gagal memuat data galeri.</td></tr>');
                }
            });
        }

        loadData();

        $("#gallerySearch").on("input", function() {
            loadData($(this).val(), currentStatus);
        });

        $(".btn-filter-status").on("click", function() {
            $(".btn-filter-status").removeClass("active");
            $(this).addClass("active");
            currentStatus = $(this).data("status");
            loadData($("#gallerySearch").val(), currentStatus);
        });

        $(document).on("click", ".btn-cek-ai-gallery", function() {
            if (!confirm("Cek ulang AI dapat memperbarui status, catatan, dan tag saat ini. Lanjutkan?")) {
                return;
            }
            const btn = $(this);
            const id = btn.data("id");
            const originalHtml = btn.html();

            btn.prop("disabled", true)
                .html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>');

            $.ajax({
                url: "ai/recheck_gallery.php",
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
                    loadData($("#gallerySearch").val(), currentStatus);
                },
                error: function(xhr) {
                    let msg = "Terjadi kendala saat menghubungi endpoint Cek AI galeri.";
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