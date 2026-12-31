<?php
function upload_foto($File)
{
    $uploadOk = 1;
    $hasil = array();
    $message = '';

    // File properties
    $FileName = $File['name'];
    $TmpLocation = $File['tmp_name'];
    $FileSize = $File['size'];

    // Ambil ekstensi file
    $FileExt = explode('.', $FileName);
    $FileExt = strtolower(end($FileExt));

    // Ekstensi yang diizinkan
    $Allowed = array('jpg', 'png', 'jpeg', 'gif');

    // Cek ukuran file (maksimal 500KB; ganti ke 2097152 & teksnya jika mau 2MB)
    if ($FileSize > 500000) {
        $message .= "Sorry, your file is too large, max 2MB. ";
        $uploadOk = 0;
    }

    // Cek format file
    if (!in_array($FileExt, $Allowed)) {
        $message .= "Sorry, only JPG, JPEG, PNG & GIF files are allowed. ";
        $uploadOk = 0;
    }

    // [TAMBAHAN] Cek isi asli file benar-benar gambar (mencegah file lain ganti ekstensi)
    if ($uploadOk == 1) {
        $ImgInfo = (!empty($TmpLocation) && file_exists($TmpLocation)) ? @getimagesize($TmpLocation) : false;
        $AllowedMime = array('image/jpeg', 'image/png', 'image/gif');
        if ($ImgInfo === false || !in_array($ImgInfo['mime'], $AllowedMime, true)) {
            $message .= "Sorry, file is not a valid image. ";
            $uploadOk = 0;
        }
    }

    // Proses upload jika lolos validasi
    if ($uploadOk == 0) {
        $message .= "Sorry, your file was not uploaded. ";
        $hasil['status'] = false;
    } else {
        // [DIUBAH] Tambah 8 karakter acak agar tidak bentrok jika upload di detik yang sama
        $NewName = date("YmdHis") . '_' . bin2hex(random_bytes(4)) . '.' . $FileExt;
        // $UploadDestination = "assets/img/" . $NewName;
        $UploadDestination = dirname(__DIR__) . "/assets/img/" . $NewName;

        if (move_uploaded_file($TmpLocation, $UploadDestination)) {
            $message .= $NewName;
            $hasil['status'] = true;
        } else {
            $message .= "Sorry, there was an error uploading your file. ";
            $hasil['status'] = false;
        }
    }

    $hasil['message'] = $message;
    return $hasil;
}
