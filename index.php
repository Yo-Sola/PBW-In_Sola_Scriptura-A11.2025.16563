<?php date_default_timezone_set('Asia/Jakarta'); ?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>My Daily Jurnal</title>
    <link rel="icon" href="assets/img/SolaDev.png" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous" />
    <style>
        html {
            scroll-behavior: smooth;
        }

        .hover-lift {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .hover-lift:hover {
            transform: translateY(-4px);
        }
    </style>
</head>

<body>
    <!-- nav begin -->
    <nav class="navbar navbar-expand-lg bg-body border-bottom sticky-top shadow-sm py-3">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="#">My Daily Jurnal</a>
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse"
                data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false"
                aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center gap-lg-1">
                    <li class="nav-item">
                        <a class="nav-link px-3" href="#">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3" href="#profile">Profile</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3" href="#article">Article</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3" href="#schedule">Schedule</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3" href="#galery">Galery</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 fw-semibold text-primary" href="login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <div
                            class="d-inline-flex align-items-center gap-2 ms-lg-3 mt-2 mt-lg-0 px-3 py-1 rounded-pill bg-body-tertiary border">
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

    <!-- hero begin -->
    <section id="hero" class="py-5 bg-primary-subtle">
        <div class="container py-md-3">
            <div class="row flex-md-row-reverse align-items-center g-4">
                <div class="col-10 col-sm-7 col-md-5 col-lg-4 mx-auto text-center">
                    <img src="assets/img/banner.jpg" alt="banner"
                        class="img-fluid rounded-4 shadow border border-4 border-body">
                </div>
                <div class="col-md-7 col-lg-8 text-center text-md-start">
                    <h1 class="fw-bold display-5 mb-3">
                        Create Memories, Save Memories, Everyday
                    </h1>
                    <h4 class="lead fs-4 text-body-secondary mb-4">
                        Mencatat semua kegiatan sehari-hari yang ada tanpa terkecuali
                    </h4>
                    <div
                        class="d-inline-flex align-items-center gap-2 px-3 py-2 rounded-pill bg-body border shadow-sm font-monospace small">
                        <i class="bi bi-calendar3 text-primary"></i>
                        <span id="tanggal"></span>
                        <span class="text-body-tertiary">|</span>
                        <i class="bi bi-clock text-primary"></i>
                        <span id="jam"></span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="profile" class="py-5 bg-body">
        <div class="container py-md-3">
            <h1 class="fw-bold display-5 pb-4 text-center">Profile Saya</h1>
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-7 col-sm-5 col-md-4 col-lg-3 mx-auto">
                    <div class="ratio ratio-1x1 rounded-circle p-1 bg-primary shadow">
                        <img src="assets/img/profile.JPG" alt="banner" class="rounded-circle object-fit-cover">
                    </div>
                </div>
                <div class="col-md-8 col-lg-9">
                    <div class="card border-0 bg-body-tertiary rounded-4 shadow-sm">
                        <div class="card-body p-4">
                            <h5 class="card-title fw-bold mb-1">In Sola Scriptura</h5>
                            <p class="card-text text-body-secondary mb-4">Mahasiswa Teknik Informatika</p>

                            <div class="row g-2 align-items-center text-start">
                                <div class="col-3 col-md-4 fw-semibold text-body-secondary">NIM</div>
                                <div class="col-auto px-0">:</div>
                                <div class="col-7 col-md-7 text-break">A11.2025.16563</div>

                                <div class="col-3 col-md-4 fw-semibold text-body-secondary">Program Studi</div>
                                <div class="col-auto px-0">:</div>
                                <div class="col-7 col-md-7 text-break">Teknik Informatika</div>

                                <div class="col-3 col-md-4 fw-semibold text-body-secondary">Email</div>
                                <div class="col-auto px-0">:</div>
                                <div class="col-7 col-md-7 text-break">
                                    <a href="mailto:solascriptura0706@gmail.com" class="text-reset text-decoration-none"
                                        target="_blank" title="Tekan Untuk Menghubungi">solascriptura0706@gmail.com</a>
                                </div>

                                <div class="col-3 col-md-4 fw-semibold text-body-secondary">Telepon</div>
                                <div class="col-auto px-0">:</div>
                                <div class="col-7 col-md-7 text-break">
                                    <a href="https://wa.me/6285643423295" class="text-reset text-decoration-none"
                                        target="_blank" title="Tekan Untuk Menghubungi">+62
                                        856-4342-3295</a>
                                </div>

                                <div class="col-3 col-md-4 fw-semibold text-body-secondary">Alamat</div>
                                <div class="col-auto px-0">:</div>
                                <div class="col-7 col-md-7 text-break">Dsn. Doro, Kel. Jlarem, Kec. Gladagsari, Kab.
                                    Boyolali
                                </div>
                                <div class="col-md-4"></div>
                                <div class="col-12 col-md-7 mt-3">
                                    <iframe
                                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d989.1123373244317!2d110.47907456966666!3d-7.41541786964869!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e7a7bc66ba40c1b%3A0x31d6e98e730b7151!2sSianny%20Astuti%20Villa!5e0!3m2!1sid!2sid!4v1793190364323!5m2!1sid!2sid"
                                        class="w-100 rounded-3 border shadow-sm" height="280" style="border:0;"
                                        allowfullscreen="" loading="lazy"
                                        referrerpolicy="strict-origin-when-cross-origin"></iframe>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- hero end -->

    <!-- article begin -->
    <section id="article" class="py-5 bg-body-tertiary">
        <div class="container py-md-3">
            <h1 class="fw-bold display-5 pb-4 text-center">Jurnal Saya</h1>
            <div class="row row-cols-1 row-cols-md-3 g-4 justify-content-center">
                <div class="col">
                    <div class="card h-100 border-0 rounded-4 shadow-sm overflow-hidden hover-lift">
                        <div class="ratio ratio-16x9">
                            <img src="assets/img/echa_drum_set.jpeg" class="object-fit-cover" alt="echa drum set">
                        </div>
                        <div class="card-body p-4">
                            <h5 class="card-title fw-bold">Drum Set milik Echa Soemantri</h5>
                            <p class="card-text text-body-secondary">This is a wider card with supporting text below as
                                a natural lead-in to additional content. This content is a little bit longer.</p>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card h-100 border-0 rounded-4 shadow-sm overflow-hidden hover-lift">
                        <div class="ratio ratio-16x9">
                            <img src="assets/img/gedung_g_udinus.jpeg" class="object-fit-cover"
                                alt="kampus udinus gedung h">
                        </div>
                        <div class="card-body p-4">
                            <h5 class="card-title fw-bold">Geudng H Kampus UDINUS</h5>
                            <p class="card-text text-body-secondary">This card has supporting text below as a natural
                                lead-in to additional content.</p>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card h-100 border-0 rounded-4 shadow-sm overflow-hidden hover-lift">
                        <div class="ratio ratio-16x9">
                            <img src="assets/img/gunung.jpg" class="object-fit-cover" alt="gunung">
                        </div>
                        <div class="card-body p-4">
                            <h5 class="card-title fw-bold">Pemandangan Gunung</h5>
                            <p class="card-text text-body-secondary">This is a wider card with supporting text below as
                                a natural lead-in to additional content. This card has even longer content than the
                                first to show that equal height action.</p>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card h-100 border-0 rounded-4 shadow-sm overflow-hidden hover-lift">
                        <div class="ratio ratio-16x9">
                            <img src="assets/img/rb22.jpg" class="object-fit-cover" alt="rb22">
                        </div>
                        <div class="card-body p-4">
                            <h5 class="card-title fw-bold">RedBull RB22 F1 Car</h5>
                            <p class="card-text text-body-secondary">This is a wider card with supporting text below as
                                a natural lead-in to additional content. This content is a little bit longer.</p>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card h-100 border-0 rounded-4 shadow-sm overflow-hidden hover-lift">
                        <div class="ratio ratio-16x9">
                            <img src="assets/img/kebun_teh.jpeg" class="object-fit-cover" alt="kebun teh">
                        </div>
                        <div class="card-body p-4">
                            <h5 class="card-title fw-bold">Kebun Teh</h5>
                            <p class="card-text text-body-secondary">This card has supporting text below as a natural
                                lead-in to additional content.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="schedule" class="text-center py-5 bg-body">
        <div class="container py-md-3">
            <h1 class="fw-bold display-5 pb-4">Jadwal Kuliah & Kegiatan</h1>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4 justify-content-center">
                <div class="col">
                    <div class="card h-100 border-0 bg-body-tertiary rounded-4 shadow-sm overflow-hidden hover-lift">
                        <div class="card-header bg-primary-subtle border-0 fw-bold text-primary-emphasis py-2">
                            Senin
                        </div>
                        <div class="card-body d-flex flex-column justify-content-start gap-3">
                            <div class="schedule-item border-bottom pb-2">
                                <span
                                    class="badge rounded-pill bg-primary-subtle text-primary-emphasis font-monospace mb-1">07:00
                                    - 09:30</span>
                                <div class="fw-bold">Logika Informatika</div>
                                <small class="text-body-secondary fst-italic">Ruang H 3.8</small>
                            </div>
                            <div class="schedule-item border-bottom pb-2">
                                <span
                                    class="badge rounded-pill bg-primary-subtle text-primary-emphasis font-monospace mb-1">09:30
                                    - 12:00</span>
                                <div class="fw-bold">Probabilitas & Statistik</div>
                                <small class="text-body-secondary fst-italic">Ruang H 4.1</small>
                            </div>
                            <div class="schedule-item">
                                <span
                                    class="badge rounded-pill bg-primary-subtle text-primary-emphasis font-monospace mb-1">16:20
                                    - 18:00</span>
                                <div class="fw-bold">Basis Data (Teori)</div>
                                <small class="text-body-secondary fst-italic">Ruang H 4.9</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card h-100 border-0 bg-body-tertiary rounded-4 shadow-sm overflow-hidden hover-lift">
                        <div class="card-header bg-primary-subtle border-0 fw-bold text-primary-emphasis py-2">
                            Selasa
                        </div>
                        <div class="card-body d-flex flex-column justify-content-start">
                            <div class="schedule-item">
                                <span
                                    class="badge rounded-pill bg-primary-subtle text-primary-emphasis font-monospace mb-1">14:10
                                    - 15:50</span>
                                <div class="fw-bold">Pemrograman Berbasis Web</div>
                                <small class="text-body-secondary fst-italic">Ruang H 7.1</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card h-100 border-0 bg-body-tertiary rounded-4 shadow-sm overflow-hidden hover-lift">
                        <div class="card-header bg-primary-subtle border-0 fw-bold text-primary-emphasis py-2">
                            Rabu
                        </div>
                        <div class="card-body d-flex flex-column justify-content-start">
                            <div class="schedule-item">
                                <span
                                    class="badge rounded-pill bg-primary-subtle text-primary-emphasis font-monospace mb-1">12:30
                                    - 14:10</span>
                                <div class="fw-bold">Kriptografi</div>
                                <small class="text-body-secondary fst-italic">Online</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card h-100 border-0 bg-body-tertiary rounded-4 shadow-sm overflow-hidden hover-lift">
                        <div class="card-header bg-primary-subtle border-0 fw-bold text-primary-emphasis py-2">
                            Kamis
                        </div>
                        <div class="card-body d-flex flex-column justify-content-start gap-3">
                            <div class="schedule-item border-bottom pb-2">
                                <span
                                    class="badge rounded-pill bg-primary-subtle text-primary-emphasis font-monospace mb-1">08:40
                                    - 10:20</span>
                                <div class="fw-bold">Basis Data (Praktek)</div>
                                <small class="text-body-secondary fst-italic">Ruang H 7.1</small>
                            </div>
                            <div class="schedule-item border-bottom pb-2">
                                <span
                                    class="badge rounded-pill bg-primary-subtle text-primary-emphasis font-monospace mb-1">12:30
                                    - 15:00</span>
                                <div class="fw-bold">Sistem Operasi</div>
                                <small class="text-body-secondary fst-italic">Ruang H 3.1</small>
                            </div>
                            <div class="schedule-item">
                                <span
                                    class="badge rounded-pill bg-primary-subtle text-primary-emphasis font-monospace mb-1">16:00
                                    - 17:30</span>
                                <div class="fw-bold">Rekayasa Perangkat Lunak</div>
                                <small class="text-body-secondary fst-italic">Online</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card h-100 border-0 bg-body-tertiary rounded-4 shadow-sm overflow-hidden hover-lift">
                        <div class="card-header bg-primary-subtle border-0 fw-bold text-primary-emphasis py-2">
                            Jumat
                        </div>
                        <div class="card-body d-flex flex-column justify-content-start">
                            <div class="schedule-item">
                                <span
                                    class="badge rounded-pill bg-primary-subtle text-primary-emphasis font-monospace mb-1">12:30
                                    - 15:00</span>
                                <div class="fw-bold">Penambangan Data</div>
                                <small class="text-body-secondary fst-italic">Ruang H 5</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card h-100 border-0 bg-body-tertiary rounded-4 shadow-sm overflow-hidden hover-lift">
                        <div class="card-header bg-success-subtle border-0 fw-bold text-success-emphasis py-2">
                            Sabtu
                        </div>
                        <div class="card-body d-flex flex-column justify-content-start">
                            <div class="schedule-item">
                                <span
                                    class="badge rounded-pill bg-success-subtle text-success-emphasis font-monospace mb-1">17:00
                                    - 19:00</span>
                                <div class="fw-bold">Ibadah Pemuda</div>
                                <small class="text-body-secondary fst-italic">GIA PaLam</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card h-100 border-0 bg-body-tertiary rounded-4 shadow-sm overflow-hidden hover-lift">
                        <div class="card-header bg-success-subtle border-0 fw-bold text-success-emphasis py-2">
                            Minggu
                        </div>
                        <div class="card-body d-flex flex-column justify-content-start">
                            <div class="schedule-item">
                                <span
                                    class="badge rounded-pill bg-success-subtle text-success-emphasis font-monospace mb-1">06:00
                                    -
                                    08:00</span>
                                <div class="fw-bold">Ibadah Raya</div>
                                <small class="text-body-secondary fst-italic">GIA PaLam</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="galery" class="text-center py-5 bg-body-tertiary">
        <div class="container py-md-3">
            <h1 class="fw-bold display-5 pb-4">galery</h1>
            <div id="carouselExample" class="carousel slide rounded-4 overflow-hidden shadow mx-auto"
                style="max-width: 900px;" data-bs-ride="carousel">
                <div class="carousel-indicators">
                    <button type="button" data-bs-target="#carouselExample" data-bs-slide-to="0" class="active"
                        aria-current="true" aria-label="Slide 1"></button>
                    <button type="button" data-bs-target="#carouselExample" data-bs-slide-to="1"
                        aria-label="Slide 2"></button>
                    <button type="button" data-bs-target="#carouselExample" data-bs-slide-to="2"
                        aria-label="Slide 3"></button>
                    <button type="button" data-bs-target="#carouselExample" data-bs-slide-to="3"
                        aria-label="Slide 4"></button>
                    <button type="button" data-bs-target="#carouselExample" data-bs-slide-to="4"
                        aria-label="Slide 5"></button>
                </div>
                <div class="carousel-inner">
                    <div class="carousel-item active">
                        <div class="ratio ratio-16x9">
                            <img src="assets/img/echa_drum_set.jpeg" class="d-block w-100 object-fit-cover"
                                alt="drum set echa">
                        </div>
                    </div>
                    <div class="carousel-item">
                        <div class="ratio ratio-16x9">
                            <img src="assets/img/kebun_teh.jpeg" class="d-block w-100 object-fit-cover" alt="kebun teh">
                        </div>
                    </div>
                    <div class="carousel-item">
                        <div class="ratio ratio-16x9">
                            <img src="assets/img/gunung.jpg" class="d-block w-100 object-fit-cover" alt="gunung">
                        </div>
                    </div>
                    <div class="carousel-item">
                        <div class="ratio ratio-16x9">
                            <img src="assets/img/gedung_g_udinus.jpeg" class="d-block w-100 object-fit-cover"
                                alt="gedung h udinus">
                        </div>
                    </div>
                    <div class="carousel-item">
                        <div class="ratio ratio-16x9">
                            <img src="assets/img/rb22.jpg" class="d-block w-100 object-fit-cover" alt="rb22">
                        </div>
                    </div>
                </div>
                <button class="carousel-control-prev" type="button" data-bs-target="#carouselExample"
                    data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Previous</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#carouselExample"
                    data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Next</span>
                </button>
            </div>
        </div>
    </section>
    <!-- gallery end -->

    <!-- footer begin -->
    <footer class="text-center py-5 bg-body border-top">
        <div class="d-flex justify-content-center gap-2 mb-3">
            <a target="_blank" href="https://www.instagram.com/inisola_"
                class="btn btn-outline-secondary rounded-circle d-inline-flex align-items-center justify-content-center"
                style="width: 42px; height: 42px;">
                <i class="bi bi-instagram"></i>
            </a>
            <a target="_blank" href="https://youtube.com/@yondasola?si=qjWVfhOCp0zNh-Py"
                class="btn btn-outline-secondary rounded-circle d-inline-flex align-items-center justify-content-center"
                style="width: 42px; height: 42px;">
                <i class="bi bi-youtube"></i>
            </a>
            <a target="_blank" href="https://wa.me/6285643423295"
                class="btn btn-outline-secondary rounded-circle d-inline-flex align-items-center justify-content-center"
                style="width: 42px; height: 42px;">
                <i class="bi bi-whatsapp"></i>
            </a>
        </div>
        <div class="text-body-secondary small">
            In Sola Scriptura &copy; <?= date('Y') ?>
        </div>
    </footer>

    <!-- Tombol Back to Top -->
    <button id="backToTop" class="btn btn-primary rounded-circle shadow position-fixed bottom-0 end-0 m-4 d-none"
        style="width: 45px; height: 45px;">
        <i class="bi bi-arrow-up" title="Back to Top"></i>
    </button>
    <!-- footer end -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>

    <script type="text/javascript">
        var DJam = document.getElementById('jam');
        var DTanggal = document.getElementById('tanggal');

        function padZero(num) {
            return num < 10 ? "0" + num : num;
        }

        function timeClock() {
            let waktu = new Date();
            let tanggal = padZero(waktu.getDate());
            let bulan = waktu.getMonth();
            let tahun = waktu.getFullYear();
            let jam = padZero(waktu.getHours());
            let menit = padZero(waktu.getMinutes());
            let detik = padZero(waktu.getSeconds());
            let arrBulan = ["1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11", "12"];

            let tanggal_full = tanggal + "/" + arrBulan[bulan] + "/" + tahun;
            let jam_full = jam + ":" + menit + ":" + detik;

            DJam.innerHTML = jam_full;
            DTanggal.innerHTML = tanggal_full;
        }

        timeClock();
        setInterval(timeClock, 1000);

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
            switch (this.checked) {
                case true:
                    document.documentElement.setAttribute("data-bs-theme", "dark");
                    localStorage.setItem('theme', 'dark');
                    break;

                default:
                    document.documentElement.setAttribute("data-bs-theme", "light");
                    localStorage.setItem('theme', 'light');
                    break;
            }
        });
    </script>
    <script type="text/javascript">
        const backToTop = document.getElementById("backToTop");

        backToTop.addEventListener("click", function() {
            window.scrollTo({
                top: 0,
                behavior: "smooth"
            });
        });
        window.addEventListener("scroll", function() {
            if (window.scrollY > 300) {
                backToTop.classList.remove("d-none");
                backToTop.classList.add("d-block");
            } else {
                backToTop.classList.remove("d-block");
                backToTop.classList.add("d-none");
            }
        });
    </script>
</body>

</html>