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

    // Cek ukuran file (maksimal 500KB)
    if ($FileSize > 500000) {
        $message .= "Sorry, your file is too large, max 500KB. ";
        $uploadOk = 0;
    }

    // Cek format file
    if (!in_array($FileExt, $Allowed)) {
        $message .= "Sorry, only JPG, JPEG, PNG & GIF files are allowed. ";
        $uploadOk = 0;
    }

    // Proses upload jika lolos validasi
    if ($uploadOk == 0) {
        $message .= "Sorry, your file was not uploaded. ";
        $hasil['status'] = false;
    } else {
        // Buat nama file baru berdasarkan waktu agar unik
        $NewName = date("YmdHis") . '.' . $FileExt;
        $UploadDestination = "assets/img/" . $NewName;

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
?>