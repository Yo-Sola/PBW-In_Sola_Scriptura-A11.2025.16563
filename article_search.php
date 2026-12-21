<?php
include "koneksi.php";

$keyword = $_POST['keyword'];

$sql = "SELECT * FROM article 
        WHERE judul LIKE ? OR isi LIKE ? OR tanggal LIKE ? OR username LIKE ?
        ORDER BY tanggal DESC";

$stmt = $conn->prepare($sql);
$search = "%" . $keyword . "%";
$stmt->bind_param("ssss", $search, $search, $search, $search);
$stmt->execute();

$hasil = $stmt->get_result();

$no = 1;
while ($row = $hasil->fetch_assoc()) {
?>
    <tr>
        <td class="ps-4 fw-semibold"><?= $no++ ?></td>
        <td>
            <div class="fw-bold"><?= htmlspecialchars($row["judul"]) ?></div>
            <small class="text-body-secondary d-block">pada : <?= $row["tanggal"] ?></small>
            <small class="text-body-secondary">oleh : <?= htmlspecialchars($row["username"]) ?></small>
        </td>
        <td class="text-body-secondary"><?= nl2br(htmlspecialchars($row["isi"])) ?></td>
        <td>
            <?php
            if ($row["gambar"] != '') {
                if (file_exists('assets/img/' . $row["gambar"])) {
            ?>
                    <img src="assets/img/<?= htmlspecialchars($row["gambar"]) ?>"
                        class="rounded-3 border shadow-sm object-fit-cover"
                        style="width: 120px; height: 75px;" alt="Gambar Artikel">
            <?php
                }
            }
            ?>
        </td>
        <td class="text-center pe-4">
            <div class="d-inline-flex gap-1">
                <a href="#" title="edit"
                    class="btn btn-sm btn-warning rounded-circle d-inline-flex align-items-center justify-content-center"
                    style="width: 34px; height: 34px;" data-bs-toggle="modal"
                    data-bs-target="#modalEdit<?= $row["id"] ?>">
                    <i class="bi bi-pencil-square"></i>
                </a>
                <a href="#" title="delete"
                    class="btn btn-sm btn-danger rounded-circle d-inline-flex align-items-center justify-content-center"
                    style="width: 34px; height: 34px;" data-bs-toggle="modal"
                    data-bs-target="#modalHapus<?= $row["id"] ?>">
                    <i class="bi bi-trash"></i>
                </a>
            </div>

            <!-- Awal Modal Edit -->
            <div class="modal fade text-start" id="modalEdit<?= $row["id"] ?>"
                data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
                aria-labelledby="staticBackdropLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 rounded-4 shadow">
                        <div class="modal-header border-bottom">
                            <h1 class="modal-title fs-5 fw-bold text-primary" id="staticBackdropLabel">
                                Edit Article
                            </h1>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Close"></button>
                        </div>
                        <form method="post" action="" enctype="multipart/form-data">
                            <div class="modal-body p-4">
                                <div class="mb-3">
                                    <label for="judul" class="form-label fw-semibold">Judul</label>
                                    <input type="hidden" name="id" value="<?= $row["id"] ?>">
                                    <input type="text" class="form-control rounded-3" name="judul"
                                        placeholder="Tuliskan Judul Artikel"
                                        value="<?= htmlspecialchars($row["judul"]) ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="isi" class="form-label fw-semibold">Isi</label>
                                    <textarea class="form-control rounded-3" placeholder="Tuliskan Isi Artikel"
                                        name="isi" rows="4" required><?= htmlspecialchars($row["isi"]) ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="gambar" class="form-label fw-semibold">Ganti Gambar</label>
                                    <input type="file" class="form-control rounded-3" name="gambar">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fw-semibold d-block">Gambar Lama</label>
                                    <?php
                                    if ($row["gambar"] != '') {
                                        if (file_exists('assets/img/' . $row["gambar"])) {
                                    ?>
                                            <img src="assets/img/<?= htmlspecialchars($row["gambar"]) ?>"
                                                class="rounded-3 border shadow-sm object-fit-cover"
                                                style="width: 140px; height: 90px;" alt="Gambar Lama">
                                    <?php
                                        }
                                    }
                                    ?>
                                    <input type="hidden" name="gambar_lama" value="<?= htmlspecialchars($row["gambar"]) ?>">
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
            <div class="modal fade text-start" id="modalHapus<?= $row["id"] ?>"
                data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
                aria-labelledby="staticBackdropLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 rounded-4 shadow">
                        <div class="modal-header border-bottom">
                            <h1 class="modal-title fs-5 fw-bold text-danger" id="staticBackdropLabel">
                                Konfirmasi Hapus Article
                            </h1>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Close"></button>
                        </div>
                        <form method="post" action="" enctype="multipart/form-data">
                            <div class="modal-body p-4">
                                <div class="mb-2">
                                    Yakin akan menghapus artikel
                                    "<strong><?= htmlspecialchars($row["judul"]) ?></strong>"?
                                    <input type="hidden" name="id" value="<?= $row["id"] ?>">
                                    <input type="hidden" name="gambar" value="<?= htmlspecialchars($row["gambar"]) ?>">
                                </div>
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
?>