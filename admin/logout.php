<?php
require __DIR__ . '/../includes/fungsi.php';

// Keluarkan admin saja; kalau pelanggan sedang login di browser yang sama, tetap login
unset($_SESSION['admin']);
session_regenerate_id(true);

alihkan('admin/login.php');