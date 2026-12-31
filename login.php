<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

if (isset($_SESSION['username'])) {
    header('Location: admin.php');
    exit;
}

$error   = '';
$oldUser = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userInput = trim((string) ($_POST['user'] ?? ''));
    $passInput = (string) ($_POST['pass'] ?? '');
    $oldUser   = $userInput;

    if ($userInput === '' || $passInput === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $conn->prepare('SELECT username, password FROM user WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $userInput);
        $stmt->execute();
        $hasil = $stmt->get_result();
        $row   = $hasil ? $hasil->fetch_assoc() : null;
        $stmt->close();

        if ($row && password_verify($passInput, (string) $row['password'])) {
            session_regenerate_id(true);
            $_SESSION['username'] = (string) $row['username'];
            header('Location: admin.php');
            exit;
        }

        $error = 'Username atau password salah.';
    }
}
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Login | My Daily Journal</title>
    <link rel="icon" href="assets/img/SolaDev.png" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous" />
    <style>
        html {
            scroll-behavior: smooth;
        }
    </style>
</head>

<body class="bg-primary-subtle min-vh-100 d-flex align-items-center py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-11 col-sm-8 col-md-6 col-lg-5 col-xl-4">
                <div class="card border-0 bg-body shadow rounded-4">
                    <div class="card-body p-4 p-sm-5">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <!-- Nanti di Langkah 3.5 diubah ke index.php -->
                            <a href="index.php" class="text-decoration-none text-body-secondary small">
                                <i class="bi bi-arrow-left me-1"></i>Beranda
                            </a>
                        </div>

                        <div class="text-center mb-4">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary mb-3"
                                style="width: 72px; height: 72px;">
                                <i class="bi bi-person-circle fs-1"></i>
                            </div>
                            <h4 class="fw-bold text-primary mb-1">My Daily Journal</h4>
                            <p class="text-body-secondary small mb-0">Silakan masuk untuk melanjutkan</p>
                        </div>

                        <hr class="mb-4 opacity-25" />

                        <?php if ($error !== '') : ?>
                            <div class="alert alert-danger py-2 px-3 rounded-3 small mb-3" role="alert">
                                <i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php endif; ?>

                        <form id="loginForm" action="" method="post" novalidate>
                            <div class="input-group my-3">
                                <span class="input-group-text bg-body-tertiary border-end-0 rounded-start-4 text-body-secondary">
                                    <i class="bi bi-person"></i>
                                </span>
                                <input type="text" name="user" id="user"
                                    class="form-control bg-body-tertiary border-start-0 rounded-end-4 py-2"
                                    placeholder="Username"
                                    value="<?= htmlspecialchars($oldUser, ENT_QUOTES, 'UTF-8') ?>"
                                    autocomplete="username" required />
                            </div>

                            <div class="input-group my-3">
                                <span class="input-group-text bg-body-tertiary border-end-0 rounded-start-4 text-body-secondary">
                                    <i class="bi bi-lock"></i>
                                </span>
                                <input type="password" name="pass" id="pass"
                                    class="form-control bg-body-tertiary border-start-0 rounded-end-4 py-2"
                                    placeholder="Password"
                                    autocomplete="current-password" required />
                            </div>

                            <div class="text-center mt-4 mb-2 d-grid">
                                <button type="submit"
                                    class="btn btn-primary rounded-4 py-2 fw-semibold shadow-sm">
                                    <i class="bi bi-box-arrow-in-right me-1"></i> Login
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById("loginForm").addEventListener("submit", function(event) {
            const user = document.getElementById("user").value.trim();
            const pass = document.getElementById("pass").value;

            if (user === "") {
                alert("Username tidak boleh kosong!");
                event.preventDefault();
                return;
            }
            if (pass === "") {
                alert("Password tidak boleh kosong!");
                event.preventDefault();
                return;
            }
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
</body>

</html>