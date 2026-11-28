<?php
require __DIR__ . '/functions.php';
if (!is_post()) { redirect('index.php'); }
csrf_check();
logout_user();
redirect('index.php');
