<?php
require_once __DIR__ . '/../src/auth.php';

$_SESSION = [];
session_destroy();
header('Location: index.php');
exit;
