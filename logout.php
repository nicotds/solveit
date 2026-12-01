<?php
// Cierra la sesión y vuelve a la landing pública (inicio.php).
require __DIR__ . '/php/auth.php';
$_SESSION = [];
session_destroy();
header('Location: inicio.php');
exit;
