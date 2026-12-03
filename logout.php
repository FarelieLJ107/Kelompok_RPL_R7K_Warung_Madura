<?php
/** Logout (NavigasiUI) — UC-02, SD-02, FR-04. Hanya menerima POST dengan token CSRF. */
require __DIR__ . '/config/init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && cekCsrf()) {
    (new AuthController())->logout();
    session_start();
    setFlash('ok', 'Anda sudah logout.');
}
redirect('login.php');
