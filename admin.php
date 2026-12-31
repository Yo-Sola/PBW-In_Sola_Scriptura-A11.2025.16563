<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

$allowedPages = [
    'article' => ['title' => 'Article', 'file' => 'pages/article.php'],
    'gallery' => ['title' => 'Gallery', 'file' => 'pages/gallery.php'],
    'ai_logs' => ['title' => 'Log AI',  'file' => 'pages/ai_logs.php'],
];

$page = isset($_GET['page']) ? (string) $_GET['page'] : 'article';
if (!array_key_exists($page, $allowedPages)) {
    $page = 'article';
}

$activePage = $allowedPages[$page];
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>My Daily Journal | Admin - <?= htmlspecialchars($activePage['title'], ENT_QUOTES, 'UTF-8') ?></title>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link rel="icon" href="assets/img/SolaDev.png" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous" />
</head>

<body class="d-flex flex-column min-vh-100 bg-body">
    <!-- nav begin -->
    <nav class="navbar navbar-expand-lg bg-body border-bottom sticky-top shadow-sm py-3">
        <div class="container">
            <!-- Nanti di Langkah 3.5 diubah ke index.php -->
            <a class="navbar-brand fw-bold text-primary" target="_blank" href="index.php">My Daily Journal</a>
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse"
                data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false"
                aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center gap-lg-1">
                    <li class="nav-item">
                        <a class="nav-link px-3 <?= $page === 'article' ? 'active fw-semibold text-primary' : '' ?>"
                            href="admin.php?page=article">Article</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 <?= $page === 'gallery' ? 'active fw-semibold text-primary' : '' ?>"
                            href="admin.php?page=gallery">Gallery</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 <?= $page === 'ai_logs' ? 'active fw-semibold text-primary' : '' ?>"
                            href="admin.php?page=ai_logs">
                            <i class="bi bi-activity me-1"></i>Log AI
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle px-3 text-primary fw-bold" href="#" role="button"
                            data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-1"></i><?= htmlspecialchars((string) $_SESSION['username'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end rounded-3 shadow-sm">
                            <li>
                                <a class="dropdown-item text-danger" href="logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <div class="d-inline-flex align-items-center gap-2 ms-lg-3 mt-2 mt-lg-0 px-3 py-1 rounded-pill bg-body-tertiary border">
                            <i class="bi bi-sun-fill text-warning"></i>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="themeSwitch"
                                    style="cursor: pointer;">
                            </div>
                            <i class="bi bi-moon-stars-fill text-primary"></i>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <!-- nav end -->

    <!-- content begin -->
    <section id="content" class="py-5 flex-grow-1">
        <div class="container">
            <h4 class="fw-bold display-6 pb-2 mb-4 border-bottom border-primary-subtle">
                <?= htmlspecialchars($activePage['title'], ENT_QUOTES, 'UTF-8') ?>
            </h4>
            <?php
            $targetFile = __DIR__ . '/' . $activePage['file'];
            if (file_exists($targetFile)) {
                include $targetFile;
            } else {
                echo '<div class="alert alert-info rounded-4 shadow-sm">'
                    . 'Halaman <strong>' . htmlspecialchars($activePage['title'], ENT_QUOTES, 'UTF-8') . '</strong>'
                    . ' belum dibuat (lanjut ke Langkah 3.4 untuk menambahkan CRUD Gallery).'
                    . '</div>';
            }
            ?>
        </div>
    </section>
    <!-- content end -->

    <!-- footer begin -->
    <footer class="text-center py-4 bg-body-tertiary border-top mt-auto">
        <div class="d-flex justify-content-center gap-2 mb-2">
            <a target="_blank" href="https://www.instagram.com/inisola_"
                class="btn btn-outline-secondary btn-sm rounded-circle d-inline-flex align-items-center justify-content-center"
                style="width: 36px; height: 36px;">
                <i class="bi bi-instagram"></i>
            </a>
            <a target="_blank" href="https://youtube.com/@yondasola?si=qjWVfhOCp0zNh-Py"
                class="btn btn-outline-secondary btn-sm rounded-circle d-inline-flex align-items-center justify-content-center"
                style="width: 36px; height: 36px;">
                <i class="bi bi-youtube"></i>
            </a>
            <a target="_blank" href="https://wa.me/6285643423295"
                class="btn btn-outline-secondary btn-sm rounded-circle d-inline-flex align-items-center justify-content-center"
                style="width: 36px; height: 36px;">
                <i class="bi bi-whatsapp"></i>
            </a>
        </div>
        <div class="text-body-secondary small">In Sola Scriptura &copy; 2026</div>
    </footer>
    <!-- footer end -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>

    <script>
        const themeSwitch = document.getElementById('themeSwitch');
        const savedTheme = localStorage.getItem('theme');

        if (savedTheme === 'dark') {
            document.documentElement.setAttribute("data-bs-theme", "dark");
            themeSwitch.checked = true;
        } else {
            document.documentElement.setAttribute("data-bs-theme", "light");
            themeSwitch.checked = false;
        }

        themeSwitch.addEventListener('change', function() {
            if (this.checked) {
                document.documentElement.setAttribute("data-bs-theme", "dark");
                localStorage.setItem('theme', 'dark');
            } else {
                document.documentElement.setAttribute("data-bs-theme", "light");
                localStorage.setItem('theme', 'light');
            }
        });
    </script>
</body>

</html>