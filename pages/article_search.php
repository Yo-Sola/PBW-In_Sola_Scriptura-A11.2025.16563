<?php
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    exit('<tr><td colspan="5" class="text-center text-danger py-4">Akses ditolak. Silakan login terlebih dahulu.</td></tr>');
}

// include "/koneksi.php";
require_once dirname(__DIR__) . '/config/koneksi.php';

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$keyword = trim((string) ($_POST['keyword'] ?? ''));

$sql = "SELECT * FROM article
        WHERE judul LIKE ?
           OR isi LIKE ?
           OR tanggal LIKE ?
           OR username LIKE ?
           OR gambar_status LIKE ?
           OR EXISTS (
               SELECT 1
               FROM article_tags atg
               INNER JOIN tags t ON t.id = atg.tag_id
               WHERE atg.article_id = article.id
                 AND t.nama LIKE ?
           )
        ORDER BY tanggal DESC";

$stmt = $conn->prepare($sql);
$search = "%" . $keyword . "%";
$stmt->bind_param("ssssss", $search, $search, $search, $search, $search, $search);
$stmt->execute();
$hasil = $stmt->get_result();

// Ambil semua tag artikel sekaligus (1 query ringan, aman di semua sql_mode)
$tagsByArticle = [];
$tagQuery = $conn->query(
    "SELECT atg.article_id, t.nama, atg.source
     FROM article_tags atg
     INNER JOIN tags t ON t.id = atg.tag_id
     ORDER BY t.nama ASC"
);
if ($tagQuery) {
    while ($tr = $tagQuery->fetch_assoc()) {
        $tagsByArticle[(int) $tr['article_id']][] = [
            'nama'   => $tr['nama'],
            'source' => $tr['source'],
        ];
    }
}

$statusMeta = [
    'terbit'        => ['badge' => 'bg-success-subtle text-success-emphasis', 'label' => 'Terbit'],
    'review_manual' => ['badge' => 'bg-warning-subtle text-warning-emphasis', 'label' => 'Review Manual'],
    'tolak'         => ['badge' => 'bg-danger-subtle text-danger-emphasis',   'label' => 'Tolak'],
    'tanpa_gambar'  => ['badge' => 'bg-secondary-subtle text-secondary-emphasis', 'label' => 'Tanpa Gambar'],
];

if ($hasil->num_rows === 0) {
    echo '<tr><td colspan="5" class="text-center text-body-secondary py-4">Tidak ada artikel yang cocok.</td></tr>';
    exit;
}

$no = 1;
while ($row = $hasil->fetch_assoc()) {
    $id          = (int) $row['id'];
    $gambarFile  = basename(trim((string) ($row['gambar'] ?? '')));
    $hasGambar   = ($gambarFile !== '' && file_exists(dirname(__DIR__) . '/assets/img/' . $gambarFile));
    $statusKey   = (string) ($row['gambar_status'] ?? 'tanpa_gambar');
    $meta        = $statusMeta[$statusKey] ?? $statusMeta['tanpa_gambar'];
    $articleTags = $tagsByArticle[$id] ?? [];
    $tagNamesCsv = implode(', ', array_column($articleTags, 'nama'));
?>
    <tr>
        <td class="ps-4 fw-semibold"><?= $no++ ?></td>
        <td>
            <div class="fw-bold"><?= e($row["judul"]) ?></div>
            <small class="text-body-secondary d-block">pada : <?= e($row["tanggal"]) ?></small>
            <small class="text-body-secondary d-block mb-1">oleh : <?= e($row["username"]) ?></small>
            <?php if (!empty($articleTags)) : ?>
                <div class="d-flex flex-wrap gap-1 mt-1">
                    <?php foreach ($articleTags as $t) : ?>
                        <?php $isAi = ($t['source'] === 'ai'); ?>
                        <span class="badge rounded-pill <?= $isAi ? 'bg-info-subtle text-info-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                            <?= $isAi ? '<i class="bi bi-stars me-1"></i>' : '' ?><?= e($t['nama']) ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </td>
        <td class="text-body-secondary"><?= nl2br(e($row["isi"])) ?></td>
        <td>
            <?php if ($hasGambar) : ?>
                <img src="assets/img/<?= e($gambarFile) ?>"
                    class="rounded-3 border shadow-sm object-fit-cover mb-2 d-block"
                    style="width: 120px; height: 75px;" alt="Gambar Artikel">
            <?php endif; ?>
            <span class="badge rounded-pill <?= $meta['badge'] ?>"><?= e($meta['label']) ?></span>
            <?php if ($row['gambar_ai_label'] !== null && $row['gambar_ai_label'] !== '') : ?>
                <div class="small text-body-secondary mt-1">
                    <?= e($row['gambar_ai_label']) ?>
                    <?php if ($row['gambar_ai_score'] !== null) : ?>
                        &middot; <?= e(number_format((float) $row['gambar_ai_score'], 2)) ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if ($row['gambar_ai_note'] !== null && $row['gambar_ai_note'] !== '') : ?>
                <div class="small text-body-secondary fst-italic mt-1">
                    <?= e($row['gambar_ai_note']) ?>
                </div>
            <?php endif; ?>
        </td>
        <td class="text-center pe-4">
            <div class="d-inline-flex gap-1">
                <?php if ($hasGambar) : ?>
                    <button type="button" title="Cek Ulang AI"
                        class="btn btn-sm btn-info rounded-circle d-inline-flex align-items-center justify-content-center btn-cek-ai"
                        style="width: 34px; height: 34px;" data-id="<?= $id ?>">
                        <i class="bi bi-stars"></i>
                    </button>
                <?php endif; ?>
                <a href="#" title="Edit"
                    class="btn btn-sm btn-warning rounded-circle d-inline-flex align-items-center justify-content-center"
                    style="width: 34px; height: 34px;" data-bs-toggle="modal"
                    data-bs-target="#modalEdit<?= $id ?>">
                    <i class="bi bi-pencil-square"></i>
                </a>
                <a href="#" title="Delete"
                    class="btn btn-sm btn-danger rounded-circle d-inline-flex align-items-center justify-content-center"
                    style="width: 34px; height: 34px;" data-bs-toggle="modal"
                    data-bs-target="#modalHapus<?= $id ?>">
                    <i class="bi bi-trash"></i>
                </a>
            </div>

            <!-- Awal Modal Edit -->
            <div class="modal fade text-start" id="modalEdit<?= $id ?>"
                data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
                aria-labelledby="modalEditLabel<?= $id ?>" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 rounded-4 shadow">
                        <div class="modal-header border-bottom">
                            <h1 class="modal-title fs-5 fw-bold text-primary" id="modalEditLabel<?= $id ?>">
                                Edit Article
                            </h1>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Close"></button>
                        </div>
                        <form method="post" action="" enctype="multipart/form-data">
                            <div class="modal-body p-4">
                                <input type="hidden" name="id" value="<?= $id ?>">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Judul</label>
                                    <input type="text" class="form-control rounded-3" name="judul"
                                        value="<?= e($row["judul"]) ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Isi</label>
                                    <textarea class="form-control rounded-3" name="isi" rows="4" required><?= e($row["isi"]) ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Ganti Gambar</label>
                                    <input type="file" class="form-control rounded-3" name="gambar"
                                        accept=".jpg,.jpeg,.png,.gif">
                                    <div class="form-text">
                                        Mengunggah gambar baru akan menjalankan ulang cek AI (otomatis mengisi tag bila berhasil).
                                    </div>
                                </div>
                                <?php if ($hasGambar) : ?>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold d-block">Gambar Lama</label>
                                        <img src="assets/img/<?= e($gambarFile) ?>"
                                            class="rounded-3 border shadow-sm object-fit-cover"
                                            style="width: 140px; height: 90px;" alt="Gambar Lama">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Status Moderasi Gambar (Manual)</label>
                                        <select name="gambar_status" class="form-select rounded-3">
                                            <option value="terbit" <?= $statusKey === 'terbit' ? 'selected' : '' ?>>Terbit</option>
                                            <option value="review_manual" <?= $statusKey === 'review_manual' ? 'selected' : '' ?>>Review Manual</option>
                                            <option value="tolak" <?= $statusKey === 'tolak' ? 'selected' : '' ?>>Tolak</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Catatan Review / AI</label>
                                        <textarea class="form-control rounded-3" name="gambar_ai_note" rows="2"
                                            placeholder="Catatan pemeriksaan manual atau hasil AI"><?= e($row['gambar_ai_note']) ?></textarea>
                                    </div>
                                <?php endif; ?>
                                <div class="mb-2">
                                    <label class="form-label fw-semibold">Tag Artikel</label>
                                    <input type="text" class="form-control rounded-3" name="tags_manual"
                                        value="<?= e($tagNamesCsv) ?>"
                                        placeholder="contoh: kampus, gunung, alam">
                                    <div class="form-text">
                                        Pisahkan dengan koma (maks. 5 tag). Bisa dikoreksi manual kapan saja.
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer border-top">
                                <button type="button" class="btn btn-secondary rounded-3"
                                    data-bs-dismiss="modal">Close</button>
                                <input type="submit" value="simpan" name="simpan"
                                    class="btn btn-primary rounded-3">
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- Akhir Modal Edit -->

            <!-- Awal Modal Hapus -->
            <div class="modal fade text-start" id="modalHapus<?= $id ?>"
                data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
                aria-labelledby="modalHapusLabel<?= $id ?>" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 rounded-4 shadow">
                        <div class="modal-header border-bottom">
                            <h1 class="modal-title fs-5 fw-bold text-danger" id="modalHapusLabel<?= $id ?>">
                                Konfirmasi Hapus Article
                            </h1>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Close"></button>
                        </div>
                        <form method="post" action="">
                            <div class="modal-body p-4">
                                Yakin akan menghapus artikel
                                "<strong><?= e($row["judul"]) ?></strong>"?
                                <input type="hidden" name="id" value="<?= $id ?>">
                            </div>
                            <div class="modal-footer border-top">
                                <button type="button" class="btn btn-secondary rounded-3"
                                    data-bs-dismiss="modal">Batal</button>
                                <input type="submit" value="hapus" name="hapus"
                                    class="btn btn-danger rounded-3">
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- Akhir Modal Hapus -->
        </td>
    </tr>
<?php
}
$stmt->close();
?>