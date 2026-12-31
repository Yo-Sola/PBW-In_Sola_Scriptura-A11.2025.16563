<?php
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    exit('<tr><td colspan="5" class="text-center text-danger py-4">Akses ditolak. Silakan login terlebih dahulu.</td></tr>');
}

// require_once __DIR__ . '/koneksi.php';
require_once dirname(__DIR__) . '/config/koneksi.php';

function gallery_e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$keyword      = trim((string) ($_POST['keyword'] ?? ''));
$statusFilter = trim((string) ($_POST['status'] ?? ''));
$allowedFilter = ['terbit', 'review_manual', 'tolak'];

$sql = "SELECT id, judul, gambar, tanggal, username, status, ai_label, ai_score, ai_note, ai_tags, ai_checked_at
        FROM gallery
        WHERE (
            COALESCE(judul, '') LIKE ?
            OR COALESCE(username, '') LIKE ?
            OR status LIKE ?
            OR COALESCE(ai_label, '') LIKE ?
            OR COALESCE(ai_tags, '') LIKE ?
            OR tanggal LIKE ?
        )";

$search = '%' . $keyword . '%';
$types  = 'ssssss';
$params = [$search, $search, $search, $search, $search, $search];

if (in_array($statusFilter, $allowedFilter, true)) {
    $sql     .= ' AND status = ?';
    $types   .= 's';
    $params[] = $statusFilter;
}

$sql .= ' ORDER BY tanggal DESC, id DESC';

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$hasil = $stmt->get_result();

$statusMeta = [
    'terbit'        => ['badge' => 'bg-success-subtle text-success-emphasis', 'label' => 'Terbit'],
    'review_manual' => ['badge' => 'bg-warning-subtle text-warning-emphasis', 'label' => 'Review Manual'],
    'tolak'         => ['badge' => 'bg-danger-subtle text-danger-emphasis',   'label' => 'Tolak'],
];

if (!$hasil || $hasil->num_rows === 0) {
    echo '<tr><td colspan="5" class="text-center text-body-secondary py-4">Belum ada foto galeri yang cocok.</td></tr>';
    $stmt->close();
    exit;
}

$no = 1;
while ($row = $hasil->fetch_assoc()) {
    $id         = (int) $row['id'];
    $gambarFile = basename(trim((string) ($row['gambar'] ?? '')));
    $hasGambar  = ($gambarFile !== '' && file_exists(dirname(__DIR__) . '/assets/img/' . $gambarFile));
    $statusKey  = (string) ($row['status'] ?? 'review_manual');
    $meta       = $statusMeta[$statusKey] ?? $statusMeta['review_manual'];

    $judulTampil = trim((string) ($row['judul'] ?? ''));
    $tagsRaw     = trim((string) ($row['ai_tags'] ?? ''));
    $tagList     = [];
    if ($tagsRaw !== '') {
        foreach (explode(',', $tagsRaw) as $t) {
            $t = trim($t);
            if ($t !== '') {
                $tagList[] = $t;
            }
        }
    }
?>
    <tr>
        <td class="ps-4 fw-semibold"><?= $no++ ?></td>
        <td>
            <?php if ($hasGambar) : ?>
                <img src="assets/img/<?= gallery_e($gambarFile) ?>"
                    class="rounded-3 border shadow-sm object-fit-cover"
                    style="width: 140px; height: 85px;" alt="<?= gallery_e($judulTampil !== '' ? $judulTampil : 'Foto Galeri') ?>">
            <?php else : ?>
                <div class="alert alert-warning py-1 px-2 small mb-0">
                    File tidak ditemukan:<br><?= gallery_e($gambarFile) ?>
                </div>
            <?php endif; ?>
        </td>
        <td>
            <div class="fw-bold">
                <?= $judulTampil !== '' ? gallery_e($judulTampil) : '<span class="text-body-secondary fst-italic">(Tanpa judul)</span>' ?>
            </div>
            <small class="text-body-secondary d-block">pada : <?= gallery_e($row['tanggal']) ?></small>
            <small class="text-body-secondary d-block mb-1">oleh : <?= gallery_e($row['username']) ?></small>
            <?php if (!empty($tagList)) : ?>
                <div class="d-flex flex-wrap gap-1 mt-1">
                    <?php foreach ($tagList as $t) : ?>
                        <span class="badge rounded-pill bg-info-subtle text-info-emphasis"><?= gallery_e($t) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </td>
        <td>
            <span class="badge rounded-pill <?= $meta['badge'] ?>"><?= gallery_e($meta['label']) ?></span>
            <?php if ($row['ai_label'] !== null && $row['ai_label'] !== '') : ?>
                <div class="small text-body-secondary mt-1">
                    <?= gallery_e($row['ai_label']) ?>
                    <?php if ($row['ai_score'] !== null) : ?>
                        &middot; <?= gallery_e(number_format((float) $row['ai_score'], 2)) ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if ($row['ai_note'] !== null && $row['ai_note'] !== '') : ?>
                <div class="small text-body-secondary fst-italic mt-1">
                    <?= gallery_e($row['ai_note']) ?>
                </div>
            <?php endif; ?>
            <?php if ($row['ai_checked_at'] !== null && $row['ai_checked_at'] !== '') : ?>
                <div class="small text-body-tertiary mt-1">
                    Dicek: <?= gallery_e($row['ai_checked_at']) ?>
                </div>
            <?php endif; ?>
        </td>
        <td class="text-center pe-4">
            <div class="d-inline-flex gap-1">
                <?php if ($hasGambar) : ?>
                    <button type="button" title="Cek Ulang AI"
                        class="btn btn-sm btn-info rounded-circle d-inline-flex align-items-center justify-content-center btn-cek-ai-gallery"
                        style="width: 34px; height: 34px;" data-id="<?= $id ?>">
                        <i class="bi bi-stars"></i>
                    </button>
                <?php endif; ?>
                <a href="#" title="Edit / Review Manual"
                    class="btn btn-sm btn-warning rounded-circle d-inline-flex align-items-center justify-content-center"
                    style="width: 34px; height: 34px;" data-bs-toggle="modal"
                    data-bs-target="#modalEditGallery<?= $id ?>">
                    <i class="bi bi-pencil-square"></i>
                </a>
                <a href="#" title="Hapus"
                    class="btn btn-sm btn-danger rounded-circle d-inline-flex align-items-center justify-content-center"
                    style="width: 34px; height: 34px;" data-bs-toggle="modal"
                    data-bs-target="#modalHapusGallery<?= $id ?>">
                    <i class="bi bi-trash"></i>
                </a>
            </div>

            <!-- Awal Modal Edit Gallery -->
            <div class="modal fade text-start" id="modalEditGallery<?= $id ?>"
                data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
                aria-labelledby="modalEditGalleryLabel<?= $id ?>" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 rounded-4 shadow">
                        <div class="modal-header border-bottom">
                            <h1 class="modal-title fs-5 fw-bold text-primary" id="modalEditGalleryLabel<?= $id ?>">
                                Edit / Review Foto Galeri
                            </h1>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="post" action="" enctype="multipart/form-data">
                            <div class="modal-body p-4">
                                <input type="hidden" name="id" value="<?= $id ?>">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Judul Foto</label>
                                    <input type="text" class="form-control rounded-3" name="judul"
                                        maxlength="150" value="<?= gallery_e($row['judul']) ?>"
                                        placeholder="Contoh: Pemandangan Gunung">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold d-block">Foto Saat Ini</label>
                                    <?php if ($hasGambar) : ?>
                                        <img src="assets/img/<?= gallery_e($gambarFile) ?>"
                                            class="rounded-3 border shadow-sm object-fit-cover"
                                            style="width: 160px; height: 95px;" alt="Foto Lama">
                                    <?php else : ?>
                                        <div class="alert alert-warning py-2 small mb-0">
                                            File <strong><?= gallery_e($gambarFile) ?></strong> tidak ditemukan di <code>assets/img/</code>.
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Ganti Gambar (opsional)</label>
                                    <input type="file" class="form-control rounded-3" name="gambar"
                                        accept=".jpg,.jpeg,.png,.gif">
                                    <div class="form-text">
                                        Kosongkan jika hanya ingin mengubah judul, status, catatan, atau tag (hemat kuota AI).
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Status Moderasi (Manual)</label>
                                    <select name="status" class="form-select rounded-3">
                                        <option value="terbit" <?= $statusKey === 'terbit' ? 'selected' : '' ?>>Terbit</option>
                                        <option value="review_manual" <?= $statusKey === 'review_manual' ? 'selected' : '' ?>>Review Manual</option>
                                        <option value="tolak" <?= $statusKey === 'tolak' ? 'selected' : '' ?>>Tolak</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Catatan Review / AI</label>
                                    <textarea class="form-control rounded-3" name="ai_note" rows="2"
                                        placeholder="Catatan pemeriksaan manual atau hasil AI"><?= gallery_e($row['ai_note']) ?></textarea>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fw-semibold">Tag Foto</label>
                                    <input type="text" class="form-control rounded-3" name="ai_tags"
                                        value="<?= gallery_e($row['ai_tags']) ?>"
                                        placeholder="contoh: alam, kampus, musik">
                                    <div class="form-text">
                                        Pisahkan dengan koma (maks. 5 tag). Bisa dikoreksi manual kapan saja.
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
            <!-- Akhir Modal Edit Gallery -->

            <!-- Awal Modal Hapus Gallery -->
            <div class="modal fade text-start" id="modalHapusGallery<?= $id ?>"
                data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
                aria-labelledby="modalHapusGalleryLabel<?= $id ?>" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 rounded-4 shadow">
                        <div class="modal-header border-bottom">
                            <h1 class="modal-title fs-5 fw-bold text-danger" id="modalHapusGalleryLabel<?= $id ?>">
                                Konfirmasi Hapus Foto
                            </h1>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="post" action="">
                            <div class="modal-body p-4">
                                Yakin akan menghapus foto
                                "<strong><?= gallery_e($judulTampil !== '' ? $judulTampil : $gambarFile) ?></strong>"?
                                <input type="hidden" name="id" value="<?= $id ?>">
                            </div>
                            <div class="modal-footer border-top">
                                <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Batal</button>
                                <input type="submit" value="hapus" name="hapus" class="btn btn-danger rounded-3">
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- Akhir Modal Hapus Gallery -->
        </td>
    </tr>
<?php
}
$stmt->close();
?>