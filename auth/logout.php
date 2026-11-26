<?php
require __DIR__ . '/../includes/fungsi.php';

// Keluarkan pelanggan saja; kalau admin sedang login di browser yang sama, tetap login
unset($_SESSION['users'], $_SESSION['keranjang']);
session_regenerate_id(true);

alihkan('index.php');