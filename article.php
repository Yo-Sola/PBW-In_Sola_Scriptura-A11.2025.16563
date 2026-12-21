<?php
include "upload_foto.php";
?>

<div class="container px-0">
    <div class="row mb-2">
        <div class="col-md-6">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <button type="button" class="btn btn-primary rounded-4 px-3 py-2 shadow-sm fw-semibold" data-bs-toggle="modal"
                    data-bs-target="#modalTambah">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Article
                </button>
            </div>
        </div>
        <div class="col-md-6">
            <div class="input-group">
                <input type="text" id="search" class="form-control" placeholder="Cari Artikel...">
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
                                <th class="ps-4" style="width: 60px;">No</th>
                                <th style="width: 26%;">Judul</th>
                                <th style="width: 38%;">Isi</th>
                                <th style="width: 160px;">Gambar</th>
                                <th class="text-center pe-4" style="width: 120px;">Aksi</th>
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
        aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-bottom">
                    <h1 class="modal-title fs-5 fw-bold text-primary" id="staticBackdropLabel">Tambah Article</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="" enctype="multipart/form-data">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label for="judul" class="form-label fw-semibold">Judul</label>
                            <input type="text" class="form-control rounded-3" name="judul"
                                placeholder="Tuliskan Judul Artikel" required>
                        </div>
                        <div class="mb-3">
                            <label for="isi" class="form-label fw-semibold">Isi</label>
                            <textarea class="form-control rounded-3" placeholder="Tuliskan Isi Artikel" name="isi"
                                rows="4" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="gambar" class="form-label fw-semibold">Gambar</label>
                            <input type="file" class="form-control rounded-3" name="gambar">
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
</div>
<script>
    $(document).ready(function() {
        function loadData(keyword = '') {
            $.ajax({
                url: "article_search.php",
                type: "POST",
                data: {
                    keyword: keyword
                },
                success: function(data) {
                    $("#result").html(data);
                }
            });
        }

        loadData();

        $("#search").on("input", function() {
            let keyword = $(this).val();
            loadData(keyword);
        });
    });
</script>
<?php
if (isset($_POST['simpan'])) {
    $judul = $_POST['judul'];
    $isi = $_POST['isi'];
    $tanggal = date("Y-m-d H:i:s");
    $username = $_SESSION['username'];
    $gambar = '';
    $nama_gambar = $_FILES['gambar']['name'];

    if ($nama_gambar != '') {
        $cek_upload = upload_foto($_FILES["gambar"]);

        if ($cek_upload['status']) {
            $gambar = $cek_upload['message'];
        } else {
            echo "<script>
                alert('" . $cek_upload['message'] . "');
                document.location='admin.php?page=article';
            </script>";
            die;
        }
    }

    if (isset($_POST['id'])) {
        $id = $_POST['id'];

        if ($nama_gambar == '') {
            // Tidak ganti gambar
            $gambar = $_POST['gambar_lama'];
        } else {
            // Ganti gambar, hapus file lama jika ada
            if ($_POST['gambar_lama'] != '' && file_exists("assets/img/" . $_POST['gambar_lama'])) {
                unlink("assets/img/" . $_POST['gambar_lama']);
            }
        }

        $stmt = $conn->prepare("UPDATE article 
                                SET 
                                judul = ?,
                                isi = ?,
                                gambar = ?,
                                tanggal = ?,
                                username = ?
                                WHERE id = ?");

        $stmt->bind_param("sssssi", $judul, $isi, $gambar, $tanggal, $username, $id);
        $simpan = $stmt->execute();
    } else {
        $stmt = $conn->prepare("INSERT INTO article (judul, isi, gambar, tanggal, username)
                                VALUES (?, ?, ?, ?, ?)");

        $stmt->bind_param("sssss", $judul, $isi, $gambar, $tanggal, $username);
        $simpan = $stmt->execute();
    }

    if ($simpan) {
        echo "<script>
            alert('Simpan data sukses');
            document.location='admin.php?page=article';
        </script>";
    } else {
        echo "<script>
            alert('Simpan data gagal');
            document.location='admin.php?page=article';
        </script>";
    }

    $stmt->close();
    $conn->close();
}

// Proses Hapus Data
if (isset($_POST['hapus'])) {
    $id = $_POST['id'];
    $gambar = $_POST['gambar'];

    if ($gambar != '' && file_exists("assets/img/" . $gambar)) {
        unlink("assets/img/" . $gambar);
    }

    $stmt = $conn->prepare("DELETE FROM article WHERE id = ?");
    $stmt->bind_param("i", $id);
    $hapus = $stmt->execute();

    if ($hapus) {
        echo "<script>
            alert('Hapus data sukses');
            document.location='admin.php?page=article';
        </script>";
    } else {
        echo "<script>
            alert('Hapus data gagal');
            document.location='admin.php?page=article';
        </script>";
    }

    $stmt->close();
    $conn->close();
}
?>