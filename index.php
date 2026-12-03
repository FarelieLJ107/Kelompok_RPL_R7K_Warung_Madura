<?php
/** Alamat awal aplikasi: diarahkan ke halaman Login atau halaman awal sesuai peran. */
require __DIR__ . '/config/init.php';
redirect(isset($_SESSION['id_pengguna']) ? AuthController::halamanAwal($_SESSION['peran']) : 'login.php');
