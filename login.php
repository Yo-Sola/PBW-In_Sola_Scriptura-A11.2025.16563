<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Login | My Daily Jurnal</title>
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
                            <a href="index.html" class="text-decoration-none text-body-secondary small">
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

                        <form action="" method="post">
                            <div class="input-group my-3">
                                <span class="input-group-text bg-body-tertiary border-end-0 rounded-start-4 text-body-secondary">
                                    <i class="bi bi-person"></i>
                                </span>
                                <input type="text" name="user" id="user"
                                    class="form-control bg-body-tertiary border-start-0 rounded-end-4 py-2"
                                    placeholder="Username" />
                            </div>

                            <div class="input-group my-3">
                                <span class="input-group-text bg-body-tertiary border-end-0 rounded-start-4 text-body-secondary">
                                    <i class="bi bi-lock"></i>
                                </span>
                                <input type="password" name="pass" id="pass"
                                    class="form-control bg-body-tertiary border-start-0 rounded-end-4 py-2"
                                    placeholder="Password" />
                            </div>

                            <div class="text-center mt-4 mb-2 d-grid">
                                <button id="loginForm" type="submit"
                                    class="btn btn-primary rounded-4 py-2 fw-semibold shadow-sm">
                                    <i class="bi bi-box-arrow-in-right me-1"></i> Login
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="mt-3 text-center small">
                    <?php
                    $username = "admin";
                    $password = "admin123";
                    //check apakah ada request dengan method POST yang dilakukan
                    if ($_SERVER["REQUEST_METHOD"] == "POST") {

                        // ambil nilai input 
                        $userInput = $_POST['user'];
                        $passInput = $_POST['pass'];

                        // Cek username kosong
                        if ($userInput == "") {
                            echo "Username tidak boleh kosong!";
                            exit; // hentikan proses
                        }

                        // Cek password kosong
                        if ($passInput == "") {
                            echo "Password tidak boleh kosong!";
                            exit; // hentikan proses
                        }

                        //jika lolos semua validasi 
                        //tampilkan isi dari variable array POST menggunakan perulangan
                        foreach($_POST as $key => $val){
                            echo $key . " : " . $val . "<br>";
                        }

                        //jika lolos semua validasi 
                        //check apakah username dan password yang di POST sama dengan data dummy
                        if ($userInput == $username AND $passInput == $password) {
                            // echo "Username dan Password Benar";
                            $newUrl = "index.html";
                            echo "<script>window.location.href = '$newUrl';</script>";
                            exit();
                        } else {
                            echo "Username dan Password Salah";
                        }
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById("loginForm").addEventListener("click", function(event) {
            const user = document.getElementById("user").value.trim();
            const pass = document.getElementById("pass").value.trim();  

            // Cek username kosong
            if (user === "") {
                alert("Username tidak boleh kosong!");
                event.preventDefault(); // stop submit (stop kirim data dari form ke server)
                return;
            }

            // Cek password kosong
            if (pass === "") {
                alert("Password tidak boleh kosong!");
                event.preventDefault(); // stop submit (stop kirim data dari form ke server)
                return;
            }

            // Jika lolos semua validasi, form akan submit (kirim data dari form ke server)
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
</body>

</html>