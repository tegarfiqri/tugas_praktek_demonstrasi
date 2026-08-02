<?php
require_once __DIR__ . '/helpers.php';

$_SESSION = [];
session_destroy();
session_start();
flash('success', 'Anda telah keluar.');
header('Location: login.php');
exit;
