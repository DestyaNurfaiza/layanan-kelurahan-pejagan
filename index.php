<?php

/*
| Pintu masuk saat folder proyek diletakkan langsung di htdocs XAMPP
| (http://localhost/layanan-kelurahan). Isinya hanya meneruskan ke public/index.php.
| Kalau server diarahkan ke folder public/, file ini tidak dipakai.
*/
require __DIR__ . '/public/index.php';
